<?php

namespace App\Contracts\Mail;

use App\Domain\Mail\FolderRef;
use App\Domain\Mail\MailCapabilities;
use App\Domain\Mail\MessagePage;
use App\Domain\Mail\MessageRef;
use Psr\Http\Message\StreamInterface;

interface ImapClient
{
    public function capabilities(): MailCapabilities;

    /** @return list<FolderRef> */
    public function folders(): array;

    public function listMessages(FolderRef $folder, ?string $cursor = null, int $limit = 25): MessagePage;

    public function streamMessage(MessageRef $message): StreamInterface;

    public function streamPart(MessageRef $message, string $partId): StreamInterface;

    public function close(): void;
}
