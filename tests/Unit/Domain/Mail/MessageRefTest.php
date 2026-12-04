<?php

namespace Tests\Unit\Domain\Mail;

use App\Domain\Mail\FolderRef;
use App\Domain\Mail\MessageRef;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MessageRefTest extends TestCase
{
    public static function invalidIdentifiers(): array
    {
        return ['zero uid' => [1, 0], 'negative uid' => [1, -1], 'zero validity' => [0, 1], 'overflow uid' => [1, 4294967296], 'overflow validity' => [4294967296, 1]];
    }

    #[DataProvider('invalidIdentifiers')]
    public function test_rejects_invalid_remote_identifiers(int $validity, int $uid): void
    {
        $this->expectException(InvalidArgumentException::class);
        new MessageRef(new FolderRef('account', 'folder', 'INBOX'), $validity, $uid);
    }
}
