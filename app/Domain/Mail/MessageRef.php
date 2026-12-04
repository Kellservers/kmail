<?php

namespace App\Domain\Mail;

use InvalidArgumentException;

final readonly class MessageRef
{
    public function __construct(public FolderRef $folder, public int $uidValidity, public int $uid)
    {
        if ($uidValidity < 1 || $uidValidity > 4294967295 || $uid < 1 || $uid > 4294967295) {
            throw new InvalidArgumentException('IMAP UID and UIDVALIDITY must be positive 32-bit values.');
        }
    }
}
