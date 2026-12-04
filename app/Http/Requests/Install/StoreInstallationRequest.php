<?php

namespace App\Http\Requests\Install;

use App\Domain\Mail\ServerEndpoint;
use App\Exceptions\InvalidMailConfiguration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoreInstallationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'preset' => ['sometimes', Rule::in(array_keys(config('mailpresets')))],
            'auth_method' => ['sometimes', Rule::in(['password', 'oauth2'])],
            'name' => ['required', 'string', 'max:80', 'regex:/^[^\r\n]+$/u'],
            'domains' => ['nullable', 'string', 'max:1000'],
            'imap_host' => ['required', 'string', 'max:253'],
            'imap_port' => ['required', 'integer', 'between:1,65535'],
            'imap_encryption' => ['required', Rule::in(['implicit_tls', 'starttls'])],
            'smtp_host' => ['required', 'string', 'max:253'],
            'smtp_port' => ['required', 'integer', 'between:1,65535'],
            'smtp_encryption' => ['required', Rule::in(['implicit_tls', 'starttls'])],
            'theme' => ['required', Rule::in(['system', 'light', 'dark'])],
            'max_attachment_bytes' => ['required', 'integer', 'between:1024,104857600'],
        ];
    }

    /** @return array<string, mixed> */
    public function deployment(): array
    {
        $data = $this->validated();
        $domains = array_values(array_unique(array_map(strtolower(...), array_filter(array_map('trim', explode(',', $data['domains'] ?? ''))))));
        foreach ($domains as $domain) {
            if (filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
                throw ValidationException::withMessages(['domains' => 'Enter valid, comma-separated mailbox domains.']);
            }
        }
        $preset = $data['preset'] ?? 'custom';
        $auth = $data['auth_method'] ?? config('mailpresets.'.$preset.'.auth_method', 'password');
        if ($preset === 'microsoft365' && $auth !== 'oauth2') {
            throw ValidationException::withMessages(['auth_method' => 'Microsoft 365 requires OAuth 2.0 authentication.']);
        }
        $profile = ['domains' => $domains, 'auth_modes' => [$auth], 'sieve' => null];
        foreach (['imap', 'smtp'] as $protocol) {
            $profile[$protocol] = ['host' => $data[$protocol.'_host'], 'port' => (int) $data[$protocol.'_port'], 'encryption' => $data[$protocol.'_encryption']];
            try {
                ServerEndpoint::fromArray($profile[$protocol]);
            } catch (InvalidMailConfiguration) {
                throw ValidationException::withMessages([$protocol.'_host' => 'Enter a valid mail server hostname. TLS is required.']);
            }
        }

        return ['mail_preset' => $preset, 'name' => $data['name'], 'theme' => $data['theme'], 'max_attachment_bytes' => (int) $data['max_attachment_bytes'],
            'default_profile' => 'default', 'profiles' => ['default' => $profile]];
    }
}
