<?php

namespace App\Models;

use Database\Factories\MessageReferenceFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MessageReference extends Model
{
    /** @use HasFactory<MessageReferenceFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['uidvalidity', 'uid', 'message_id', 'provider_id', 'resolution_state'];

    protected $hidden = ['message_id', 'provider_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'uidvalidity' => 'integer',
            'uid' => 'integer',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'account_id');
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(MailFolder::class, 'folder_id');
    }

    public function cache(): HasOne
    {
        return $this->hasOne(CachedMessage::class, 'message_reference_id');
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class, 'message_labels', 'message_reference_id', 'label_id')->withPivot(['account_id', 'sync_status'])->withTimestamps();
    }
}
