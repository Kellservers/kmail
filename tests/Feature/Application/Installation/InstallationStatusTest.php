<?php

namespace Tests\Feature\Application\Installation;

use App\Application\Installation\InstallationStatus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InstallationStatusTest extends TestCase
{
    public function test_an_installation_lock_disables_setup(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('installation.lock', 'installed');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('installation.lock')]);
        $status = $this->app->make(InstallationStatus::class);

        $this->assertTrue($status->installed());
        $this->assertFalse($status->setupAvailable());
    }

    public function test_setup_is_available_on_a_fresh_deployment_without_tokens_or_enable_flags(): void
    {
        Storage::fake('local');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('missing.lock')]);

        $this->assertTrue($this->app->make(InstallationStatus::class)->setupAvailable());
    }
}
