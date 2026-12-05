<?php

namespace App\Application\Installation;

use App\Contracts\Providers\ProfileRegistry;
use App\Exceptions\InvalidMailConfiguration;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Filesystem\Filesystem;

final class InstallationStatus
{
    public function __construct(private Repository $config, private Filesystem $files, private ProfileRegistry $profiles) {}

    public function installed(): bool
    {
        $path = $this->config->get('webmail.setup.lock_path');
        clearstatcache(true, $path);

        return $this->files->isFile($path);
    }

    public function serverConfigured(): bool
    {
        $key = $this->config->get('mailservers.default');
        if (! is_string($key) || $key === '') {
            return false;
        }
        try {
            $this->profiles->get($key);
        } catch (InvalidMailConfiguration) {
            return false;
        }

        return true;
    }

    public function setupAvailable(): bool
    {
        return ! $this->installed();
    }
}
