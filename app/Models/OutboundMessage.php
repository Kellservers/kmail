<?php

namespace App\Models;

use App\Domain\Delivery\DeliveryState;
use Database\Factories\OutboundMessageFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OutboundMessage extends Model
{
    /** @use HasFactory<OutboundMessageFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['message_id', 'idempotency_key', 'snapshot', 'state', 'revision', 'attempt_count', 'scheduled_at', 'next_attempt_at', 'accepted_at', 'lease_token', 'lease_expires_at', 'last_error_code'];

    protected $hidden = ['snapshot', 'lease_token', 'idempotency_key'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'snapshot' => 'encrypted:array',
            'state' => DeliveryState::class,
            'revision' => 'integer',
            'attempt_count' => 'integer',
            'scheduled_at' => 'immutable_datetime',
            'next_attempt_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
            'lease_expires_at' => 'immutable_datetime',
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

    public function recipients(): HasMany
    {
        return $this->hasMany(DeliveryRecipient::class, 'outbound_message_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PrivateAttachment::class, 'outbound_message_id');
    }
}
