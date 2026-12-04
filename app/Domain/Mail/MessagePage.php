<?php

namespace App\Domain\Mail;

final readonly class MessagePage
{
    /** @param list<array<string, mixed>> $messages */
    public function __construct(public array $messages, public ?string $nextCursor, public bool $partial = false) {}
}
