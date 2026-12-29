<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Order extends Model
{
    public const STATUSES = [
        'nouvelle' => ['Nouvelle', 'bg-amber-100 text-amber-800'],
        'contactee' => ['Contactée', 'bg-sky-100 text-sky-800'],
        'payee' => ['Payée / activée', 'bg-emerald-100 text-emerald-800'],
        'annulee' => ['Annulée', 'bg-slate-100 text-slate-600'],
    ];

    protected $fillable = ['product', 'whatsapp_order_id', 'plan', 'plan_label', 'price', 'period', 'shop', 'name', 'phone', 'city', 'activity', 'message', 'lang', 'status', 'notes', 'ip'];

    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    /** Formules commandables maintenant (les offres datées n'apparaissent que pendant leur période). */
    public static function availablePlans(?Carbon $at = null): array
    {
        $at ??= now();

        return collect(config('orders.plans'))->filter(function ($p) use ($at) {
            if (isset($p['from']) && $at->lt(Carbon::parse($p['from']))) return false;
            if (isset($p['until']) && $at->gt(Carbon::parse($p['until']))) return false;
            return true;
        })->all();
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public static function newCount(): int
    {
        return static::where('status', 'nouvelle')->count();
    }

    /** Numéro au format international sans « + » (WhatsApp), en supposant l'Algérie. */
    public function waNumber(): ?string
    {
        $d = preg_replace('/\D/', '', $this->phone);
        if ($d === '') return null;
        if (str_starts_with($d, '00')) $d = substr($d, 2);
        if (str_starts_with($d, '0')) $d = '213'.substr($d, 1);
        return $d;
    }
}
