<?php

namespace Tests\Feature\Installation;

use App\Infrastructure\LoadDeploymentConfiguration;
use Illuminate\Config\Repository;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeploymentConfigurationTest extends TestCase
{
    public function test_saved_configuration_loads_without_overriding_explicit_cached_environment_values(): void
    {
        Storage::fake('local');
        $path = Storage::disk('local')->path('deployment.json');
        file_put_contents($path, json_encode(['version' => 1, 'name' => 'Saved brand', 'theme' => 'dark',
            'profiles' => ['default' => ['domains' => ['saved.test'],
                'imap' => ['host' => 'saved-imap.test', 'port' => 993, 'encryption' => 'implicit_tls'],
                'smtp' => ['host' => 'saved-smtp.test', 'port' => 587, 'encryption' => 'starttls']]]]));
        $configuration = new Repository([
            'app' => ['name' => 'Environment brand'],
            'webmail' => ['setup' => ['deployment_path' => $path],
                'environment_overrides' => ['APP_NAME' => 'Environment brand', 'WEBMAIL_IMAP_HOST' => 'override.test']],
        ]);

        (new LoadDeploymentConfiguration)->handle($configuration);

        $this->assertSame('Environment brand', $configuration->get('app.name'));
        $this->assertSame('dark', $configuration->get('webmail.default_theme'));
        $this->assertSame('override.test', $configuration->get('mailservers.profiles.default.imap.host'));
        $this->assertSame('saved-smtp.test', $configuration->get('mailservers.profiles.default.smtp.host'));
    }

    public function test_saved_domain_restrictions_are_not_erased_by_an_empty_environment_value(): void
    {
        Storage::fake('local');
        $path = Storage::disk('local')->path('deployment.json');
        file_put_contents($path, json_encode(['version' => 1, 'profiles' => ['default' => ['domains' => ['allowed.test']]]]));
        $configuration = new Repository(['webmail' => ['setup' => ['deployment_path' => $path],
            'environment_overrides' => ['WEBMAIL_ALLOWED_DOMAINS' => '']]]);

        (new LoadDeploymentConfiguration)->handle($configuration);

        $this->assertSame(['allowed.test'], $configuration->get('mailservers.profiles.default.domains'));
    }

    public function test_saved_unrestricted_policy_is_not_replaced_by_old_environment_domains(): void
    {
        Storage::fake('local');
        $path = Storage::disk('local')->path('deployment.json');
        file_put_contents($path, json_encode(['version' => 1, 'profiles' => ['default' => ['domains' => []]]]));
        $configuration = new Repository(['webmail' => ['setup' => ['deployment_path' => $path],
            'environment_overrides' => ['WEBMAIL_ALLOWED_DOMAINS' => 'old.test']]]);

        (new LoadDeploymentConfiguration)->handle($configuration);

        $this->assertSame([], $configuration->get('mailservers.profiles.default.domains'));
    }
}
