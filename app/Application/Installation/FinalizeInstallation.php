<?php

namespace App\Application\Installation;

use App\Models\Administrator;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Throwable;

final class FinalizeInstallation
{
    public function __construct(private InstallationStatus $status, private CheckRequirements $requirements, private TestDatabase $database, private Kernel $console, private Filesystem $files, private ValidateDeployment $validator) {}

    /** @param array<string, mixed> $deployment */
    public function handle(array $deployment, #[\SensitiveParameter] ?array $administrator = null): void
    {
        $deployment = $this->validator->handle($deployment);
        if ($administrator !== null) {
            $administrator = Validator::make($administrator, ['name' => ['required', 'string', 'max:80'], 'email' => ['required', 'email', 'max:255'], 'password' => ['required', Password::min(12)]])->validate();
            $administrator['email'] = strtolower($administrator['email']);
        }
        $lockPath = config('webmail.setup.lock_path');
        $this->files->ensureDirectoryExists(dirname($lockPath), 0700);
        $handle = fopen($lockPath.'.mutex', 'c');
        if ($handle === false || ! flock($handle, LOCK_EX | LOCK_NB)) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            throw new RuntimeException('Another installation is running. Try again after it finishes.');
        }
        try {
            if ($this->status->installed()) {
                throw new RuntimeException('Kmail is already installed.');
            }
            if (in_array(false, $this->requirements->handle(), true)) {
                throw new RuntimeException('Resolve the failed requirements before completing installation.');
            }
            $this->database->handle();
            try {
                $exit = $this->console->call('migrate', ['--force' => true, '--no-interaction' => true]);
            } catch (Throwable) {
                throw new RuntimeException('Database migrations failed. Check operator logs and database permissions, then retry.');
            }
            if ($exit !== 0) {
                throw new RuntimeException('Database migrations failed. Correct the database configuration and retry. Existing data was preserved.');
            }
            $path = config('webmail.setup.deployment_path');
            if (! is_writable(dirname($path))) {
                throw new RuntimeException('Deployment configuration is read-only. Use the CLI with a writable WEBMAIL_DEPLOYMENT_PATH outside public storage.');
            }
            $this->atomicWrite($path, json_encode(['version' => 1, ...$deployment], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            if ($administrator !== null) {
                $existing = Administrator::query()->first();
                if ($existing && ($existing->email !== $administrator['email'] || ! Hash::check($administrator['password'], $existing->password))) {
                    throw new RuntimeException('An administrator already exists. Use the same administrator credentials to resume setup.');
                }
                if (! $existing) {
                    Administrator::query()->create($administrator);
                }
            }
            $this->atomicWrite($lockPath, json_encode(['installed_at' => now()->toIso8601String(), 'version' => 1], JSON_THROW_ON_ERROR));
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function atomicWrite(string $path, string $contents): void
    {
        $temporary = tempnam(dirname($path), '.kmail-');
        if ($temporary === false) {
            throw new RuntimeException('Could not prepare installation configuration.');
        }
        try {
            chmod($temporary, 0600);
            if (file_put_contents($temporary, $contents, LOCK_EX) === false || ! rename($temporary, $path)) {
                throw new RuntimeException('Could not persist installation configuration. Retry installation.');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
