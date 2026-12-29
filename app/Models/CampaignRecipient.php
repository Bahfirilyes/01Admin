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

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}
