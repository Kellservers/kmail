<?php

namespace App\Models;

use Database\Factories\MailFolderFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MailFolder extends Model
{
    /** @use HasFactory<MailFolderFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['remote_path', 'delimiter', 'role', 'subscribed', 'uidvalidity', 'uidnext', 'highest_modseq', 'message_count', 'unread_count'];

    protected $hidden = ['remote_path', 'path_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'subscribed' => 'boolean',
            'uidvalidity' => 'integer',
            'uidnext' => 'integer',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'account_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(MessageReference::class, 'folder_id');
    }

    public function syncState(): HasOne
    {
        return $this->hasOne(SyncState::class, 'folder_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $folder): void {
            $folder->path_hash = hash('sha256', $folder->remote_path);
        });
    }
}
