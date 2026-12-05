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
        return [...parent::rules(), 'background_access' => ['sometimes', 'boolean'], 'current_password' => ['required', 'current_password:admin'],
            'intent' => ['nullable', 'in:test,save']];
    }

    public function deployment(): array
    {
        $deployment = parent::deployment();
        if ($this->has('background_access')) {
            $deployment['background_access'] = $this->boolean('background_access');
        }

        return $deployment;
    }
}
