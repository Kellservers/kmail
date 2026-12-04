<?php

namespace App\Http\Requests\Install;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TestDatabaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->session()->forget('installation.database');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'db_action' => ['sometimes', Rule::in(['save', 'test'])],
            'db_connection' => ['required', Rule::in(['mysql', 'mariadb', 'sqlite'])],
            'db_host' => ['required_unless:db_connection,sqlite', 'nullable', 'string', 'max:253', 'regex:/^[a-zA-Z0-9.:-]+$/'],
            'db_port' => ['required_unless:db_connection,sqlite', 'nullable', 'integer', 'between:1,65535'],
            'db_database' => ['required', 'string', 'max:255', 'regex:/^[^\r\n\x00]+$/u'],
            'db_username' => ['required_unless:db_connection,sqlite', 'nullable', 'string', 'max:255', 'regex:/^[^\r\n\x00]+$/u'],
            'db_password' => ['nullable', 'string', 'max:4096', 'regex:/^[^\r\n\x00]*$/u'],
        ];
    }
}
