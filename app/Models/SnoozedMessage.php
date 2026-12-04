<?php

namespace App\Models;

use Database\Factories\SnoozedMessageFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SnoozedMessage extends Model
{
    /** @use HasFactory<SnoozedMessageFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['wake_at', 'state', 'recovery'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['wake_at' => 'immutable_datetime', 'recovery' => 'array'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'account_id');
    }

    public function reference(): BelongsTo
    {
        return $this->belongsTo(MessageReference::class, 'message_reference_id');
    }

    public function originFolder(): BelongsTo
    {
        return $this->belongsTo(MailFolder::class, 'origin_folder_id');
    }
}
