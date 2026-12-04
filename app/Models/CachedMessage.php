<?php

namespace App\Models;

use Database\Factories\CachedMessageFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CachedMessage extends Model
{
    /** @use HasFactory<CachedMessageFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['subject', 'sender', 'recipients', 'flags', 'size', 'has_attachments', 'received_at', 'cached_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sender' => 'array',
            'recipients' => 'array',
            'flags' => 'array',
            'has_attachments' => 'boolean',
            'received_at' => 'immutable_datetime',
            'cached_at' => 'immutable_datetime',
        ];
    }

    public function reference(): BelongsTo
    {
        return $this->belongsTo(MessageReference::class, 'message_reference_id');
    }
}
