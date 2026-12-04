<?php

namespace App\Console\Commands;

use App\Models\Administrator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdministrator extends Command
{
    protected $signature = 'kmail:admin-create {email?} {--name= : Administrator name}';

    protected $description = 'Create a Kmail administrator with an interactively entered password';

    public function handle(): int
    {
        $data = ['name' => $this->option('name') ?: $this->ask('Administrator name'),
            'email' => strtolower($this->argument('email') ?: $this->ask('Administrator email')),
            'password' => $this->secret('Administrator password (at least 12 characters)'),
            'password_confirmation' => $this->secret('Confirm administrator password')];
        $validator = Validator::make($data, ['name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'unique:administrators,email'],
            'password' => ['required', 'confirmed', Password::min(12)]]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }
        Administrator::query()->create(collect($validator->validated())->only(['name', 'email', 'password'])->all());
        $this->info('Administrator created. Sign in at /admin/login.');

        return self::SUCCESS;
    }
}
