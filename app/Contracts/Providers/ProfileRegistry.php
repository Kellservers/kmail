<?php

namespace App\Contracts\Providers;

use App\Domain\Mail\ServerProfile;

interface ProfileRegistry
{
    public function get(string $key): ServerProfile;

    public function forAddress(string $address): ServerProfile;
}
