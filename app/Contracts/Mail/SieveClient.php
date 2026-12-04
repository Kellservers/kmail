<?php

namespace App\Contracts\Mail;

interface SieveClient
{
    /** @return list<string> */
    public function listScripts(): array;

    /** @return list<string> Validation errors; an empty list means valid. */
    public function validate(string $script): array;

    public function activate(string $name, string $script): void;

    public function close(): void;
}
