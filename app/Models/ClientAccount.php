<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Compte d'un produit rattaché à un client 01Consulting. */
class ClientAccount extends Model
{
    protected $fillable = ['client_id', 'product', 'account_id', 'label', 'detached_at'];

    protected function casts(): array
    {
        return ['detached_at' => 'datetime'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
