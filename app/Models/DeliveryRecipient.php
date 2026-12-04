<?php

namespace App\Models;

use Database\Factories\DeliveryRecipientFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryRecipient extends Model
{
    /** @use HasFactory<DeliveryRecipientFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['address', 'state', 'diagnostic_code'];

    public function outboundMessage(): BelongsTo
    {
        return $this->belongsTo(OutboundMessage::class, 'outbound_message_id');
    }
}
