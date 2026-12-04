<?php

namespace App\Domain\Mail;

final readonly class ServerProfile
{
    /** @param list<string> $domains @param list<string> $authModes */
    public function __construct(
        public string $key,
        public array $domains,
        public ServerEndpoint $imap,
        public ServerEndpoint $smtp,
        public ?ServerEndpoint $sieve,
        public array $authModes,
    ) {}
}
