<?php

namespace Tests\Feature\Infrastructure\Mail;

use App\Contracts\Providers\ProfileRegistry;
use App\Exceptions\InvalidMailConfiguration;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ConfiguredProfileRegistryTest extends TestCase
{
    private function configure(): ProfileRegistry
    {
        config(['mailservers.profiles' => ['approved' => [
            'domains' => ['example.test'],
            'imap' => ['host' => 'imap.example.test', 'port' => 993, 'encryption' => 'implicit_tls'],
            'smtp' => ['host' => 'smtp.example.test', 'port' => 587, 'encryption' => 'starttls'],
        ]]]);

        return $this->app->make(ProfileRegistry::class);
    }

    public function test_resolves_an_approved_domain_without_changing_remote_username_semantics(): void
    {
        $registry = $this->configure();

        $this->assertSame('approved', $registry->forAddress('CaseSensitive@EXAMPLE.TEST')->key);
    }

    public function test_rejects_unapproved_login_domains(): void
    {
        $registry = $this->configure();

        $this->expectException(InvalidMailConfiguration::class);
        $registry->forAddress('user@unapproved.test');
    }

    public function test_rejects_ambiguous_domain_mappings(): void
    {
        $registry = $this->configure();
        config(['mailservers.profiles.duplicate' => config('mailservers.profiles.approved')]);

        $this->expectException(InvalidMailConfiguration::class);
        $registry->forAddress('user@example.test');
    }

    public static function unsafeEndpoints(): array
    {
        return [
            'plaintext' => ['encryption', 'none'],
            'bad port' => ['port', 65536],
            'url host' => ['host', 'https://mail.example.test/path'],
            'injection' => ['host', "mail.example.test\r\n"],
        ];
    }

    #[DataProvider('unsafeEndpoints')]
    public function test_rejects_unsafe_endpoint_configuration(string $key, mixed $value): void
    {
        $registry = $this->configure();
        config(['mailservers.profiles.approved.imap.'.$key => $value]);

        $this->expectException(InvalidMailConfiguration::class);
        $registry->get('approved');
    }

    public function test_unrestricted_default_profile_resolves_other_custom_domains(): void
    {
        $registry = $this->configure();
        config(['mailservers.default' => 'approved', 'mailservers.profiles.approved.domains' => []]);

        $this->assertSame('approved', $registry->forAddress('user@customer.test')->key);
    }

    public function test_exact_mapping_takes_precedence_over_unrestricted_default(): void
    {
        $registry = $this->configure();
        $profile = config('mailservers.profiles.approved');
        config(['mailservers.default' => 'fallback', 'mailservers.profiles.fallback' => [...$profile, 'domains' => []]]);

        $this->assertSame('approved', $registry->forAddress('user@example.test')->key);
        $this->assertSame('fallback', $registry->forAddress('user@customer.test')->key);
    }

    public function test_an_unrestricted_non_default_profile_cannot_bypass_default_restrictions(): void
    {
        $registry = $this->configure();
        config(['mailservers.default' => 'approved', 'mailservers.profiles.other' => [...config('mailservers.profiles.approved'), 'domains' => []]]);

        $this->expectException(InvalidMailConfiguration::class);
        $registry->forAddress('user@blocked.test');
    }
}
