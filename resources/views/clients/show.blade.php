@extends('layouts.app', ['title' => $client->name])
@section('content')
<a href="{{ route('clients.index') }}" class="text-sm font-semibold text-brand">← Clients 01Consulting</a>
<div class="mt-2 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl font-extrabold text-navy">{{ $client->name }}</h1>
        <p class="mt-1 text-muted">{{ $client->email }}{{ $client->whatsapp ? ' · +'.$client->whatsapp : '' }} · {{ $client->last_login_at ? 'dernière connexion le '.$client->last_login_at->format('d/m/Y à H:i') : 'jamais connecté' }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <form method="post" action="{{ route('clients.sync', $client) }}">@csrf<button class="btn btn-line">Rattacher par e-mail</button></form>
        <form method="post" action="{{ route('clients.password', $client) }}" data-confirm="Créer un nouveau mot de passe pour {{ $client->name }} ? L'ancien ne fonctionnera plus.">@csrf<button class="btn btn-line">Nouveau mot de passe</button></form>
    </div>
</div>

@if ($c = session('credentials'))
    @include('partials.credentials', ['c' => $c, 'product' => '01Consulting'])
@endif

<h2 class="mt-10 text-xl font-extrabold text-navy">Produits dans son espace</h2>
<div class="mt-4 grid gap-3">
@forelse ($cards as $card)
    @php($a = $card['account'])
    <section class="card flex flex-wrap items-center justify-between gap-3 p-5">
        <div class="min-w-0">
            <p class="text-sm font-bold text-brand">{{ $card['product']?->name() ?? $card['link']->product }}</p>
            <h3 class="flex flex-wrap items-center gap-2 text-lg font-extrabold text-navy">{{ $a['name'] ?? $card['link']->label }}
                @if ($a) @include('partials.status') <span class="pill bg-soft text-navy">{{ $a['plan_name'] }}</span> @endif
            </h3>
            @if ($a)
                <p class="text-sm text-muted">{{ $a['owner']['email'] }} · échéance {{ $a['expires_at'] ? \Illuminate\Support\Carbon::parse($a['expires_at'])->format('d/m/Y') : 'sans limite' }}</p>
            @else
                <p class="text-sm font-semibold text-amber-800">{{ $card['error'] }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($a)<a class="btn btn-line btn-sm" href="{{ route('accounts.index', ['product' => $card['link']->product, 'q' => $a['slug']]) }}">Voir dans {{ $card['product']->name() }}</a>@endif
            <form method="post" action="{{ route('clients.detach', [$client, $card['link']]) }}" data-confirm="Retirer ce produit de l'espace de {{ $client->name }} ? Le compte produit n'est pas supprimé.">@csrf<button class="btn btn-danger btn-sm">Détacher</button></form>
        </div>
    </section>
@empty
    <p class="card p-6 text-muted">Aucun produit rattaché. Utilisez « Rattacher par e-mail » ou cherchez un compte ci-dessous.</p>
@endforelse
</div>

<section class="card mt-8 p-6">
    <h2 class="font-extrabold text-navy">Rattacher un compte</h2>
    <p class="mt-1 text-sm text-muted">Pour un compte créé avec un autre e-mail.</p>
    <form method="get" action="{{ route('clients.show', $client) }}" class="mt-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="label" for="produit">Produit</label>
            <select class="input" id="produit" name="produit">
                @foreach ($products as $k => $prod)<option value="{{ $k }}" @selected(request('produit') === $k)>{{ $prod['name'] }}</option>@endforeach
            </select>
        </div>
        <div class="min-w-56 flex-1">
            <label class="label" for="cherche">Recherche</label>
            <input class="input" id="cherche" name="cherche" value="{{ request('cherche') }}" placeholder="Nom, adresse, e-mail">
        </div>
        <button class="btn btn-line">Chercher</button>
    </form>
    @if ($search)
        <div class="mt-4 grid gap-2">
            @if (! empty($search['error']))<p class="text-sm font-semibold text-red-700">{{ $search['error'] }}</p>@endif
            @forelse ($search['data'] as $r)
                @php($t = $taken[$r['id']] ?? null)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line px-4 py-3">
                    <div class="min-w-0 text-sm"><b class="text-navy">{{ $r['name'] }}</b> <span class="text-muted">· {{ $r['owner']['email'] }} · {{ $r['plan_name'] }}</span></div>
                    @if ($t && ! $t->detached_at && $t->client_id === $client->id)
                        <span class="pill bg-emerald-50 text-emerald-700">Déjà rattaché</span>
                    @elseif ($t && ! $t->detached_at)
                        <span class="pill bg-soft text-muted">Rattaché à {{ $t->client->name }}</span>
                    @else
                        <form method="post" action="{{ route('clients.attach', $client) }}">@csrf
                            <input type="hidden" name="product" value="{{ $search['product'] }}"><input type="hidden" name="account_id" value="{{ $r['id'] }}"><input type="hidden" name="label" value="{{ $r['name'] }}">
                            <button class="btn btn-sm">Rattacher</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-muted">Aucun compte trouvé.</p>
            @endforelse
        </div>
    @endif
    @if ($detached->isNotEmpty())
        <p class="mt-5 text-sm text-muted">Détachés (non rattachés automatiquement) :
            @foreach ($detached as $d)
                <span class="whitespace-nowrap">{{ $products[$d->product]['name'] ?? $d->product }} · {{ $d->label }}</span>@if (! $loop->last), @endif
            @endforeach
        </p>
    @endif
</section>

<div class="mt-8 grid gap-6 lg:grid-cols-2">
    <form method="post" action="{{ route('clients.update', $client) }}" class="card grid content-start gap-4 p-6">
        @csrf @method('put')
        <h2 class="font-extrabold text-navy">Coordonnées</h2>
        <div>
            <label class="label" for="name">Nom</label>
            <input class="input" id="name" name="name" value="{{ old('name', $client->name) }}" required maxlength="120">
            @error('name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="email">E-mail de connexion</label>
            <input class="input" id="email" name="email" type="email" value="{{ old('email', $client->email) }}" required>
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="whatsapp">WhatsApp</label>
            <input class="input" id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $client->whatsapp) }}" maxlength="20" inputmode="tel">
        </div>
        <button class="btn justify-self-start">Enregistrer</button>
    </form>
    <form method="post" action="{{ route('clients.destroy', $client) }}" class="card grid content-start gap-3 border-red-200 p-6">
        @csrf @method('delete')
        <h2 class="font-extrabold text-red-800">Supprimer le client</h2>
        <p class="text-sm text-red-900/80">Supprime seulement son compte 01Consulting (l'espace client). Ses produits (restaurant, carte, 01Resto…) ne sont pas touchés.</p>
        <div>
            <label class="label" for="confirm">Tapez <b>{{ $client->email }}</b> pour confirmer</label>
            <input class="input" id="confirm" name="confirm" autocomplete="off">
            @error('confirm')<p class="error">{{ $message }}</p>@enderror
        </div>
        <button class="btn justify-self-start bg-red-600 hover:bg-red-700">Supprimer</button>
    </form>
</div>
@endsection
