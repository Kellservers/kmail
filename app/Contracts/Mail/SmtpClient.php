<?php

namespace App\Contracts\Mail;

use App\Domain\Mail\Envelope;
use App\Domain\Mail\SubmissionResult;
use Psr\Http\Message\StreamInterface;

interface SmtpClient
{
    public function submit(Envelope $envelope, StreamInterface $mime): SubmissionResult;

    public function close(): void;
}
