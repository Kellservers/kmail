<?php

namespace App\Providers;

use App\Infrastructure\OAuth\MobileAuthCodeRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Bridge\AuthCodeRepository;
use Laravel\Passport\Bridge\RefreshTokenRepository;
use Laravel\Passport\Events\AccessTokenCreated;
use Laravel\Passport\Passport;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Grant\AuthCodeGrant;

class MobileServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Passport::ignoreRoutes();
        $this->app->bind(AuthCodeRepository::class, MobileAuthCodeRepository::class);
    }

    public function boot(): void
    {
        $this->app->afterResolving(AuthorizationServer::class, function (AuthorizationServer $server): void {
            $grant = new AuthCodeGrant(app(AuthCodeRepository::class), app(RefreshTokenRepository::class), new \DateInterval('PT60S'));
            $grant->setRefreshTokenTTL(Passport::refreshTokensExpireIn());
            $server->enableGrantType($grant, Passport::tokensExpireIn());
        });
        Passport::tokensCan(config('mobile.scopes'));
        Passport::tokensExpireIn(now()->addMinutes(10));
        Passport::refreshTokensExpireIn(now()->addYears(100));
        Event::listen(AccessTokenCreated::class, function (AccessTokenCreated $event): void {
            if ($grant = request()->attributes->get('mobile_grant')) {
                DB::table('oauth_access_tokens')->where('id', $event->tokenId)->update(['mobile_grant_id' => $grant->id]);
            }
        });
    }
}
