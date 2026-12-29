<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignRecipient extends Model
{
    public const STATUSES = [
        'a_envoyer' => ['À envoyer', 'bg-slate-100 text-slate-700'],
        'envoye' => ['Envoyé', 'bg-emerald-100 text-emerald-800'],
        'echec' => ['Échec', 'bg-red-100 text-red-800'],
        'exclu' => ['Exclu', 'bg-amber-100 text-amber-800'],
    ];

    protected $fillable = ['campaign_id', 'prospect_id', 'wa_id', 'name', 'why', 'mode', 'status', 'note', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    /** Le robot ne peut pas lui écrire (hors 24 h sans modèle, échec, conversation en cours) : l'utilisateur peut, sauf « stop » ou retrait. */
    public function manualAllowed(): bool
    {
        return in_array($this->status, ['exclu', 'echec'], true) && ! $this->blocked();
    }

    public function blocked(): bool
    {
        return str_contains((string) $this->note, 'stop') || str_contains((string) $this->note, 'ne plus recevoir') || $this->note === 'Retiré à la main.';
    }

    public function scopeManual($q)
    {
        return $q->whereIn('status', ['exclu', 'echec'])
            ->where(fn ($w) => $w->whereNull('note')->orWhere(fn ($n) => $n->where('note', 'not like', '%stop%')->where('note', 'not like', '%ne plus recevoir%')->where('note', '!=', 'Retiré à la main.')));
    }

    /** Lien qui ouvre WhatsApp sur ce numéro, message déjà écrit. */
    public function waLink(string $text): string
    {
        return 'https://wa.me/'.$this->wa_id.'?text='.rawurlencode($text);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}
