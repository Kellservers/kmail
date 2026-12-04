<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Install\StoreInstallationRequest;

class UpdateServerSettingsRequest extends StoreInstallationRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        return [...parent::rules(), 'current_password' => ['required', 'current_password:admin'],
            'intent' => ['nullable', 'in:test,save']];
    }
}
