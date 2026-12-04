<?php

namespace App\Domain\Mail;

final readonly class MailCapabilities
{
    /** @param list<Capability> $supported */
    public function __construct(private array $supported = []) {}

    public function supports(Capability $capability): bool
    {
        return in_array($capability, $this->supported, true);
    }

    /** @return list<string> */
    public function values(): array
    {
        return array_values(array_unique(array_map(fn (Capability $capability): string => $capability->value, $this->supported)));
    }

    /** @param list<string> $values */
    public static function fromArray(array $values): self
    {
        $capabilities = [];
        foreach ($values as $value) {
            if (($capability = Capability::tryFrom($value)) !== null) {
                $capabilities[] = $capability;
            }
        }

        return new self($capabilities);
    }
}
