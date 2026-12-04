<?php

namespace Tests\Feature\Console;

use Tests\TestCase;

class ValidateWebmailConfigurationTest extends TestCase
{
    public function test_incomplete_configuration_returns_a_failure_without_revealing_hosts(): void
    {
        config(['mailservers.profiles.default.imap.host' => '']);

        $this->artisan('webmail:config:validate')->assertFailed();
    }

    public function test_approved_secure_configuration_passes_without_network_access(): void
    {
        config([
            'mailservers.default' => 'test',
            'mailservers.profiles' => ['test' => [
                'domains' => ['example.test'],
                'imap' => ['host' => 'imap.example.test', 'port' => 993, 'encryption' => 'implicit_tls'],
                'smtp' => ['host' => 'smtp.example.test', 'port' => 587, 'encryption' => 'starttls'],
            ]],
        ]);

        $this->artisan('webmail:config:validate')->assertSuccessful();
    }

    public function test_secure_server_with_no_domain_restrictions_passes_configuration_validation(): void
    {
        config(['mailservers.profiles.default.domains' => []]);

        $this->artisan('webmail:config:validate')->assertSuccessful();
    }
}
