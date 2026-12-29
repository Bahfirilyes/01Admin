@extends('layouts.app', ['title' => 'Envois groupés'])
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-sm font-bold text-brand">Robot WhatsApp</p>
        <h1 class="text-3xl font-extrabold text-navy">Envois groupés</h1>
        <p class="mt-1 max-w-2xl text-muted">Une offre envoyée par le robot aux prospects d'un métier, une seule fois chacun, lentement pour protéger le numéro.</p>
    </div>
    <a class="btn" href="{{ route('campaigns.create') }}">Nouvel envoi groupé</a>
</div>

<div class="mt-6 grid gap-4">
@forelse ($campaigns as $c)
    <a href="{{ route('campaigns.show', $c) }}" class="card block p-5 hover:border-navy">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-extrabold text-navy">{{ $c->name }}</h2>
            <span class="pill {{ \App\Models\Campaign::STATUSES[$c->status][1] }}">{{ \App\Models\Campaign::STATUSES[$c->status][0] }}</span>
        </div>
        <p class="mt-1 text-sm text-muted">{{ $c->sent }} envoyé(s) · {{ $c->to_send }} à envoyer · {{ $c->excluded }} exclu(s){{ $c->failed ? ' · '.$c->failed.' échec(s)' : '' }} · créé le {{ $c->created_at->format('d/m/Y') }}</p>
    </a>
@empty
    <p class="card p-6 text-muted">Aucun envoi groupé. Le premier est prêt à remplir : « Nouvel envoi groupé ».</p>
@endforelse
</div>
@endsection
