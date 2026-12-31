@extends('layouts.app', ['title' => 'Vue d\'ensemble'])
@section('content')
<h1 class="text-3xl font-extrabold text-navy">Vue d'ensemble</h1>
<p class="mt-1 text-muted">Tous vos clients, toutes solutions confondues.</p>

@if ($n = \App\Models\Order::newCount())
    <a href="{{ route('orders.index', ['statut' => 'nouvelle']) }}" class="card mt-6 flex items-center justify-between gap-4 border-amber-300 bg-amber-50 p-5 hover:border-amber-500">
        <span><b class="text-navy">{{ $n }} nouvelle(s) commande(s) depuis le site</b><span class="block text-sm text-muted">Appelez le client pour confirmer et activer sa formule.</span></span>
        <span class="btn btn-sm">Voir</span>
    </a>
@endif

@foreach ($bots as $bot)
    <section class="card mt-6 flex flex-wrap items-center justify-between gap-4 p-5 {{ $bot['paused'] ? 'border-amber-300 bg-amber-50' : '' }}">
        <div>
            <h2 class="font-extrabold text-navy">Robot WhatsApp · {{ $bot['client']->name() }}
                @if (! $bot['configured'])<span class="pill bg-slate-100 text-slate-600">Non activé sur le serveur</span>
                @elseif ($bot['paused'])<span class="pill bg-amber-100 text-amber-800">Coupé : vous répondez</span>
                @else<span class="pill bg-emerald-50 text-emerald-700">Répond aux clients</span>@endif
            </h2>
            <p class="text-sm text-muted">{{ $bot['paused'] ? 'Les messages des clients arrivent sur votre téléphone, le robot ne répond pas.' : 'Coupez-le quand vous voulez répondre vous-même.' }}
                @if ($bot['paused'] && ! empty($bot['unanswered']))<strong class="text-amber-800">{{ $bot['unanswered'] }} conversation(s) sans réponse : en le rallumant, le robot leur répondra.</strong>@endif
                @if ($bot['conversations_today']) · {{ $bot['conversations_today'] }} conversation(s) aujourd'hui @endif</p>
        </div>
        <form method="post" action="{{ route('products.whatsapp', $bot['client']->key) }}">
            @csrf
            <input type="hidden" name="paused" value="{{ $bot['paused'] ? 0 : 1 }}">
            <button class="btn {{ $bot['paused'] ? '' : 'btn-line' }}">{{ $bot['paused'] ? 'Rallumer le robot' : 'Je réponds moi-même (couper le robot)' }}</button>
        </form>
        @if (array_key_exists('flash_offer', $bot))
            <div class="w-full border-t border-line pt-4">
                @if (isset($bot['follow_up']))
                    <p class="text-sm text-muted">Relance du soir à {{ $bot['follow_up']['at'] }} : un message aux prospects qui ont écrit dans les dernières 24 h sans répondre (gratuit, une fois par prospect).
                        @if ($run = $bot['follow_up']['last_run'] ?? null) Dernier passage : {{ \Illuminate\Support\Carbon::parse($run['at'])->format('d/m H:i') }}. @endif</p>
                @endif
                @if ($fo = $bot['flash_offer'])
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl {{ $fo['active'] ? 'bg-emerald-50' : 'bg-slate-50' }} px-4 py-3">
                        <p class="text-sm"><b>Offre limitée {{ $fo['active'] ? 'en cours' : 'terminée' }}</b> : {{ $fo['plan_name'] }} 1 an à {{ number_format($fo['price'], 0, ',', ' ') }} DA ·
                            <b>{{ $fo['sold'] }}/{{ $fo['seats'] }}</b> vendue(s), {{ $fo['left'] }} place(s) restante(s)
                            @if ($fo['until']) · jusqu'au {{ \Illuminate\Support\Carbon::parse($fo['until'])->format('d/m/Y') }} @endif</p>
                        <form method="post" action="{{ route('products.flash-offer', $bot['client']->key) }}" onsubmit="return confirm('Arrêter l\'offre limitée ? Le robot n\'en parlera plus.')">
                            @csrf <input type="hidden" name="stop" value="1"><button class="btn btn-sm btn-line">Arrêter l'offre</button>
                        </form>
                    </div>
                @endif
                <form method="post" action="{{ route('products.flash-offer', $bot['client']->key) }}" class="mt-3 flex flex-wrap items-end gap-3"
                      @if ($bot['flash_offer']) onsubmit="return confirm('Lancer une nouvelle offre ? Le compteur de places repart de zéro.')" @endif>
                    @csrf
                    <span class="text-sm font-bold text-navy">{{ $bot['flash_offer'] ? 'Nouvelle offre limitée' : 'Lancer une offre limitée' }} : Pro 1 an à</span>
                    <label class="text-xs text-muted">Prix (DA)<input class="input mt-1 w-28" type="number" name="price" min="1000" max="100000" step="500" value="{{ old('price', 5000) }}" required></label>
                    <label class="text-xs text-muted">pour les … premiers<input class="input mt-1 w-24" type="number" name="seats" min="1" max="1000" value="{{ old('seats', 10) }}" required></label>
                    <label class="text-xs text-muted">jusqu'au (facultatif)<input class="input mt-1" type="date" name="until" min="{{ now()->toDateString() }}" value="{{ old('until') }}"></label>
                    <button class="btn btn-sm">Lancer</button>
                </form>
            </div>
        @endif
        @if (! empty($bot['payments']))
            <div class="w-full border-t border-line pt-4">
                <h3 class="font-extrabold text-navy">Paiements reçus par le robot <span class="text-sm font-normal text-muted">(30 derniers jours) : vérifiez chaque virement sur votre compte BaridiMob</span></h3>
                <ul class="mt-2 divide-y divide-line text-sm">
                    @foreach ($bot['payments'] as $pay)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-2">
                            <span>
                                <b>{{ $pay['shop'] ?? ($pay['contact'] ?? 'Client inconnu') }}</b>
                                @if ($pay['phone']) · <a class="underline" href="https://wa.me/{{ $pay['phone'] }}" target="_blank" rel="noopener">{{ $pay['phone'] }}</a> @endif
                                · {{ $pay['plan'] }} · {{ number_format($pay['amount'], 0, ',', ' ') }} DA · {{ $pay['at'] }}
                                @if ($pay['status'] === 'activated')<span class="pill bg-emerald-50 text-emerald-700">Activé jusqu'au {{ $pay['expires_at'] }}</span>
                                @elseif ($pay['status'] === 'pending')<span class="pill bg-amber-100 text-amber-800">À activer vous-même : {{ $pay['reason'] }}</span>
                                @else<span class="pill bg-slate-100 text-slate-600">Annulé</span>@endif
                            </span>
                            @if ($pay['status'] !== 'cancelled')
                                <form method="post" action="{{ route('products.whatsapp-payment-cancel', [$bot['client']->key, $pay['id']]) }}"
                                      onsubmit="return confirm('{{ $pay['status'] === 'activated' ? 'Virement non reçu ? Le commerce revient à sa formule et à son échéance précédentes.' : 'Classer ce reçu comme annulé ?' }}')">
                                    @csrf <button class="btn btn-sm btn-line">{{ $pay['status'] === 'activated' ? 'Pas reçu : annuler' : 'Classer' }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if (isset($bot['lessons']))
            <div class="w-full border-t border-line pt-4">
                <h3 class="font-extrabold text-navy">Ce que le robot a appris <span class="text-sm font-normal text-muted">(il relit ses conversations chaque nuit ; vos propres réponses lui servent de modèle)</span></h3>
                @if (! empty($bot['lessons']['last_run']['at']))
                    <p class="text-xs text-muted">Dernière relecture : {{ \Illuminate\Support\Carbon::parse($bot['lessons']['last_run']['at'])->format('d/m/Y H:i') }} · {{ $bot['lessons']['last_run']['read'] ?? 0 }} conversation(s)</p>
                @endif
                @if (empty($bot['lessons']['items']))
                    <p class="mt-2 text-sm text-muted">Rien encore : les premières leçons arrivent après la relecture de la nuit.</p>
                @else
                    <ul class="mt-2 divide-y divide-line text-sm">
                        @foreach ($bot['lessons']['items'] as $lesson)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <span>{{ $lesson['text'] }} <span class="text-xs text-muted">· {{ \Illuminate\Support\Carbon::parse($lesson['at'])->format('d/m') }}</span></span>
                                <form method="post" action="{{ route('products.whatsapp-lesson-forget', [$bot['client']->key, $lesson['id']]) }}"
                                      onsubmit="return confirm('Retirer cette leçon ? Le robot ne la suivra plus.')">
                                    @csrf <button class="btn btn-sm btn-line">Retirer</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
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
