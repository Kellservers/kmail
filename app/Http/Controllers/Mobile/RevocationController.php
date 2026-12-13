<?php

namespace App\Http\Controllers\Mobile;

use App\Application\Mobile\MobileTokens;
use App\Http\Controllers\Controller;
use App\Models\MobileGrant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\ResourceServer;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\HttpFoundation\Response;

class RevocationController extends Controller
{
    public function store(Request $request, MobileTokens $tokens, ResourceServer $server, ServerRequestInterface $psrRequest): Response
    {
        $validator = Validator::make($request->all(), ['token' => ['required', 'string', 'max:16000'], 'client_id' => ['required', 'string', 'max:80']]);
        if ($validator->fails()) {
            return response()->json(['error' => 'invalid_request'], 400);
        }
        $payload = $tokens->payload($request->string('token')->toString());
        $grantId = null;
        if ($payload && isset($payload['refresh_token_id']) && ($payload['client_id'] ?? null) === $request->input('client_id')) {
            $access = DB::table('oauth_refresh_tokens')->where('id', $payload['refresh_token_id'])->value('access_token_id');
            $grantId = DB::table('oauth_access_tokens')->where('id', $access)->value('mobile_grant_id');
        } else {
            try {
                $validated = $server->validateAuthenticatedRequest($psrRequest->withHeader('Authorization', 'Bearer '.$request->input('token')));
                $grantId = DB::table('oauth_access_tokens')->where('id', $validated->getAttribute('oauth_access_token_id'))->where('client_id', $request->input('client_id'))->value('mobile_grant_id');
            } catch (OAuthServerException) {
                $grantId = null;
            }
        }
        $grant = MobileGrant::query()->whereKey($grantId)->where('client_id', $request->input('client_id'))->first();
        if ($grant) {
            $tokens->revoke($grant);
        }

        return response('', 200);
    }
}
