<?php

namespace App\Models;

use Database\Factories\ContactAddressFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactAddress extends Model
{
    /** @use HasFactory<ContactAddressFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['type', 'address', 'normalized_address'];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }
}
