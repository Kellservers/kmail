<?php

namespace App\Application\Installation;

use Illuminate\Database\DatabaseManager;
use RuntimeException;
use Throwable;

final class TestDatabase
{
    public function __construct(private DatabaseManager $database) {}

    /** @param array<string, mixed>|null $settings */
    public function handle(#[\SensitiveParameter] ?array $settings = null): string
    {
        $name = $settings === null ? $this->database->getDefaultConnection() : 'kmail_installation_probe';
        $previous = config('database.connections.'.$name);
        if ($settings !== null) {
            config(['database.connections.'.$name => $this->connection($settings)]);
            $this->database->purge($name);
        }
        try {
            $this->database->connection($name)->getPdo();
            $this->database->connection($name)->select('SELECT 1');
        } catch (Throwable) {
            throw new RuntimeException('Database connection failed. Check the host, port, database name, username, and password, then try again.');
        } finally {
            if ($settings !== null) {
                $this->database->purge($name);
                config(['database.connections.'.$name => $previous]);
            }
        }

        return $settings['db_connection'] ?? $name;
    }

    /** @param array<string, mixed> $settings @return array<string, mixed> */
    public function connection(#[\SensitiveParameter] array $settings): array
    {
        $driver = $settings['db_connection'];

        return array_replace(config('database.connections.'.$driver, []), [
            'driver' => $driver, 'url' => null, 'unix_socket' => '',
            'host' => $settings['db_host'] ?? '127.0.0.1',
            'port' => $settings['db_port'] ?? 3306,
            'database' => $settings['db_database'],
            'username' => $settings['db_username'] ?? '',
            'password' => $settings['db_password'] ?? '',
        ]);
    }
}
