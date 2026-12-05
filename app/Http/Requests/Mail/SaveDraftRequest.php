<?php

namespace App\Http\Requests\Mail;

use Illuminate\Foundation\Http\FormRequest;

class SaveDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web') !== null;
    }

    public function rules(): array
    {
        return ['references' => ['nullable', 'array', 'max:49'], 'references.*' => ['string', 'max:998', 'regex:/^[^<>\s]+@[^<>\s]+$/'], 'identity_id' => ['nullable', 'uuid'], 'plain_text' => ['nullable', 'boolean'], 'reply_reference' => ['nullable', 'uuid'], 'mode' => ['nullable', 'in:compose,reply,reply-all,forward'], 'revision' => ['required', 'integer', 'min:0'], 'to' => ['nullable', 'string', 'max:4000'],
            'cc' => ['nullable', 'string', 'max:4000'], 'bcc' => ['nullable', 'string', 'max:4000'],
            'subject' => ['nullable', 'string', 'max:998', 'not_regex:/[\r\n]/'],
            'html' => ['nullable', 'string', 'max:200000'], 'text' => ['nullable', 'string', 'max:200000']];
    }
}
