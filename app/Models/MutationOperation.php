<?php

namespace App\Models;

use Database\Factories\MutationOperationFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutationOperation extends Model
{
    /** @use HasFactory<MutationOperationFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['kind', 'state', 'reconciliation', 'revision'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['reconciliation' => 'array', 'revision' => 'integer'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'account_id');
    }

    public function reference(): BelongsTo
    {
        return $this->belongsTo(MessageReference::class, 'message_reference_id');
    }
}
