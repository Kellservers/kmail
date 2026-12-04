<?php

namespace App\Providers;

use App\Contracts\Credentials\CredentialVault;
use App\Contracts\Credentials\MailboxAuthenticator;
use App\Contracts\Mail\MailClientFactory;
use App\Contracts\Providers\ProfileRegistry;
use App\Infrastructure\Credentials\SessionCredentialVault;
use App\Infrastructure\LoadDeploymentConfiguration;
use App\Infrastructure\Mail\ConfiguredProfileRegistry;
use App\Infrastructure\Mail\ImapMailboxAuthenticator;
use App\Infrastructure\Mail\UnavailableMailClientFactory;
use App\Models\MailAccount;
use App\Policies\MailAccountPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class WebmailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        (new LoadDeploymentConfiguration)->handle($this->app['config']);
        $this->app->bind(MailboxAuthenticator::class, ImapMailboxAuthenticator::class);
        $this->app->bind(ProfileRegistry::class, ConfiguredProfileRegistry::class);
        $this->app->bind(MailClientFactory::class, UnavailableMailClientFactory::class);
        $this->app->scoped(CredentialVault::class, SessionCredentialVault::class);
    }

    public function boot(): void
    {
        Gate::policy(MailAccount::class, MailAccountPolicy::class);
    }
}
