<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Envoi groupé WhatsApp d'une offre aux prospects d'un métier. */
class Campaign extends Model
{
    public const STATUSES = [
        'brouillon' => ['Brouillon', 'bg-slate-100 text-slate-700'],
        'envoi' => ['Envoi en cours', 'bg-emerald-100 text-emerald-800'],
        'pause' => ['En pause', 'bg-amber-100 text-amber-800'],
        'termine' => ['Terminé', 'bg-sky-100 text-sky-800'],
    ];

    protected $fillable = ['name', 'product', 'text', 'template', 'template_lang', 'keywords', 'status', 'prepared_at'];

    protected function casts(): array
    {
        return ['prepared_at' => 'datetime'];
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(CampaignRecipient::class);
    }

    /** @return string[] */
    public function keywordList(): array
    {
        return collect(preg_split('/[\r\n,]+/', $this->keywords))->map(fn ($k) => trim($k))->filter()->unique()->values()->all();
    }

    /** Offre du 29/12/2026 : pack 01Salon + 01Fidélité pour les coiffeurs et salons de beauté. */
    public static function packSalonDefaults(): array
    {
        return [
            'name' => 'Pack 01Salon + 01Fidélité à 7 500 DA',
            'product' => 'fidelite',
            'template_lang' => 'ar',
            'keywords' => implode("\n", ['coiff', 'barb', 'beauté', 'beaute', 'esthéti', 'esthetic', 'institut', 'onglerie', 'maquill', 'hammam', 'حلاق', 'كوافير', 'تجميل', 'صالون حلاقة', 'صالون تجميل', 'hair', 'beauty', 'nail']),
            'text' => "السلام عليكم، معك 01Consulting.\n\nعرض خاص للحلاقين وصالونات التجميل: 01Salon + 01Fidélité معاً بـ 7500 دج للعام بدل 9400 دج.\n\n✂️ طابور انتظار ومواعيد من هاتف الزبون، دون ازدحام في المحل\n🎁 بطاقة وفاء: كل زبون تمّت خدمته يربح طابعه تلقائياً، برمز QR واحد\n\n14 يوماً مجاناً للتجربة. هل تريد أن أشرح لك كيف يعمل؟\n\n(للتوقف عن تلقي الرسائل اكتب « stop »)",
        ];
    }
}
