<?php

namespace App\Http\Middleware;

use App\Application\Accounts\ResolveAccount;
use App\Application\Identity\ServerIdentity;
use App\Application\Mobile\MobileInstallation;
use App\Contracts\Credentials\CredentialVault;
use App\Infrastructure\Credentials\MobileCredentialVault;
use App\Models\MobileGrant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\AccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateMobileGrant
{
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        abort_unless($request->bearerToken(), 401);
        Auth::guard('api')->forgetUser();
        $user = Auth::guard('api')->user();
        $token = $user?->token();
        abort_unless($user && $token instanceof AccessToken, 401);
        $grant = MobileGrant::query()->whereKey($token->mobile_grant_id)->where('user_id', $user->id)->where('client_id', $token->client_id)->whereNull('revoked_at')->first();
        abort_unless($grant && $grant->issuer === app(MobileInstallation::class)->issuer() && hash_equals($grant->server_policy, ServerIdentity::policyFingerprint()), 401);
        abort_unless($token->can($scope) && in_array($scope, $grant->scopes, true), 403, 'insufficient_scope');
        if ($account = $request->route('account')) {
            abort_unless($account === $grant->account_id, 404);
        }
        app(ResolveAccount::class)->handle($user, $grant->account_id);
        $previousGuard = Auth::getDefaultDriver();
        Auth::shouldUse('api');
        $request->attributes->set('mobile_grant', $grant);
        app()->instance(CredentialVault::class, app(MobileCredentialVault::class));
        DB::table('mobile_grants')->where('id', $grant->id)->update(['last_used_at' => now()]);

        try {
            return $next($request);
        } finally {
            app()->forgetInstance(CredentialVault::class);
            Auth::shouldUse($previousGuard);
        }
    }
}
