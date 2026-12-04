<?php

namespace App\Models;

use Database\Factories\PrivateAttachmentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrivateAttachment extends Model
{
    /** @use HasFactory<PrivateAttachmentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['disk', 'storage_key', 'filename', 'mime_type', 'size', 'checksum', 'scan_status', 'expires_at'];

    protected $hidden = ['storage_key', 'checksum'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'expires_at' => 'immutable_datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'account_id');
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(Draft::class, 'draft_id');
    }

    public function outboundMessage(): BelongsTo
    {
        return $this->belongsTo(OutboundMessage::class, 'outbound_message_id');
    }
}
