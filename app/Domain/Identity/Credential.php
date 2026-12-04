<?php

namespace App\Domain\Identity;

use App\Exceptions\CredentialUnavailable;
use DateTimeImmutable;
use LogicException;

final readonly class Credential
{
    public function __construct(
        public string $kind,
        #[\SensitiveParameter] private string $secret,
        public DateTimeImmutable $expiresAt,
    ) {
        if (! in_array($kind, ['password', 'oauth2'], true) || $secret === '') {
            throw new CredentialUnavailable;
        }
    }

    public function reveal(): string
    {
        return $this->secret;
    }

    /** @return array{kind: string, secret: string} */
    public function __debugInfo(): array
    {
        return ['kind' => $this->kind, 'secret' => '[REDACTED]'];
    }

    public function __serialize(): array
    {
        throw new LogicException('Credentials cannot be serialized into jobs or caches.');
    }
}
