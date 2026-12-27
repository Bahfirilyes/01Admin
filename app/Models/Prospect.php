<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prospect extends Model
{
    public const STATUSES = [
        'a_appeler'   => ['À appeler', 'bg-slate-100 text-slate-700'],
        'rappeler'    => ['À rappeler', 'bg-amber-100 text-amber-800'],
        'appele'      => ['Déjà appelé', 'bg-sky-100 text-sky-800'],
        'injoignable' => ['Injoignable', 'bg-orange-100 text-orange-800'],
        'interesse'   => ['Intéressé', 'bg-violet-100 text-violet-800'],
        'demo'        => ['Démo faite', 'bg-indigo-100 text-indigo-800'],
        'client'      => ['Devenu client', 'bg-emerald-100 text-emerald-800'],
        'refus'       => ['Pas intéressé', 'bg-red-100 text-red-700'],
    ];

    // statuts qui comptent comme « un appel passé »
    public const CALLED = ['rappeler', 'appele', 'injoignable', 'interesse', 'demo', 'client', 'refus'];

    public const FIELDS = ['shop', 'contact', 'phone', 'city', 'activity', 'product', 'status', 'next_call', 'notes'];

    protected $fillable = self::FIELDS;

    protected function casts(): array
    {
        return [
            'next_call' => 'date',
            'last_call_at' => 'datetime',
            'last_message_at' => 'datetime',
            'calls' => 'integer',
        ];
    }

    /** Numéro au format international sans « + » (pour WhatsApp), en supposant l'Algérie. */
    public function waNumber(): ?string
    {
        $d = preg_replace('/\D/', '', (string) $this->phone);
        if ($d === '') return null;
        if (str_starts_with($d, '00')) $d = substr($d, 2);
        if (str_starts_with($d, '0')) $d = '213'.substr($d, 1);
        return $d;
    }

    /** A réécrit sur WhatsApp depuis le dernier appel noté. */
    public function wroteAgain(): bool
    {
        return $this->last_message_at && $this->last_call_at && $this->last_message_at->gt($this->last_call_at);
    }

    public static function products(): array
    {
        return collect(config('products'))->map(fn ($p) => $p['name'])->all() + ['autre' => 'Autre'];
    }
}
