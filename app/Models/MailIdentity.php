<?php

namespace App\Models;

use Database\Factories\MailIdentityFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MailIdentity extends Model
{
    /** @use HasFactory<MailIdentityFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['display_name', 'address', 'reply_to', 'verified_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'verified_at' => 'immutable_datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'account_id');
    }
}
