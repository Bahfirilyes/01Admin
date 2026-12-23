@extends('layouts.app', ['title' => 'Vue d\'ensemble'])
@section('content')
<h1 class="text-3xl font-extrabold text-navy">Vue d'ensemble</h1>
<p class="mt-1 text-muted">Tous vos clients, toutes solutions confondues.</p>

@foreach ($bots as $bot)
    <section class="card mt-6 flex flex-wrap items-center justify-between gap-4 p-5 {{ $bot['paused'] ? 'border-amber-300 bg-amber-50' : '' }}">
        <div>
            <h2 class="font-extrabold text-navy">Robot WhatsApp · {{ $bot['client']->name() }}
                @if (! $bot['configured'])<span class="pill bg-slate-100 text-slate-600">Non activé sur le serveur</span>
                @elseif ($bot['paused'])<span class="pill bg-amber-100 text-amber-800">Coupé : vous répondez</span>
                @else<span class="pill bg-emerald-50 text-emerald-700">Répond aux clients</span>@endif
            </h2>
            <p class="text-sm text-muted">{{ $bot['paused'] ? 'Les messages des clients arrivent sur votre téléphone, le robot ne répond pas.' : 'Coupez-le quand vous voulez répondre vous-même.' }}
                @if ($bot['conversations_today']) · {{ $bot['conversations_today'] }} conversation(s) aujourd'hui @endif</p>
        </div>
        <form method="post" action="{{ route('products.whatsapp', $bot['client']->key) }}">
            @csrf
            <input type="hidden" name="paused" value="{{ $bot['paused'] ? 0 : 1 }}">
            <button class="btn {{ $bot['paused'] ? '' : 'btn-line' }}">{{ $bot['paused'] ? 'Rallumer le robot' : 'Je réponds moi-même (couper le robot)' }}</button>
        </form>
    </section>
@endforeach

<div class="mt-8 grid gap-6 md:grid-cols-2">
    @foreach ($products as $row)
        @php($p = $row['client'])
        <section class="card p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-xl font-extrabold text-navy">{{ $p->name() }}</h2>
                    <p class="text-sm text-muted">{{ $p->desc() }}</p>
                </div>
                @if ($row['error'])<span class="pill bg-red-50 text-red-700">Hors ligne</span>@else<span class="pill bg-emerald-50 text-emerald-700">En ligne</span>@endif
            </div>
            @if ($row['error'])
                <p class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800">{{ $row['error'] }}</p>
            @else
                <div class="mt-5 grid grid-cols-4 gap-3 text-center">
                    @foreach (['all' => 'Clients', 'expiring' => 'À renouveler', 'expired' => 'Expirés', 'suspended' => 'Suspendus'] as $k => $l)
                        <a href="{{ route('accounts.index', ['product' => $p->key, 'f' => $k === 'all' ? null : $k]) }}" class="rounded-xl bg-soft px-2 py-3 hover:bg-[#e8eef6]">
                            <span class="block text-2xl font-extrabold {{ in_array($k, ['expiring', 'expired']) && $row['counts'][$k] ? 'text-amber-600' : 'text-navy' }}">{{ $row['counts'][$k] }}</span>
                            <span class="text-xs text-muted">{{ $l }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="mt-5 flex flex-wrap gap-2">
                    <a class="btn btn-sm" href="{{ route('accounts.create', $p->key) }}">Nouveau {{ $row['meta']['product']['account'] }}</a>
                    <a class="btn btn-sm btn-line" href="{{ route('accounts.index', $p->key) }}">Voir les {{ $row['meta']['product']['accounts'] }}</a>
                </div>
            @endif
        </section>
    @endforeach
</div>

@php($todo = $products->flatMap(fn ($r) => collect($r['todo'])->map(fn ($a) => $a + ['product' => $r['client']])))
<section class="card mt-6 overflow-hidden">
    <h2 class="px-6 pt-6 font-extrabold text-navy">Échéances à traiter</h2>
    @if ($todo->isEmpty())
        <p class="px-6 pb-6 pt-2 text-sm text-muted">Aucun abonnement expiré ou proche de l'échéance.</p>
    @else
        <div class="overflow-x-auto">
            <table class="mt-4 w-full text-sm">
                <thead class="bg-soft text-muted"><tr><th class="px-6 py-2 text-start font-semibold">Client</th><th class="px-3 py-2 text-start font-semibold">Solution</th><th class="px-3 py-2 text-start font-semibold">Formule</th><th class="px-3 py-2 text-start font-semibold">Échéance</th><th class="px-6 py-2 text-end font-semibold"></th></tr></thead>
                <tbody>
                @foreach ($todo->sortBy('days_left') as $a)
                    <tr class="border-t border-line">
                        <td class="px-6 py-3"><b class="text-navy">{{ $a['name'] }}</b><span class="block text-xs text-muted">{{ $a['owner']['name'] }} · {{ $a['whatsapp'] ? '+'.$a['whatsapp'] : 'pas de WhatsApp' }}</span></td>
                        <td class="px-3 py-3">{{ $a['product']->name() }}</td>
                        <td class="px-3 py-3">{{ $a['plan_name'] }}</td>
                        <td class="px-3 py-3 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($a['expires_at'])->format('d/m/Y') }} @include('partials.status')</td>
                        <td class="px-6 py-3 text-end"><a class="font-bold text-brand" href="{{ route('accounts.index', ['product' => $a['product']->key, 'q' => $a['slug']]) }}">Gérer →</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
