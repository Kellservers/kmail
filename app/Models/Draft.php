<?php

namespace App\Models;

use Database\Factories\DraftFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Draft extends Model
{
    /** @use HasFactory<DraftFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['revision', 'content', 'status'];

    protected $hidden = ['content'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'content' => 'encrypted:array',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'account_id');
    }

    public function identity(): BelongsTo
    {
        return $this->belongsTo(MailIdentity::class, 'identity_id');
    }

    public function remoteReference(): BelongsTo
    {
        return $this->belongsTo(MessageReference::class, 'remote_reference_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PrivateAttachment::class, 'draft_id');
    }
}
