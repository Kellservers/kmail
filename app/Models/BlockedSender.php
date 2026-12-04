<?php

namespace App\Models;

use Database\Factories\BlockedSenderFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedSender extends Model
{
    /** @use HasFactory<BlockedSenderFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['kind', 'normalized_value'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'account_id');
    }
}
