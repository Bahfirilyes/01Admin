@extends('layouts.app', ['title' => $campaign->name])
@section('content')
@php($st = \App\Models\CampaignRecipient::STATUSES)
@php($toSend = $counts['a_envoyer'] ?? 0)
<a class="text-sm font-bold text-brand hover:underline" href="{{ route('campaigns.index') }}">← Envois groupés</a>
<div class="mt-1 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="flex flex-wrap items-center gap-2 text-3xl font-extrabold text-navy">{{ $campaign->name }}
            <span class="pill text-sm {{ \App\Models\Campaign::STATUSES[$campaign->status][1] }}">{{ \App\Models\Campaign::STATUSES[$campaign->status][0] }}</span></h1>
        <p class="mt-1 text-muted">
            @if ($campaign->prepared_at) Liste préparée le {{ $campaign->prepared_at->format('d/m/Y à H:i') }} · @endif
            {{ $modes['texte'] ?? 0 }} par message libre (gratuit) · {{ $modes['modele'] ?? 0 }} par le modèle Meta{{ $campaign->template ? ' « '.$campaign->template.' »' : '' }} (payant)
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        @if ($campaign->status !== 'envoi')
            <a class="btn btn-line" href="{{ route('campaigns.edit', $campaign) }}">Modifier</a>
            <form method="post" action="{{ route('campaigns.prepare', $campaign) }}">@csrf<button class="btn btn-line">{{ $campaign->prepared_at ? 'Refaire la liste' : 'Préparer la liste' }}</button></form>
            @if ($toSend)
                <form method="post" action="{{ route('campaigns.status', $campaign) }}" data-confirm="Envoyer l'offre à {{ $toSend }} prospect(s) par le robot WhatsApp ? Les envois partent peu à peu ({{ config('campaigns.per_run') }} par minute, de {{ config('campaigns.hours')[0] }} h à {{ config('campaigns.hours')[1] }} h).">
                    @csrf <input type="hidden" name="status" value="envoi">
                    <button class="btn">{{ $campaign->status === 'pause' ? 'Reprendre' : 'Lancer' }} l'envoi ({{ $toSend }})</button>
                </form>
            @endif
        @else
            <form method="post" action="{{ route('campaigns.status', $campaign) }}">@csrf<input type="hidden" name="status" value="pause"><button class="btn">Mettre en pause</button></form>
        @endif
    </div>
</div>

<details class="card mt-6 p-5">
    <summary class="cursor-pointer font-bold text-navy">Message envoyé</summary>
    <p class="mt-3 whitespace-pre-line rounded-lg bg-soft p-4 text-sm" dir="auto">{{ $campaign->text }}</p>
</details>

<p class="mt-4 text-sm text-muted">Aujourd'hui : {{ $today }} / {{ config('campaigns.per_day') }} envois (tous envois groupés confondus).</p>

<div class="mt-4 flex flex-wrap gap-2">
    <a href="{{ route('campaigns.show', $campaign) }}" class="chip {{ $filter ? '' : 'on' }}">Tous <b>{{ $counts->sum() }}</b></a>
    @foreach ($st as $k => [$label])
        <a href="{{ route('campaigns.show', [$campaign, 'statut' => $k]) }}" class="chip {{ $filter === $k ? 'on' : '' }}">{{ $label }} <b>{{ $counts[$k] ?? 0 }}</b></a>
    @endforeach
    <a href="{{ route('campaigns.show', [$campaign, 'statut' => 'main']) }}" class="chip {{ $filter === 'main' ? 'on' : '' }} {{ $manual ? 'warn' : '' }}">À envoyer moi-même <b>{{ $manual }}</b></a>
</div>
@if ($manual)
    <p class="mt-3 text-sm text-muted">Le robot ne peut pas écrire à {{ $manual }} prospect(s) (plus de 24 h sans message et pas de modèle Meta, échec, ou conversation en cours avec vous). « Envoyer moi-même » ouvre votre WhatsApp avec le message déjà écrit : touchez Envoyer, puis revenez cliquer « C'est envoyé ».</p>
@endif

<div class="card mt-4 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="border-b border-line text-xs text-muted"><tr><th class="p-3 text-start">Prospect</th><th class="p-3 text-start">Pourquoi</th><th class="p-3 text-start">Envoi</th><th class="p-3 text-start">Statut</th><th class="p-3"></th></tr></thead>
        <tbody>
        @forelse ($recipients as $r)
            <tr class="border-b border-line last:border-0 align-top">
                <td class="p-3"><b class="text-navy">{{ $r->name ?: '—' }}</b><span class="block text-xs text-muted" dir="ltr">+{{ $r->wa_id }}</span></td>
                <td class="p-3 text-muted">{{ $r->why }}</td>
                <td class="p-3">{{ ['texte' => 'Message libre', 'modele' => 'Modèle Meta', 'manuel' => 'À la main'][$r->mode] ?? '—' }}</td>
                <td class="p-3"><span class="pill {{ $st[$r->status][1] }}">{{ $st[$r->status][0] }}</span>
                    @if ($r->sent_at)<span class="block text-xs text-muted">{{ $r->sent_at->format('d/m H:i') }}</span>@endif
                    @if ($r->note)<span class="block text-xs text-muted">{{ $r->note }}</span>@endif
                </td>
                <td class="p-3 text-end">
                    @if ($r->manualAllowed())
                        <div class="mb-2 flex flex-wrap justify-end gap-1.5">
                            <a class="btn btn-sm bg-[#1faa53] hover:bg-[#178a43]" href="{{ $r->waLink($campaign->text) }}" target="_blank" rel="noopener">Envoyer moi-même ↗</a>
                            <form method="post" action="{{ route('campaigns.manual', [$campaign, $r]) }}">@csrf<button class="btn btn-sm btn-line">C'est envoyé</button></form>
                        </div>
                    @endif
                    @if (in_array($r->status, ['a_envoyer', 'exclu', 'echec'], true) && ! $r->blocked() || $r->note === 'Retiré à la main.')
                        <form method="post" action="{{ route('campaigns.toggle', [$campaign, $r]) }}">@csrf<button class="text-xs font-semibold {{ $r->status === 'a_envoyer' ? 'text-red-600' : 'text-brand' }} hover:underline">{{ $r->status === 'a_envoyer' ? 'Retirer' : 'Remettre' }}</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-6 text-muted">{{ $campaign->prepared_at ? 'Personne dans cette catégorie.' : 'Cliquez sur « Préparer la liste » : les prospects du métier visé apparaîtront ici, sans rien envoyer.' }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $recipients->links() }}</div>

@if ($campaign->status !== 'envoi')
    <form method="post" action="{{ route('campaigns.destroy', $campaign) }}" class="mt-8 text-end" data-confirm="Supprimer l'envoi groupé « {{ $campaign->name }} » et sa liste ?">
        @csrf @method('delete')<button class="text-xs font-semibold text-red-600 hover:underline">Supprimer cet envoi groupé</button>
    </form>
@endif
@endsection
