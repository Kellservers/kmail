<?php

namespace Tests\Feature\Installation;

use App\Application\Installation\FinalizeInstallation;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class FinalizeInstallationTest extends TestCase
{
    private function configure(): array
    {
        Storage::fake('local');
        config([
            'webmail.setup.lock_path' => Storage::disk('local')->path('installed.lock'),
            'webmail.setup.deployment_path' => Storage::disk('local')->path('deployment.json'),
        ]);

        return ['name' => 'Kmail', 'theme' => 'dark', 'max_attachment_bytes' => 26214400,
            'default_profile' => 'default', 'profiles' => ['default' => [
                'domains' => ['example.test'], 'auth_modes' => ['password'],
                'imap' => ['host' => 'imap.example.test', 'port' => 993, 'encryption' => 'implicit_tls'],
                'smtp' => ['host' => 'smtp.example.test', 'port' => 587, 'encryption' => 'starttls'],
            ]]];
    }

    public function test_finalization_migrates_without_creating_a_user_and_preserves_the_application_key(): void
    {
        $deployment = $this->configure();
        $key = config('app.key');
        $this->app->make(FinalizeInstallation::class)->handle($deployment);

        $this->assertFileExists(config('webmail.setup.lock_path'));
        $this->assertSame($key, config('app.key'));
        $this->assertSame(0, DB::table('users')->count());
        $this->assertSame(1, json_decode(file_get_contents(config('webmail.setup.deployment_path')), true)['version']);
        $this->assertSame(0600, fileperms(config('webmail.setup.deployment_path')) & 0777);
    }

    public function test_repeated_finalization_is_rejected_without_replacing_configuration(): void
    {
        $deployment = $this->configure();
        $finalize = $this->app->make(FinalizeInstallation::class);
        $finalize->handle($deployment);
        $original = file_get_contents(config('webmail.setup.deployment_path'));

        try {
            $finalize->handle([...$deployment, 'name' => 'Replacement']);
            $this->fail('Installation was performed twice.');
        } catch (RuntimeException) {
            $this->assertSame($original, file_get_contents(config('webmail.setup.deployment_path')));
        }
    }

    public function test_an_interrupted_setup_can_resume_existing_migrations_without_losing_data(): void
    {
        $deployment = $this->configure();
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $user = User::factory()->create();

        $this->app->make(FinalizeInstallation::class)->handle($deployment);

        $this->assertModelExists($user);
        $this->assertFileExists(config('webmail.setup.lock_path'));
    }

    public function test_concurrent_installation_cannot_enter_the_finalizer(): void
    {
        $deployment = $this->configure();
        $mutex = fopen(config('webmail.setup.lock_path').'.mutex', 'c');
        flock($mutex, LOCK_EX);
        try {
            $this->expectException(RuntimeException::class);
            $this->app->make(FinalizeInstallation::class)->handle($deployment);
        } finally {
            flock($mutex, LOCK_UN);
            fclose($mutex);
        }
    }

    public function test_configuration_cannot_be_written_below_the_public_document_root(): void
    {
        $deployment = $this->configure();
        config(['webmail.setup.deployment_path' => public_path('unsafe-deployment.json')]);

        $this->expectException(RuntimeException::class);
        $this->app->make(FinalizeInstallation::class)->handle($deployment);
    }

    public function test_unrecognized_and_secret_fields_are_not_persisted(): void
    {
        $deployment = $this->configure();
        $deployment['password'] = 'should-never-persist';
        $deployment['profiles']['default']['password'] = 'should-never-persist';

        $this->app->make(FinalizeInstallation::class)->handle($deployment);

        $this->assertStringNotContainsString('should-never-persist', file_get_contents(config('webmail.setup.deployment_path')));
    }

    public function test_unrestricted_mailbox_server_can_be_installed_and_persisted(): void
    {
        $deployment = $this->configure();
        $deployment['profiles']['default']['domains'] = [];

        $this->app->make(FinalizeInstallation::class)->handle($deployment);

        $saved = json_decode(file_get_contents(config('webmail.setup.deployment_path')), true);
        $this->assertSame([], $saved['profiles']['default']['domains']);
        $this->assertFileExists(config('webmail.setup.lock_path'));
    }

    public function test_migration_exception_is_logged_and_leaves_installation_unlocked(): void
    {
        $deployment = $this->configure();
        Log::spy();
        $failure = new RuntimeException('Internal migration failure fixture');
        $this->mock(Kernel::class)->shouldReceive('call')->once()
            ->with('migrate', ['--force' => true, '--no-interaction' => true])->andThrow($failure);

        try {
            $this->app->make(FinalizeInstallation::class)->handle($deployment);
            $this->fail('Migration failure must prevent installation completion.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Reference:', $exception->getMessage());
            $this->assertStringNotContainsString('Internal migration failure fixture', $exception->getMessage());
            $this->assertSame($failure, $exception->getPrevious());
        }

        $this->assertFileDoesNotExist(config('webmail.setup.lock_path'));
        $this->assertFileDoesNotExist(config('webmail.setup.deployment_path'));
        Log::shouldHaveReceived('error')->once()->withArgs(fn (string $message, array $context): bool => $context['exception'] === $failure && Str::isUuid($context['reference']));
    }

    public function test_nonzero_migration_exit_logs_console_output_and_keeps_setup_retryable(): void
    {
        $deployment = $this->configure();
        Log::spy();
        $console = $this->mock(Kernel::class);
        $console->shouldReceive('call')->once()->with('migrate', ['--force' => true, '--no-interaction' => true])->andReturn(1);
        $console->shouldReceive('output')->once()->andReturn('Migration diagnostic fixture');

        try {
            $this->app->make(FinalizeInstallation::class)->handle($deployment);
            $this->fail('A nonzero migration exit must prevent installation completion.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Reference:', $exception->getMessage());
            $this->assertStringNotContainsString('Migration diagnostic fixture', $exception->getMessage());
        }

        $this->assertFileDoesNotExist(config('webmail.setup.lock_path'));
        Log::shouldHaveReceived('error')->once()->withArgs(fn (string $message, array $context): bool => $context['exit_code'] === 1 && $context['output'] === 'Migration diagnostic fixture' && Str::isUuid($context['reference']));
    }
}
