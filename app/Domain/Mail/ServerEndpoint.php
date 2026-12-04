<?php

namespace App\Domain\Mail;

use App\Exceptions\InvalidMailConfiguration;

final readonly class ServerEndpoint
{
    public function __construct(public string $host, public int $port, public Encryption $encryption)
    {
        if ($host === '' || strlen($host) > 253 || $port < 1 || $port > 65535
            || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            throw new InvalidMailConfiguration;
        }
    }

    /** @param array{host?: mixed, port?: mixed, encryption?: mixed} $configuration */
    public static function fromArray(array $configuration): self
    {
        $host = $configuration['host'] ?? null;
        $port = $configuration['port'] ?? null;
        $mode = $configuration['encryption'] ?? null;
        $encryption = is_string($mode) ? Encryption::tryFrom($mode) : null;
        if (! is_string($host) || ! is_int($port) || $encryption === null) {
            throw new InvalidMailConfiguration;
        }

        return new self($host, $port, $encryption);
    }
}
