@extends('layouts.portal', ['title' => 'Mes produits'])
@section('content')
<h1 class="text-3xl font-extrabold text-navy">Bonjour {{ $client->name }}</h1>
<p class="mt-1 text-muted">Vos produits 01Consulting. « Gérer » ouvre chaque produit, déjà connecté.</p>

<div class="mt-8 grid gap-5 md:grid-cols-2">
@forelse ($cards as $card)
    @php
        $a = $card['account'];
        $p = $card['product'];
        $meta = $p ? ($metas[$p->key] ?? null) : null;
    @endphp
    <section class="card flex flex-col p-6 {{ $a && in_array($a['status'], ['expired', 'suspended']) ? 'border-amber-300' : '' }}">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-bold text-brand">{{ $p?->name() ?? $card['link']->product }}</p>
                <h2 class="mt-0.5 truncate text-xl font-extrabold text-navy">{{ $a['name'] ?? $card['link']->label }}</h2>
                @if ($p)<p class="text-sm text-muted">{{ $p->desc() }}</p>@endif
            </div>
            @if ($a)<span class="pill shrink-0 {{ $a['plan'] === 'pro' ? 'bg-navy text-white' : 'bg-soft text-navy' }}">{{ $a['plan_name'] }}</span>@endif
        </div>

        @if ($a)
            <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                @include('partials.status')
                <span class="text-muted">Échéance : <b class="text-navy">{{ $a['expires_at'] ? \Illuminate\Support\Carbon::parse($a['expires_at'])->format('d/m/Y') : 'sans limite' }}</b></span>
            </div>
            @if ($a['metrics'])
                <dl class="mt-4 grid grid-cols-2 gap-3">
                    @foreach (array_slice($a['metrics'], 0, 4) as $m)
                        <div class="rounded-xl bg-soft px-3 py-2"><dt class="text-xs font-semibold text-muted">{{ $m['label'] }}</dt><dd class="text-lg font-extrabold text-navy">{{ $m['value'] }}</dd></div>
                    @endforeach
                </dl>
            @endif
            <a class="mt-4 truncate text-sm font-semibold text-brand hover:underline" href="{{ $a['public_url'] }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', rtrim($a['public_url'], '/')) }} ↗</a>
            @if (in_array($a['status'], ['expiring', 'expired', 'suspended']))
                <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                    {{ $a['status'] === 'suspended' ? 'Ce produit est suspendu.' : ($a['status'] === 'expired' ? 'L\'abonnement est arrivé à échéance.' : 'L\'abonnement arrive bientôt à échéance.') }}
                    Contactez 01Consulting pour le renouveler.
                </p>
            @endif
            <form method="post" action="{{ route('portal.open', $card['link']) }}" class="mt-auto pt-5" @if ($meta['portal_new_tab'] ?? false) target="_blank" @endif>
                @csrf
                <button class="btn w-full" @disabled($a['status'] === 'suspended')>Gérer {{ $p->name() }} {{ ($meta['portal_new_tab'] ?? false) ? '↗' : '→' }}</button>
            </form>
        @else
            <p class="mt-4 rounded-xl bg-soft px-3 py-2 text-sm text-muted">{{ $card['error'] }}</p>
        @endif
    </section>
@empty
    <p class="card p-6 text-muted md:col-span-2">Aucun produit n'est encore rattaché à votre compte. Contactez 01Consulting.</p>
@endforelse
</div>
@endsection
