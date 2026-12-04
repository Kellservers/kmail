<?php

namespace Tests\Feature\Policies;

use App\Domain\Identity\AccountStatus;
use App\Models\MailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MailAccountPolicyTest extends TestCase
{
    use RefreshDatabase;

    public static function accessCases(): array
    {
        return [
            'owner connected' => [true, AccountStatus::Connected, true],
            'owner reconnect' => [true, AccountStatus::ReconnectRequired, true],
            'owner disconnected' => [true, AccountStatus::Disconnected, false],
            'foreign connected' => [false, AccountStatus::Connected, false],
            'foreign reconnect' => [false, AccountStatus::ReconnectRequired, false],
            'foreign disconnected' => [false, AccountStatus::Disconnected, false],
        ];
    }

    #[DataProvider('accessCases')]
    public function test_account_visibility_is_limited_to_its_owner_and_active_connection(bool $owner, AccountStatus $status, bool $expected): void
    {
        $account = MailAccount::factory()->create(['status' => $status]);
        $actor = $owner ? $account->user : User::factory()->create();

        $this->assertSame($expected, Gate::forUser($actor)->allows('view', $account));
    }
}
