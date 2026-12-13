<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MobileGrant extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id'];

    protected $hidden = ['credential_secret', 'push_fid', 'push_fid_hash'];

    protected function casts(): array
    {
        return ['push_fid' => 'encrypted', 'push_enabled' => 'boolean', 'push_uidnext' => 'integer', 'push_uidvalidity' => 'integer', 'push_checked_at' => 'immutable_datetime', 'scopes' => 'array', 'credential_secret' => 'encrypted', 'credential_expires_at' => 'immutable_datetime', 'authorized_at' => 'immutable_datetime', 'last_used_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'account_id');
    }
}
