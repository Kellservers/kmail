<?php

namespace App\Application\Installation;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\DatabaseManager;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;

final class SaveDatabaseSettings
{
    public function __construct(private TestDatabase $probe, private DatabaseManager $database, private Filesystem $files, private InstallationStatus $status, private Kernel $console) {}

    /** @param array<string, mixed> $settings */
    public function handle(#[\SensitiveParameter] array $settings): void
    {
        $path = config('webmail.setup.environment_path', app()->environmentFilePath());
        if (! is_file($path) || ! is_writable($path) || ! is_writable(dirname($path))) {
            throw new RuntimeException('The environment file is not writable. Update the database settings in your deployment configuration, then test again.');
        }
        $mutexPath = config('webmail.setup.lock_path').'.mutex';
        $this->files->ensureDirectoryExists(dirname($mutexPath), 0700);
        $mutex = fopen($mutexPath, 'c');
        if ($mutex === false || ! flock($mutex, LOCK_EX | LOCK_NB)) {
            if (is_resource($mutex)) {
                fclose($mutex);
            }
            throw new RuntimeException('Another installation operation is running. Try again in a moment.');
        }
        try {
            if ($this->status->installed()) {
                throw new RuntimeException('Installation is already complete.');
            }
            $values = [
                'DB_CONNECTION' => $settings['db_connection'], 'DB_HOST' => $settings['db_host'] ?? '127.0.0.1',
                'DB_PORT' => (string) ($settings['db_port'] ?? 3306), 'DB_DATABASE' => $settings['db_database'],
                'DB_USERNAME' => $settings['db_username'] ?? '', 'DB_PASSWORD' => $settings['db_password'] ?? '',
                'DB_URL' => '', 'DB_SOCKET' => '',
            ];
            $lines = preg_split('/\r?\n/', $this->files->get($path));
            $written = [];
            $updated = [];
            foreach ($lines as $line) {
                if (preg_match('/^\s*(?:export\s+)?(DB_CONNECTION|DB_HOST|DB_PORT|DB_DATABASE|DB_USERNAME|DB_PASSWORD|DB_URL|DB_SOCKET)\s*=/', $line, $match)) {
                    $key = $match[1];
                    if (! isset($written[$key])) {
                        $updated[] = $key.'='.$this->quote((string) $values[$key]);
                        $written[$key] = true;
                    }
                } else {
                    $updated[] = $line;
                }
            }
            foreach ($values as $key => $value) {
                if (! isset($written[$key])) {
                    $updated[] = $key.'='.$this->quote((string) $value);
                }
            }
            // Clearing a deployment cache is an installation operation; future requests must reload the saved settings.
            if ($this->console->call('config:clear') !== 0) {
                throw new RuntimeException('Could not clear the configuration cache. Check deployment permissions and retry.');
            }
            $this->files->replace($path, rtrim(implode("\n", $updated))."\n", 0600);
            $old = $this->database->getDefaultConnection();
            $driver = $settings['db_connection'];
            $this->database->purge($old);
            $this->database->purge($driver);
            config(['database.default' => $driver, 'database.connections.'.$driver => $this->probe->connection($settings)]);
        } finally {
            flock($mutex, LOCK_UN);
            fclose($mutex);
        }
    }

    private function quote(#[\SensitiveParameter] string $value): string
    {
        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';
    }
}
