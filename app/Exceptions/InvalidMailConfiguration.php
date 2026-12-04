<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

class InvalidMailConfiguration extends RuntimeException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct('The mail server configuration is invalid.');
    }
}
