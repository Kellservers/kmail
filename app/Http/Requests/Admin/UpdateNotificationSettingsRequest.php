<?php

namespace App\Http\Requests\Admin;

use App\Application\Admin\NotificationSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateNotificationSettingsRequest extends FormRequest
{
    private ?array $credential = null;

    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        return ['mode' => ['sometimes', 'in:relay,direct'],
            'relay_url' => ['nullable', 'url:https', 'max:2048'],
            'relay_token' => ['nullable', 'string', 'min:32', 'max:256', 'regex:/^[A-Za-z0-9_-]+$/D'],
            'enabled' => ['required', 'boolean'], 'remove_credentials' => ['sometimes', 'boolean'],
            'firebase_credentials' => ['nullable', 'file', 'max:64'],
            'current_password' => ['required', 'current_password:admin']];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            if ($this->input('mode') === 'relay') {
                $saved = app(NotificationSettings::class)->saved();
                $url = (string) ($this->input('relay_url') ?: ($saved['relay_url'] ?? ''));
                $parts = parse_url($url);
                if ($this->boolean('enabled') && (($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || ! empty($parts['user']) || ! empty($parts['pass']) || ! empty($parts['query']) || ! empty($parts['fragment']))) {
                    $validator->errors()->add('relay_url', 'Enter the HTTPS relay API URL without credentials, query parameters, or a fragment.');
                }
                if ($this->boolean('enabled') && ! filled($this->input('relay_token')) && empty($saved['relay_token'])) {
                    $validator->errors()->add('relay_token', 'Enter the installation credential issued by the relay operator.');
                }

                return;
            }
            if ($this->boolean('remove_credentials') && $this->boolean('enabled')) {
                $validator->errors()->add('remove_credentials', 'Disable notifications before removing the credential.');

                return;
            }
            if ($file = $this->file('firebase_credentials')) {
                try {
                    $key = json_decode($file->get(), true, 32, JSON_THROW_ON_ERROR);
                    if (! is_array($key) || ($key['type'] ?? null) !== 'service_account'
                        || ($key['project_id'] ?? null) !== config('mobile.firebase_project_id')
                        || ! is_string($key['client_email'] ?? null) || ! filter_var($key['client_email'], FILTER_VALIDATE_EMAIL)
                        || ! is_string($key['private_key_id'] ?? null) || ! preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $key['private_key_id'])
                        || ! is_string($key['private_key'] ?? null)) {
                        throw new \RuntimeException;
                    }
                    $private = @openssl_pkey_get_private($key['private_key']);
                    $details = $private ? openssl_pkey_get_details($private) : false;
                    if (! $details || $details['type'] !== OPENSSL_KEYTYPE_RSA || $details['bits'] < 2048) {
                        throw new \RuntimeException;
                    }
                    $this->credential = array_intersect_key($key, array_flip(['type', 'project_id', 'client_email', 'private_key_id', 'private_key']));
                } catch (\Throwable) {
                    $validator->errors()->add('firebase_credentials', 'Upload a valid Firebase service-account JSON for '.config('mobile.firebase_project_id').'. The public google-services.json file is not a sender credential.');
                }
            }
            if ($this->boolean('enabled') && $this->credential === null && empty(app(NotificationSettings::class)->saved()['credentials'])) {
                $validator->errors()->add('firebase_credentials', 'Upload a Firebase service-account JSON before enabling notifications.');
            }
        }];
    }

    public function credential(): ?array
    {
        return $this->credential;
    }
}
