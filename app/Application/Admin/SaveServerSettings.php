<?php

namespace App\Application\Admin;

use App\Application\Installation\InstallationStatus;
use App\Application\Installation\ValidateDeployment;
use App\Infrastructure\LoadDeploymentConfiguration;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;

final class SaveServerSettings
{
    public function __construct(private InstallationStatus $installation, private ValidateDeployment $validator, private Filesystem $files) {}

    /** @param array<string, mixed> $deployment */
    public function handle(array $deployment): void
    {
        if (! $this->installation->installed()) {
            throw new RuntimeException('Complete installation before updating server settings.');
        }
        $deployment = $this->validator->handle($deployment);
        $mutex = fopen(config('webmail.setup.lock_path').'.mutex', 'c');
        if ($mutex === false || ! flock($mutex, LOCK_EX | LOCK_NB)) {
            if (is_resource($mutex)) {
                fclose($mutex);
            }
            throw new RuntimeException('Another configuration update is running. Please try again.');
        }
        try {
            $path = config('webmail.setup.deployment_path');
            if (! is_writable(dirname($path))) {
                throw new RuntimeException('The server settings file is not writable. Check its permissions.');
            }
            $this->files->replace($path, json_encode(['version' => 1, 'managed_by_admin' => true, ...$deployment], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), 0600);
            (new LoadDeploymentConfiguration)->handle(config());
        } finally {
            flock($mutex, LOCK_UN);
            fclose($mutex);
        }
    }
}
