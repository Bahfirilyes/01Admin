<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Paiement d'abonnement encaissé, noté à la main. */
class Payment extends Model
{
    public const METHODS = [
        'especes' => 'Espèces',
        'ccp' => 'Versement CCP',
        'baridimob' => 'BaridiMob',
        'virement' => 'Virement bancaire',
        'cheque' => 'Chèque',
        'autre' => 'Autre',
    ];

    /** Produit « pack » : 01Salon + 01Fidélité payés ensemble. */
    public const PACK = 'pack';

    protected $fillable = ['product', 'account_id', 'account_name', 'order_id', 'plan_label', 'amount', 'paid_at', 'method', 'reference', 'months', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'paid_at' => 'date', 'months' => 'integer', 'account_id' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Produits qu'on peut choisir : ceux de l'admin, plus le pack. */
    public static function products(): array
    {
        return collect(config('products'))->map(fn ($p) => $p['name'])->all() + [self::PACK => 'Pack 01Salon + 01Fidélité'];
    }

    public function productName(): string
    {
        return self::products()[$this->product] ?? $this->product;
    }

    public function methodName(): string
    {
        return self::METHODS[$this->method] ?? $this->method;
    }

    public static function money(int $n): string
    {
        return number_format($n, 0, ',', ' ').' DA';
    }
}
