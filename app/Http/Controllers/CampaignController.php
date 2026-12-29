<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Services\CampaignSender;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Envois groupés WhatsApp d'une offre aux prospects d'un métier. */
class CampaignController extends Controller
{
    public function index()
    {
        return view('campaigns.index', [
            'campaigns' => Campaign::withCount([
                'recipients as to_send' => fn ($q) => $q->where('status', 'a_envoyer'),
                'recipients as sent' => fn ($q) => $q->where('status', 'envoye'),
                'recipients as failed' => fn ($q) => $q->where('status', 'echec'),
                'recipients as excluded' => fn ($q) => $q->where('status', 'exclu'),
            ])->latest()->get(),
        ]);
    }

    public function create()
    {
        return view('campaigns.form', ['campaign' => new Campaign(Campaign::packSalonDefaults())]);
    }

    public function store(Request $request)
    {
        $campaign = Campaign::create($this->validated($request));

        return redirect()->route('campaigns.show', $campaign)->with('status', 'Envoi groupé créé. Préparez maintenant la liste des destinataires.');
    }

    public function edit(Campaign $campaign)
    {
        return view('campaigns.form', ['campaign' => $campaign]);
    }

    public function update(Request $request, Campaign $campaign)
    {
        $campaign->update($this->validated($request));

        return redirect()->route('campaigns.show', $campaign)->with('status', 'Envoi groupé enregistré.'.($campaign->recipients()->exists() ? ' Préparez de nouveau la liste si vous avez changé les mots du métier ou le modèle.' : ''));
    }

    public function show(Request $request, Campaign $campaign)
    {
        $filter = array_key_exists($request->query('statut'), CampaignRecipient::STATUSES) || $request->query('statut') === 'main' ? $request->query('statut') : null;

        return view('campaigns.show', [
            'campaign' => $campaign,
            'filter' => $filter,
            'counts' => $campaign->recipients()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'modes' => $campaign->recipients()->where('status', 'a_envoyer')->selectRaw('mode, count(*) as n')->groupBy('mode')->pluck('n', 'mode'),
            'manual' => $campaign->recipients()->manual()->count(),
            'recipients' => $campaign->recipients()->when($filter === 'main', fn ($q) => $q->manual())->when($filter && $filter !== 'main', fn ($q) => $q->where('status', $filter))->orderBy('id')->paginate(100)->withQueryString(),
            'today' => CampaignRecipient::where('status', 'envoye')->where('sent_at', '>=', now()->startOfDay())->count(),
        ]);
    }

    public function prepare(Campaign $campaign, CampaignSender $sender)
    {
        abort_if($campaign->status === 'envoi', 409, 'Mettez l\'envoi en pause avant de refaire la liste.');
        $r = $sender->prepare($campaign);

        return back()->with('status', "Liste prête : {$r['targets']} destinataire(s), {$r['excluded']} exclu(s). Vérifiez-la avant de lancer l'envoi.");
    }

    /** Lancer, mettre en pause ou reprendre. */
    public function status(Request $request, Campaign $campaign)
    {
        $to = $request->validate(['status' => ['required', Rule::in(['envoi', 'pause'])]])['status'];
        if ($to === 'envoi' && ! $campaign->recipients()->where('status', 'a_envoyer')->exists()) {
            return back()->with('error', 'Aucun destinataire à envoyer : préparez d\'abord la liste.');
        }
        $campaign->update(['status' => $to]);

        return back()->with('status', $to === 'envoi'
            ? 'Envoi lancé : '.config('campaigns.per_run').' message(s) par minute, de '.config('campaigns.hours')[0].' h à '.config('campaigns.hours')[1].' h, '.config('campaigns.per_day').' par jour au plus.'
            : 'Envoi en pause.');
    }

    /** Retirer un destinataire de la liste (ou le remettre). */
    public function toggle(Campaign $campaign, CampaignRecipient $recipient)
    {
        abort_unless($recipient->campaign_id === $campaign->id && in_array($recipient->status, ['a_envoyer', 'exclu', 'echec'], true), 404);
        $back = $recipient->status !== 'a_envoyer';
        $recipient->update($back ? ['status' => 'a_envoyer', 'note' => null] : ['status' => 'exclu', 'note' => 'Retiré à la main.']);
        if ($back && $campaign->status === 'termine') {
            $campaign->update(['status' => 'pause']);
        }

        return back()->with('status', ($recipient->name ?: '+'.$recipient->wa_id).($back ? ' remis dans la liste.' : ' retiré de la liste.'));
    }

    /** Message envoyé par l'utilisateur lui-même depuis son WhatsApp (bouton « Envoyer moi-même »). */
    public function manual(Campaign $campaign, CampaignRecipient $recipient)
    {
        abort_unless($recipient->campaign_id === $campaign->id && $recipient->manualAllowed(), 404);
        $recipient->update(['status' => 'envoye', 'mode' => 'manuel', 'sent_at' => now(), 'note' => 'Envoyé à la main depuis WhatsApp.']);
        if ($p = $recipient->prospect_id ? \App\Models\Prospect::find($recipient->prospect_id) : null) {
            $p->forceFill(['notes' => trim($p->notes."\n".'Offre WhatsApp envoyée à la main le '.now()->format('d/m/Y').' : '.$campaign->name)])->save();
        }

        return back()->with('status', ($recipient->name ?: '+'.$recipient->wa_id).' noté comme envoyé à la main.');
    }

    public function destroy(Campaign $campaign)
    {
        $campaign->delete();

        return redirect()->route('campaigns.index')->with('status', "Envoi groupé « {$campaign->name} » supprimé.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'product' => ['required', Rule::in(collect(config('products'))->filter(fn ($p) => $p['whatsapp'] ?? false)->keys()->all())],
            'text' => ['required', 'string', 'max:4000'],
            'template' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9_]+$/'],
            'template_lang' => ['required', 'string', 'max:10'],
            'keywords' => ['required', 'string', 'max:3000'],
        ], ['template.regex' => 'Le nom du modèle Meta s\'écrit en minuscules, chiffres et « _ » (ex. offre_pack_salon).'],
            ['name' => 'nom', 'text' => 'message', 'template' => 'modèle', 'keywords' => 'mots du métier']);
    }
}
