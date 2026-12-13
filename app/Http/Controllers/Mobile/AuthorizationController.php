<?php

namespace App\Http\Controllers\Mobile;

use App\Application\Accounts\ResolveAccount;
use App\Application\Identity\ServerIdentity;
use App\Application\Mobile\MobileInstallation;
use App\Contracts\Credentials\CredentialVault;
use App\Exceptions\CredentialUnavailable;
use App\Http\Controllers\Controller;
use App\Models\MobileGrant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Passport\Bridge\User;
use Laravel\Passport\Http\Controllers\ConvertsPsrResponses;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\HttpFoundation\Response;

class AuthorizationController extends Controller
{
    use ConvertsPsrResponses;

    public function create(Request $request, ServerRequestInterface $psrRequest, AuthorizationServer $server, ResponseInterface $response, MobileInstallation $installation, ResolveAccount $resolve, CredentialVault $vault): View|Response
    {
        abort_unless($installation->ready(), 503, 'Mobile OAuth setup is incomplete.');
        try {
            $authorization = $server->validateAuthorizationRequest($psrRequest);
            $platform = collect(config('mobile.clients'))->search(fn (array $client): bool => $client['id'] === $authorization->getClient()->getIdentifier());
            abort_unless(is_string($platform) && $authorization->getRedirectUri() === $installation->callback($platform), 400, 'Invalid mobile client.');
            abort_unless($authorization->getCodeChallengeMethod() === 'S256' && preg_match('/^[A-Za-z0-9_-]{43}$/D', (string) $authorization->getCodeChallenge()), 400, 'PKCE S256 is required.');
            abort_unless(strlen((string) $authorization->getState()) >= 32 && strlen((string) $authorization->getState()) <= 512, 400, 'A secure state value is required.');
            $scopes = array_map(fn ($scope): string => $scope->getIdentifier(), $authorization->getScopes());
            abort_unless(in_array('account:read', $scopes, true) && in_array('offline_access', $scopes, true), 400, 'Account and offline access scopes are required.');
        } catch (OAuthServerException $exception) {
            return $this->convertResponse($exception->generateHttpResponse($response));
        }
        $account = (string) $request->session()->get('webmail.account_id');
        $context = $resolve->handle($request->user('web'), $account);
        try {
            $vault->get($context);
        } catch (CredentialUnavailable) {
            return $this->loginAgain($request, $request->fullUrl());
        }
        $nonce = Str::random(64);
        $request->session()->put('mobile.authorization', ['request' => serialize($authorization), 'account_id' => $account, 'user_id' => $context->userId, 'nonce' => $nonce, 'expires_at' => now()->addMinutes(10)->timestamp, 'platform' => $platform, 'authorization_url' => $request->fullUrl()]);

        return view('auth.mobile-authorize', ['nonce' => $nonce, 'platform' => $platform, 'address' => $context->remoteLogin, 'scopes' => $scopes]);
    }

    private function loginAgain(Request $request, string $authorizationUrl): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->forget('webmail');
        $request->session()->regenerate();
        $request->session()->put('url.intended', $authorizationUrl);

        return redirect()->route('mail.sign-in');
    }

    public function store(Request $request, AuthorizationServer $server, ResponseInterface $response, ResolveAccount $resolve, CredentialVault $vault, MobileInstallation $installation): Response
    {
        $data = $request->validate(['nonce' => ['required', 'string'], 'approved' => ['required', 'boolean'], 'device_name' => ['nullable', 'string', 'max:128']]);
        $pending = $request->session()->get('mobile.authorization');
        abort_unless(is_array($pending) && hash_equals($pending['nonce'], $data['nonce']) && $pending['expires_at'] > now()->timestamp && $pending['user_id'] === $request->user('web')->id, 400, 'Authorization expired. Start again from the app.');
        $request->session()->forget('mobile.authorization');
        $context = $resolve->handle($request->user('web'), $pending['account_id']);
        try {
            $credential = $vault->get($context);
        } catch (CredentialUnavailable) {
            return $this->loginAgain($request, $pending['authorization_url']);
        }
        $authorization = unserialize($pending['request']);
        $authorization->setUser(new User((string) $context->userId));
        $authorization->setAuthorizationApproved((bool) $data['approved']);
        try {
            $result = DB::transaction(function () use ($request, $context, $credential, $authorization, $pending, $data, $server, $response): Response {
                if ($data['approved']) {
                    $grant = MobileGrant::query()->create(['account_id' => $context->accountId, 'user_id' => $context->userId, 'client_id' => $authorization->getClient()->getIdentifier(), 'platform' => $pending['platform'], 'device_name' => $data['device_name'] ?? 'Kmail for '.$pending['platform'], 'scopes' => array_map(fn ($scope): string => $scope->getIdentifier(), $authorization->getScopes()), 'server_policy' => ServerIdentity::policyFingerprint(), 'issuer' => app(MobileInstallation::class)->issuer(), 'credential_kind' => $credential->kind, 'credential_secret' => $credential->reveal(), 'key_version' => config('webmail.credentials.key_version'), 'credential_expires_at' => $credential->kind === 'password' ? null : $credential->expiresAt, 'authorized_at' => now()]);
                    $request->attributes->set('mobile_grant', $grant);
                }

                return $this->convertResponse($server->completeAuthorizationRequest($authorization, $response));
            });
        } catch (OAuthServerException $exception) {
            $result = $this->convertResponse($exception->generateHttpResponse($response));
        }
        if ($location = $result->headers->get('Location')) {
            $result->headers->set('Location', $location.(str_contains($location, '?') ? '&' : '?').'iss='.rawurlencode($installation->issuer()));
        }

        return $result;
    }
}
