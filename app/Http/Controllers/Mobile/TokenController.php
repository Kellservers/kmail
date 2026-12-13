<?php

namespace App\Http\Controllers\Mobile;

use App\Application\Accounts\ResolveAccount;
use App\Application\Identity\ServerIdentity;
use App\Application\Mobile\MobileInstallation;
use App\Application\Mobile\MobileTokens;
use App\Http\Controllers\Controller;
use App\Models\MobileGrant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Passport\Http\Controllers\ConvertsPsrResponses;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\HttpFoundation\Response;

class TokenController extends Controller
{
    use ConvertsPsrResponses;

    public function store(Request $request, ServerRequestInterface $psrRequest, ResponseInterface $response, AuthorizationServer $server, MobileTokens $tokens): Response
    {
        $validator = Validator::make($request->all(), ['grant_type' => ['required', 'string', 'max:64'], 'client_id' => ['required', 'string', 'max:80'], 'code' => ['nullable', 'string', 'max:16000'], 'refresh_token' => ['nullable', 'string', 'max:16000'], 'code_verifier' => ['nullable', 'string', 'max:128'], 'redirect_uri' => ['nullable', 'string', 'max:2048'], 'scope' => ['nullable', 'string', 'max:1000']]);
        if ($validator->fails()) {
            return response()->json(['error' => 'invalid_request'], 400);
        }
        if (! in_array($request->input('grant_type'), ['authorization_code', 'refresh_token'], true)) {
            return response()->json(['error' => 'unsupported_grant_type'], 400);
        }
        $refresh = $request->input('grant_type') === 'refresh_token';
        $payload = $tokens->payload((string) $request->input($refresh ? 'refresh_token' : 'code', ''));
        if (! $payload) {
            return response()->json(['error' => 'invalid_grant'], 400);
        }
        $record = DB::table($refresh ? 'oauth_refresh_tokens' : 'oauth_auth_codes')->where('id', $payload[$refresh ? 'refresh_token_id' : 'auth_code_id'] ?? '')->first();
        $grantId = $refresh ? DB::table('oauth_access_tokens')->where('id', $record?->access_token_id)->value('mobile_grant_id') : $record?->mobile_grant_id;
        try {
            return DB::transaction(function () use ($request, $psrRequest, $response, $server, $tokens, $record, $grantId, $refresh): Response {
                $grant = MobileGrant::query()->whereKey($grantId)->lockForUpdate()->first();
                if (! $grant || $grant->revoked_at || $grant->issuer !== app(MobileInstallation::class)->issuer() || $grant->client_id !== $request->input('client_id') || ! hash_equals($grant->server_policy, ServerIdentity::policyFingerprint())) {
                    return response()->json(['error' => 'invalid_grant'], 400);
                }
                app(ResolveAccount::class)->handle($grant->account->user, $grant->account_id);
                $stored = DB::table($refresh ? 'oauth_refresh_tokens' : 'oauth_auth_codes')->where('id', $record->id)->lockForUpdate()->first();
                if ($refresh && $stored->revoked) {
                    $tokens->revoke($grant);

                    return response()->json(['error' => 'invalid_grant'], 400);
                }
                if ($stored->revoked || strtotime($stored->expires_at) <= now()->timestamp) {
                    return response()->json(['error' => 'invalid_grant'], 400);
                }
                $request->attributes->set('mobile_grant', $grant);

                return $this->convertResponse($server->respondToAccessTokenRequest($psrRequest, $response));
            });
        } catch (AuthorizationException) {
            return response()->json(['error' => 'invalid_grant'], 400);
        } catch (OAuthServerException $exception) {
            return $this->convertResponse($exception->generateHttpResponse($response));
        }
    }
}
