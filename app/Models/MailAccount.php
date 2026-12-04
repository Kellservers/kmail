<?php

namespace App\Models;

use App\Domain\Identity\AccountStatus;
use Database\Factories\MailAccountFactory;
use DomainException;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MailAccount extends Model
{
    /** @use HasFactory<MailAccountFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['server_fingerprint', 'profile_key', 'remote_login', 'display_address', 'display_name', 'auth_type', 'status', 'capabilities', 'capabilities_checked_at'];

    protected $hidden = ['remote_login', 'identity_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => AccountStatus::class,
            'capabilities' => 'array',
            'capabilities_checked_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(AccountCredential::class, 'account_id');
    }

    public function folders(): HasMany
    {
        return $this->hasMany(MailFolder::class, 'account_id');
    }

    public function identities(): HasMany
    {
        return $this->hasMany(MailIdentity::class, 'account_id');
    }

    public function drafts(): HasMany
    {
        return $this->hasMany(Draft::class, 'account_id');
    }

    public function outboundMessages(): HasMany
    {
        return $this->hasMany(OutboundMessage::class, 'account_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $account): void {
            if ($account->exists && ($account->isDirty('profile_key') || $account->isDirty('remote_login') || $account->isDirty('user_id') || $account->isDirty('server_fingerprint'))) {
                throw new DomainException('Mailbox identity and ownership are immutable; disconnect and authenticate a new account.');
            }
            $account->identity_hash = hash('sha256', json_encode([$account->profile_key, $account->remote_login, $account->server_fingerprint], JSON_THROW_ON_ERROR));
        });
    }
}
