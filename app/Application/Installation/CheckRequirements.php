<?php

namespace App\Application\Installation;

final class CheckRequirements
{
    /** @return array<string, bool> */
    public function handle(): array
    {
        $checks = ['PHP 8.4.1 or newer' => PHP_VERSION_ID >= 80401];
        foreach (['openssl', 'mbstring', 'fileinfo', 'iconv', 'libxml', 'zip', 'pdo', 'tokenizer', 'xml', 'ctype', 'curl', 'dom'] as $extension) {
            $checks['PHP extension: '.$extension] = extension_loaded($extension);
        }
        $checks['Writable private storage'] = is_writable(storage_path('app/private'));
        $checks['Writable framework storage'] = is_writable(storage_path('framework'));
        $checks['Writable bootstrap cache'] = is_writable(base_path('bootstrap/cache'));
        $checks['Application encryption key configured'] = is_string(config('app.key')) && config('app.key') !== '';
        $checks['Compiled frontend assets'] = is_file(public_path('build/manifest.json'));
        $checks['Server-side sessions'] = config('session.driver') !== 'cookie';
        $checks['HTTPS application URL'] = ! app()->isProduction() || str_starts_with(config('app.url'), 'https://');

        return $checks;
    }
}
