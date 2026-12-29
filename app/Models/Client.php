<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

/** Client 01Consulting : fiche d'administration qui regroupe ses comptes produits (réservée à l'admin). */
class Client extends Authenticatable
{
    protected $fillable = ['name', 'email', 'whatsapp', 'password', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'last_login_at' => 'datetime'];
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(ClientAccount::class)->whereNull('detached_at')->orderBy('product')->orderBy('id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(ClientAccount::class);
    }

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = Str::lower(trim($value));
    }

    /** Lisible au téléphone : sans 0/O, 1/l/I. */
    public static function newPassword(): string
    {
        return collect(range(1, 10))->map(fn () => Str::of('abcdefghjkmnpqrstuvwxyz23456789')->substr(random_int(0, 30), 1))->implode('');
    }
}
