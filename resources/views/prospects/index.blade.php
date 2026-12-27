@extends('layouts.app', ['title' => 'Prospection', 'wide' => true])
@section('content')
@php($st = \App\Models\Prospect::STATUSES)
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-sm font-bold text-brand">Tous les produits</p>
        <h1 class="text-3xl font-extrabold text-navy">Prospection</h1>
        <p class="mt-1 max-w-2xl text-muted">Votre tableau d'appels : tapez directement dans les cases, tout s'enregistre tout seul.</p>
    </div>
    <div class="flex gap-2">
        <a class="btn btn-line" href="{{ route('prospects.export') }}">Exporter (Excel)</a>
        <button type="button" class="btn" data-add="{{ route('prospects.store') }}">+ Nouveau prospect</button>
    </div>
</div>

@if ($sync['added'])
    <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ $sync['added'] }} nouveau(x) prospect(s) venu(s) de WhatsApp ajouté(s).</div>
@endif
@foreach ($sync['errors'] as $err)
    <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Contacts WhatsApp non récupérés ({{ $err }}). Ils seront ajoutés à la prochaine ouverture.</div>
@endforeach

<div class="mt-6 flex flex-wrap items-center gap-2">
    @php($chip = fn ($key, $label, $n, $cls = '') => '<a href="'.route('prospects.index', array_filter(['statut' => $key, 'q' => $q])).'" class="chip '.($status === $key ? 'on' : '').' '.$cls.'">'.e($label).' <b>'.$n.'</b></a>')
    {!! $chip(null, 'Tous', $counts->sum()) !!}
    {!! $chip('whatsapp', 'Venus de WhatsApp', $fromWa) !!}
    {!! $chip('aujourdhui', 'À rappeler aujourd\'hui', $due, $due ? 'warn' : '') !!}
    @foreach ($st as $k => [$label]) {!! $chip($k, $label, $counts[$k] ?? 0) !!} @endforeach
    <form method="get" class="ms-auto flex gap-2">
        @if ($status) <input type="hidden" name="statut" value="{{ $status }}"> @endif
        <input class="input min-h-9 w-56 text-sm" name="q" value="{{ $q }}" placeholder="Rechercher (nom, tél., ville…)" aria-label="Rechercher">
        <button class="btn btn-sm btn-line">OK</button>
    </form>
</div>

<div class="card mt-4 overflow-x-auto">
    <table class="sheet" data-token="{{ csrf_token() }}">
        <thead><tr>
            <th>Statut</th><th>Commerce</th><th>Contact</th><th>Téléphone</th><th>Ville</th><th>Activité</th><th>Produit</th><th>Prochain appel</th><th>Dernier appel</th><th class="min-w-64">Notes</th><th></th>
        </tr></thead>
        <tbody data-rows>
            @foreach ($prospects as $p) @include('prospects.row', ['p' => $p]) @endforeach
        </tbody>
    </table>
    <p data-empty class="p-6 text-muted {{ $prospects->isEmpty() ? '' : 'hidden' }}">
        {{ $q || $status ? 'Aucun prospect pour ce filtre.' : 'Aucun prospect pour l\'instant. Cliquez sur « + Nouveau prospect » pour ajouter une ligne.' }}
    </p>
</div>
<p class="hint mt-3">Astuce : choisir un statut d'appel (Déjà appelé, À rappeler…) ou cliquer sur « +1 » note l'appel avec la date et l'heure. Les lignes en jaune sont à rappeler aujourd'hui ou en retard. Les personnes qui écrivent au robot WhatsApp sont ajoutées automatiquement (💬).</p>

<datalist id="activities">
    @foreach (['Café', 'Restaurant', 'Fast-food', 'Pizzeria', 'Pâtisserie', 'Boulangerie', 'Pharmacie', 'Parapharmacie', 'Supérette', 'Salon de coiffure', 'Institut de beauté', 'Boutique vêtements', 'Cosmétiques', 'Salle de sport'] as $a)<option value="{{ $a }}">@endforeach
</datalist>
<script type="application/json" id="status-classes">@json(collect($st)->map(fn ($s) => $s[1]))</script>
@endsection
