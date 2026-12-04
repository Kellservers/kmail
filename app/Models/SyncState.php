<?php

namespace App\Models;

use Database\Factories\SyncStateFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncState extends Model
{
    /** @use HasFactory<SyncStateFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['strategy', 'cursor', 'version', 'lease_token', 'lease_expires_at', 'last_success_at', 'next_sync_at', 'last_error_code'];

    protected $hidden = ['lease_token'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'cursor' => 'array',
            'version' => 'integer',
            'lease_expires_at' => 'immutable_datetime',
            'last_success_at' => 'immutable_datetime',
            'next_sync_at' => 'immutable_datetime',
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
}
