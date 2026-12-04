<?php

namespace App\Domain\Mail;

use InvalidArgumentException;

final readonly class FolderRef
{
    public function __construct(public string $accountId, public string $folderId, public string $remotePath)
    {
        if ($accountId === '' || $folderId === '' || $remotePath === '' || str_contains($remotePath, "\0")) {
            throw new InvalidArgumentException('A folder requires an account, local identifier, and valid remote path.');
        }
    }
}
