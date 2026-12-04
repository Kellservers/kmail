<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

class CredentialUnavailable extends RuntimeException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct('Mailbox credentials are unavailable or have expired.');
    }
}
