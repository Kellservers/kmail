<?php

namespace App\Application\Mail;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;

class AttachmentScanner
{
    public function scan(string $disk, string $key): string
    {
        $binary = config('security.attachments.clamdscan');
        if (! is_string($binary) || $binary === '') {
            return 'unavailable';
        }
        try {
            $process = new Process([$binary, '--no-summary', '--fdpass', Storage::disk($disk)->path($key)]);
            $process->setTimeout(30);
            $exit = $process->run();

            return match ($exit) {
                0 => 'clean', 1 => 'infected', default => 'unavailable'
            };
        } catch (Throwable) {
            return 'unavailable';
        }
    }
}
