<?php

namespace App\Http\Requests\Mail;

use Illuminate\Foundation\Http\FormRequest;

class UploadDraftAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web') !== null;
    }

    public function rules(): array
    {
        return ['file' => ['required', 'file', 'max:'.(int) ceil(config('webmail.max_attachment_bytes') / 1024)]];
    }
}
