<?php

namespace App\Application\Admin;

use Dotenv\Dotenv;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;

class NotificationSettings
{
    public function path(): string
    {
        return config('webmail.setup.environment_path', app()->environmentFilePath());
    }

    /** @return array<string, mixed>|null */
    public function saved(): ?array
    {
        if (! is_file($this->path())) {
            return null;
        }
        try {
            $values = Dotenv::parse(file_get_contents($this->path()));
            if (strtolower($values['FIREBASE_ADMIN_MANAGED'] ?? 'false') !== 'true') {
                return null;
            }
            $credential = ($values['FIREBASE_SERVICE_ACCOUNT_JSON'] ?? '') !== ''
                ? json_decode($values['FIREBASE_SERVICE_ACCOUNT_JSON'], true, 32, JSON_THROW_ON_ERROR) : null;

            return ['enabled' => strtolower($values['FIREBASE_PUSH_ENABLED'] ?? 'false') === 'true',
                'project_id' => $values['FIREBASE_PROJECT_ID'] ?? config('mobile.firebase_project_id'), 'credentials' => $credential, 'mode' => $values['KMAIL_NOTIFICATION_MODE'] ?? 'direct',
                'relay_url' => $values['KMAIL_PUSH_RELAY_URL'] ?? '', 'relay_token' => $values['KMAIL_PUSH_RELAY_TOKEN'] ?? ''];
        } catch (\Throwable) {
            return ['enabled' => false, 'project_id' => config('mobile.firebase_project_id'), 'credentials' => null, 'unreadable' => true];
        }
    }

    public function save(bool $enabled, #[\SensitiveParameter] ?array $credential, bool $remove, string $mode = 'direct', ?string $relayUrl = null, #[\SensitiveParameter] ?string $relayToken = null): void
    {
        $path = $this->path();
        if (! is_file($path) || ! is_writable($path) || ! is_writable(dirname($path))) {
            throw new RuntimeException('The server .env file must be writable to update notification settings.');
        }
        $files = new Filesystem;
        $mutex = fopen($path.'.notifications.lock', 'c');
        if ($mutex === false || ! flock($mutex, LOCK_EX | LOCK_NB)) {
            if (is_resource($mutex)) {
                fclose($mutex);
            }
            throw new RuntimeException('Notification settings are being updated. Try again.');
        }
        try {
            $current = $this->saved();
            $credential = $remove || $mode === 'relay' ? null : ($credential ?? $current['credentials'] ?? null);
            $relayUrl = $relayUrl ?? $current['relay_url'] ?? '';
            $relayToken = filled($relayToken) ? $relayToken : ($current['relay_token'] ?? '');
            if (! in_array($mode, ['relay', 'direct'], true) || ($mode === 'relay' && $enabled && (! filled($relayUrl) || strlen($relayToken) < 32))) {
                throw new RuntimeException('A relay URL and installation credential are required.');
            }
            if ($enabled && $mode === 'direct' && ! $credential) {
                throw new RuntimeException('Upload a sender credential before enabling notifications.');
            }
            $values = [
                'FIREBASE_ADMIN_MANAGED' => 'true',
                'KMAIL_NOTIFICATION_MODE' => $mode,
                'KMAIL_PUSH_RELAY_URL' => $mode === 'relay' ? $relayUrl : '',
                'KMAIL_PUSH_RELAY_TOKEN' => $mode === 'relay' ? $relayToken : '',
                'FIREBASE_PUSH_ENABLED' => $enabled ? 'true' : 'false',
                'FIREBASE_PROJECT_ID' => $credential['project_id'] ?? config('mobile.firebase_project_id'),
                'FIREBASE_SERVICE_ACCOUNT_JSON' => $credential ? json_encode($credential, JSON_THROW_ON_ERROR) : '',
                'FIREBASE_CREDENTIALS' => '',
                'FIREBASE_USE_WORKLOAD_IDENTITY' => 'false',
            ];
            $updated = [];
            $written = [];
            foreach (preg_split('/\r?\n/', $files->get($path)) as $line) {
                if (preg_match('/^\s*(?:export\s+)?([A-Z_]+)\s*=/', $line, $match) && array_key_exists($match[1], $values)) {
                    if (! isset($written[$match[1]])) {
                        $updated[] = $match[1].'='.$this->quote($values[$match[1]]);
                        $written[$match[1]] = true;
                    }
                } else {
                    $updated[] = $line;
                }
            }
            foreach ($values as $key => $value) {
                if (! isset($written[$key])) {
                    $updated[] = $key.'='.$this->quote($value);
                }
            }
            if (app(Kernel::class)->call('config:clear') !== 0) {
                throw new RuntimeException('The configuration cache could not be cleared.');
            }
            $files->replace($path, rtrim(implode("\n", $updated))."\n", 0600);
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
