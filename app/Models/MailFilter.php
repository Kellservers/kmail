<?php

namespace App\Models;

use Database\Factories\MailFilterFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MailFilter extends Model
{
    /** @use HasFactory<MailFilterFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['name', 'conditions', 'actions', 'priority', 'enabled', 'remote_script'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['conditions' => 'array', 'actions' => 'array', 'priority' => 'integer', 'enabled' => 'boolean'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'account_id');
    }
}
