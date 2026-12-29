@extends('layouts.app', ['title' => 'Clients 01Consulting'])
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-sm font-bold text-brand">Tous les produits</p>
        <h1 class="text-3xl font-extrabold text-navy">Clients 01Consulting</h1>
        <p class="mt-1 max-w-2xl text-muted">Vos clients 01Consulting et tous leurs produits (MenuQR, 01Fidélité, 01Salon, 01Resto) regroupés sur une seule fiche. Page réservée à l'administration.</p>
    </div>
    <a class="btn" href="{{ route('clients.create') }}">Nouveau client</a>
</div>

<form method="get" class="mt-8 flex max-w-md gap-2">
    <label class="sr-only" for="q">Rechercher</label>
    <input class="input" id="q" name="q" value="{{ request('q') }}" placeholder="Nom ou e-mail">
    <button class="btn btn-line">Rechercher</button>
</form>

<div class="mt-6 grid gap-3">
@forelse ($clients as $c)
    <a href="{{ route('clients.show', $c) }}" class="card flex flex-wrap items-center justify-between gap-3 p-5 hover:border-[#b8c6d8]">
        <div class="min-w-0">
            <h2 class="text-lg font-extrabold text-navy">{{ $c->name }}</h2>
            <p class="text-sm text-muted">{{ $c->email }}{{ $c->whatsapp ? ' · +'.$c->whatsapp : '' }} · {{ $c->last_login_at ? 'dernière connexion le '.$c->last_login_at->format('d/m/Y') : 'jamais connecté' }}</p>
        </div>
        <div class="flex flex-wrap gap-1.5">
            @forelse ($links[$c->id] ?? [] as $l)
                <span class="pill bg-soft text-navy">{{ $products[$l->product]['name'] ?? $l->product }} · {{ $l->label }}</span>
            @empty
                <span class="pill bg-amber-100 text-amber-800">Aucun produit</span>
            @endforelse
        </div>
    </a>
@empty
    <p class="card p-6 text-muted">Aucun client 01Consulting{{ request('q') ? ' pour cette recherche' : '' }}. Créez-en un : ses produits ayant le même e-mail seront rattachés automatiquement.</p>
@endforelse
</div>
<div class="mt-6">{{ $clients->links() }}</div>
@endsection
