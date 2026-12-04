<?php

namespace App\Domain\Mail;

enum Encryption: string
{
    case ImplicitTls = 'implicit_tls';
    case StartTls = 'starttls';
}
