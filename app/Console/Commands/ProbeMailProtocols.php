<?php

namespace App\Console\Commands;

use App\Contracts\Providers\ProfileRegistry;
use App\Domain\Identity\Credential;
use App\Infrastructure\Mail\ProtocolProbe;
use DateTimeImmutable;
use Illuminate\Console\Command;
use Throwable;

class ProbeMailProtocols extends Command
{
    protected $signature = 'webmail:probe {profile=default} {--username= : Remote mailbox username} {--connectivity-only : Test approved endpoints without credentials}';

    protected $description = 'Probe approved IMAP/SMTP endpoints without exposing credentials or sending messages';

    public function handle(ProfileRegistry $profiles, ProtocolProbe $probe): int
    {
        try {
            $profile = $profiles->get($this->argument('profile'));
        } catch (Throwable) {
            $this->error('Invalid approved server profile.');

            return self::FAILURE;
        }
        if ($this->option('connectivity-only')) {
            $success = true;
            foreach (['imap', 'smtp'] as $protocol) {
                $result = $probe->connectivity($profile->{$protocol});
                $this->line(strtoupper($protocol).': '.$result['message']);
                $success = $success && $result['tcp'] && $result['tls'] !== false;
            }

            return $success ? self::SUCCESS : self::FAILURE;
        }
        $username = $this->option('username');
        if (! is_string($username) || $username === '' || ! $this->input->isInteractive()) {
            $this->error('Provide --username and run interactively. Passwords are read through a hidden prompt, never command arguments.');

            return self::FAILURE;
        }
        $password = $this->secret('Mailbox password');
        if (! is_string($password) || $password === '') {
            return self::FAILURE;
        }
        $results = $probe->authenticate($profile, $username, new Credential('password', $password, new DateTimeImmutable('+5 minutes')));
        $this->line(json_encode($results, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        return ($results['imap']['authenticated'] && $results['smtp']['authenticated']) ? self::SUCCESS : self::FAILURE;
    }
}
