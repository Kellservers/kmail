<?php

namespace Tests\Feature\Application\Mail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\FeatureAvailability;
use App\Models\MailAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FeatureAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public static function backgroundRequirements(): array
    {
        return ['no worker' => [false, true, true, false], 'no persistent policy' => [true, false, true, false], 'no durable lease' => [true, true, false, false], 'all requirements' => [true, true, true, true]];
    }

    #[DataProvider('backgroundRequirements')]
    public function test_scheduled_sending_requires_background_execution_and_durable_authority(bool $background, bool $persistent, bool $lease, bool $expected): void
    {
        $account = MailAccount::factory()->create();
        config(['features.scheduled_send' => true, 'features.background' => $background, 'webmail.credentials.persistent' => $persistent]);

        $available = $this->app->make(FeatureAvailability::class)->available('scheduled_send', $this->app->make(ResolveAccount::class)->handle($account->user, $account->id), $lease);

        $this->assertSame($expected, $available);
    }

    public function test_vacation_requires_both_sieve_and_vacation_capabilities(): void
    {
        $account = MailAccount::factory()->create(['capabilities' => ['sieve']]);
        config(['features.vacation' => true]);

        $this->assertFalse($this->app->make(FeatureAvailability::class)->available('vacation', $this->app->make(ResolveAccount::class)->handle($account->user, $account->id)));
    }
}
