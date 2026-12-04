<?php

namespace App\Domain\Mail;

final readonly class Envelope
{
    /** @param list<string> $recipients */
    public function __construct(public string $sender, public array $recipients)
    {
        if ($recipients === []) {
            throw new \InvalidArgumentException('A message requires recipients.');
        }
        foreach ([$sender, ...$recipients] as $address) {
            if (! is_string($address) || filter_var($address, FILTER_VALIDATE_EMAIL) === false || strpbrk($address, "\r\n") !== false) {
                throw new \InvalidArgumentException('Invalid envelope address.');
            }
        }
    }
}
