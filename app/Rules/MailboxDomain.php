<?php

namespace App\Rules;

use App\Contracts\Providers\ProfileRegistry;
use App\Exceptions\InvalidMailConfiguration;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MailboxDomain implements ValidationRule
{
    public function __construct(private ProfileRegistry $profiles) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $this->profiles->forAddress((string) $value);
        } catch (InvalidMailConfiguration) {
            $fail('This email domain is not allowed on this server.');
        }
    }
}
