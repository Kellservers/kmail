<?php

namespace Database\Factories;

use App\Models\Draft;
use App\Models\PrivateAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PrivateAttachment> */
class PrivateAttachmentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['draft_id' => Draft::factory(), 'account_id' => fn (array $attributes): string => Draft::findOrFail($attributes['draft_id'])->account_id, 'disk' => 'webmail', 'storage_key' => 'attachments/'.fake()->uuid(), 'filename' => 'document.txt', 'mime_type' => 'text/plain', 'size' => 4, 'checksum' => hash('sha256', 'test'), 'scan_status' => 'pending'];
    }
}
