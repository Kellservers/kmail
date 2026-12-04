<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

class MailUnavailable extends RuntimeException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct('The mail transport is not configured.');
    }
}
