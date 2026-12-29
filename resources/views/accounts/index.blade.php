@php
    $acc = $meta['product']['account'];
    $accs = $meta['product']['accounts'];
    $counts = $result['counts'];
@endphp
@extends('layouts.app', ['title' => $p->name()])
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-sm font-bold text-brand">{{ $p->name() }}</p>
        <h1 class="text-3xl font-extrabold text-navy">{{ ucfirst($accs) }}</h1>
        <p class="mt-1 text-muted">{{ $counts['all'] }} comptes · {{ $counts['expiring'] }} à renouveler · {{ $counts['expired'] }} expirés</p>
    </div>
    <a class="btn" href="{{ route('accounts.create', $p->key) }}">Nouveau {{ $acc }}</a>
</div>

@if ($c = session('credentials'))
    @include('partials.credentials', ['c' => $c, 'product' => $p->name()])
@endif

<div class="mt-8 flex flex-wrap items-center justify-between gap-4">
    <nav class="flex flex-wrap gap-2" aria-label="Filtrer">
        @foreach (['all' => 'Tous', 'onboarding' => 'À accompagner', 'expiring' => 'À renouveler', 'expired' => 'Expirés', 'suspended' => 'Suspendus', 'unlimited' => 'Sans échéance'] as $k => $label)
            @continue(! array_key_exists($k, $counts))
            <a href="{{ route('accounts.index', array_filter(['product' => $p->key, 'f' => $k === 'all' ? null : $k, 'q' => request('q')])) }}"
               class="inline-flex min-h-10 items-center gap-2 rounded-full border px-4 text-sm font-semibold {{ $filter === $k ? 'border-navy bg-navy text-white' : 'border-line bg-white text-navy hover:border-[#b8c6d8]' }}"
               @if ($filter === $k) aria-current="page" @endif>
                {{ $label }}
                <span class="rounded-full px-2 text-xs {{ $filter === $k ? 'bg-white/20' : (in_array($k, ['expiring', 'expired', 'onboarding']) && $counts[$k] ? 'bg-amber-100 text-amber-800' : 'bg-soft') }}">{{ $counts[$k] }}</span>
            </a>
        @endforeach
    </nav>
    <form method="get" class="flex gap-2">
        @if ($filter !== 'all')<input type="hidden" name="f" value="{{ $filter }}">@endif
        <label class="sr-only" for="q">Rechercher</label>
        <input class="input" id="q" name="q" value="{{ request('q') }}" placeholder="Nom, adresse, wilaya, e-mail">
        <button class="btn btn-line">Rechercher</button>
    </form>
</div>

<div class="mt-6 grid gap-4">
@forelse ($result['data'] as $a)
    <section class="card p-5 {{ $a['status'] === 'expired' ? 'border-amber-300' : '' }}" id="a-{{ $a['id'] }}">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <h2 class="flex flex-wrap items-center gap-2 text-lg font-extrabold text-navy">{{ $a['name'] }}
                    @include('partials.status')
                    <span class="pill {{ $a['plan'] === 'pro' ? 'bg-navy text-white' : 'bg-soft text-navy' }}">{{ $a['plan_name'] }}</span>
                </h2>
                <p class="mt-1 text-sm text-muted">{{ $a['owner']['name'] }} · {{ $a['owner']['email'] }} · {{ $a['whatsapp'] ? '+'.$a['whatsapp'] : 'pas de WhatsApp' }}{{ $a['location'] ? ' · '.$a['location'] : '' }}</p>
                <p class="mt-1 text-sm text-muted">{{ collect($a['metrics'])->map(fn ($m) => $m['value'].' '.mb_strtolower($m['label']))->implode(' · ') }} · créé le {{ \Illuminate\Support\Carbon::parse($a['created_at'])->format('d/m/Y') }}</p>
                <a class="mt-1 inline-block text-sm font-semibold text-brand" href="{{ $a['public_url'] }}" target="_blank" rel="noopener">{{ $a['public_url'] }}</a>
            </div>

            <div class="text-sm">
                <p class="label">Échéance : <b class="text-navy">{{ $a['expires_at'] ? \Illuminate\Support\Carbon::parse($a['expires_at'])->format('d/m/Y') : 'sans limite' }}</b></p>
                @php($last = $paid[$a['id']] ?? null)
                <p class="mb-2 text-xs text-muted">
                    @if ($last)
                        Dernier paiement : <a class="font-semibold text-navy hover:underline" href="{{ route('payments.index', ['produit' => $p->key, 'compte' => $a['id'], 'annee' => $last->paid_at->year]) }}">{{ \App\Models\Payment::money($last->amount) }} le {{ $last->paid_at->format('d/m/Y') }}</a> ·
                    @else
                        Aucun paiement noté ·
                    @endif
                    <a class="font-bold text-brand hover:underline" href="{{ route('payments.create', ['product' => $p->key, 'account_id' => $a['id'], 'account_name' => $a['name'], 'plan_label' => $a['plan_name']]) }}">Noter un paiement</a>
                </p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach (['1' => '+1 mois', '3' => '+3 mois', '12' => '+1 an'] as $m => $label)
                        <form method="post" action="{{ route('accounts.extend', [$p->key, $a['id']]) }}">@csrf<input type="hidden" name="months" value="{{ $m }}"><button class="btn btn-sm btn-line">{{ $label }}</button></form>
                    @endforeach
                </div>
                @if ($offer = $meta['annual_offer'] ?? null)
                    <form method="post" action="{{ route('accounts.offer', [$p->key, $a['id']]) }}" class="mt-2"
                          onsubmit="return confirm('Appliquer l\'offre : {{ $offer['plan_name'] }} 1 an pour {{ number_format($offer['price'], 0, ',', ' ') }} DA à « {{ addslashes($a['name']) }} » ?')">
                        @csrf
                        <button class="btn btn-sm">Offre spéciale : {{ $offer['plan_name'] }} 1 an · {{ number_format($offer['price'], 0, ',', ' ') }} DA</button>
                        <span class="block text-xs text-muted">au lieu de {{ number_format($offer['regular'], 0, ',', ' ') }} DA · jusqu'au {{ \Illuminate\Support\Carbon::parse($offer['until'])->format('d/m/Y') }}</span>
                    </form>
                @endif
                @if (($fo = $meta['flash_offer'] ?? null) && $fo['active'])
                    <form method="post" action="{{ route('accounts.offer', [$p->key, $a['id']]) }}" class="mt-2"
                          onsubmit="return confirm('Appliquer l\'offre limitée : {{ $fo['plan_name'] }} 1 an pour {{ number_format($fo['price'], 0, ',', ' ') }} DA à « {{ addslashes($a['name']) }} » ? Une place sera prise ({{ $fo['left'] }} restante(s)).')">
                        @csrf <input type="hidden" name="type" value="flash">
                        <button class="btn btn-sm">Offre limitée : {{ $fo['plan_name'] }} 1 an · {{ number_format($fo['price'], 0, ',', ' ') }} DA</button>
                        <span class="block text-xs text-muted">{{ $fo['left'] }} place(s) restante(s) sur {{ $fo['seats'] }}</span>
                    </form>
                @endif
                @if ($a['whatsapp'] && ($a['onboarding'] ?? false) && ! in_array($a['status'], ['expiring', 'expired']))
                    {{-- nouveau commerce sans clients : proposer de l'aide pour mettre la carte en place --}}
                    @php($help = "السلام عليكم، معك فريق {$p->name()}. رأيت أن بطاقة «{$a['name']}» جاهزة لكن لا يوجد فيها زبائن بعد. هل تريد أن أساعدك الآن في 5 دقائق؟ نطبع الملصق معاً ونسجل أول زبون.")
                    <a class="mt-2 inline-flex items-center gap-1 font-bold text-[#1faa53] hover:underline" href="https://wa.me/{{ $a['whatsapp'] }}?text={{ rawurlencode($help) }}" target="_blank" rel="noopener">Aider à démarrer sur WhatsApp ↗</a>
                    <span class="block text-xs text-muted">{{ ($a['source'] ?? '') === 'whatsapp' ? 'Carte créée par le robot' : 'Inscrit sur le site' }} · {{ $a['metrics'][0]['value'] ?? 0 }} client(s)</span>
                @endif
                @if ($a['whatsapp'] && in_array($a['status'], ['expiring', 'expired']))
                    @php($fo = $meta['flash_offer'] ?? null)
                    @php($msg = "Bonjour {$a['owner']['name']}, l'abonnement {$p->name()} de {$a['name']} ".($a['status'] === 'expired' ? 'a expiré le ' : 'se termine le ').\Illuminate\Support\Carbon::parse($a['expires_at'])->format('d/m/Y').'. '
                        .(($fo['active'] ?? false) ? "Offre limitée : 1 an de {$fo['plan_name']} pour ".number_format($fo['price'], 0, ',', ' ')." DA au lieu de ".number_format($fo['regular'], 0, ',', ' ')." DA, il reste {$fo['left']} place(s). " : '')
                        .'Souhaitez-vous le renouveler ? — 01Consulting')
                    <a class="mt-2 inline-flex items-center gap-1 font-bold text-[#1faa53] hover:underline" href="https://wa.me/{{ $a['whatsapp'] }}?text={{ rawurlencode($msg) }}" target="_blank" rel="noopener">Relancer sur WhatsApp ↗</a>
                @endif
            </div>
        </div>

        <details class="mt-4 border-t border-line pt-3" @if ($errors->any() && old('_aid') == $a['id']) open @endif>
            <summary class="cursor-pointer text-sm font-bold text-navy">Gérer</summary>
            <div class="mt-4 grid gap-6 lg:grid-cols-[1fr_auto]">
                <form method="post" action="{{ route('accounts.update', [$p->key, $a['id']]) }}" class="flex flex-wrap items-end gap-3">
                    @csrf @method('put')
                    <div>
                        <label class="label" for="plan-{{ $a['id'] }}">Formule</label>
                        <select class="input" id="plan-{{ $a['id'] }}" name="plan">
                            @foreach ($meta['plans'] as $k => $v)<option value="{{ $k }}" @selected($a['plan'] === $k)>{{ $v['name'] }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="exp-{{ $a['id'] }}">Échéance</label>
                        <input class="input" id="exp-{{ $a['id'] }}" type="date" name="expires_at" value="{{ $a['expires_at'] }}">
                    </div>
                    <label class="flex min-h-11 items-center gap-2 text-sm font-semibold"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="check" @checked($a['is_active'])> Actif</label>
                    <button class="btn">Enregistrer</button>
                </form>
                <div class="flex flex-wrap items-end gap-2">
                    <form method="post" action="{{ route('accounts.impersonate', [$p->key, $a['id']]) }}" target="_blank">@csrf<button class="btn btn-line">Ouvrir son espace ↗</button></form>
                    <form method="post" action="{{ route('accounts.password', [$p->key, $a['id']]) }}" data-confirm="Créer un nouveau mot de passe pour {{ $a['name'] }} ? L'ancien ne fonctionnera plus.">@csrf<button class="btn btn-line">Nouveau mot de passe</button></form>
                </div>
            </div>

            <form method="post" action="{{ route('accounts.destroy', [$p->key, $a['id']]) }}" class="mt-6 rounded-xl border border-red-200 bg-red-50/50 p-4">
                @csrf @method('delete')
                <input type="hidden" name="_aid" value="{{ $a['id'] }}">
                <p class="text-sm font-bold text-red-800">Supprimer définitivement</p>
                <p class="mt-1 text-sm text-red-900/80">{{ $meta['delete_warning'] ?? 'Le compte et toutes ses données seront effacés dans '.$p->name().'.' }} Cette action est irréversible.</p>
                <div class="mt-3 flex flex-wrap items-end gap-2">
                    <div>
                        <label class="label" for="confirm-{{ $a['id'] }}">Tapez <b>{{ $a['slug'] }}</b> pour confirmer</label>
                        <input class="input" id="confirm-{{ $a['id'] }}" name="confirm" autocomplete="off">
                    </div>
                    <button class="btn bg-red-600 hover:bg-red-700">Supprimer</button>
                </div>
                @if (old('_aid') == $a['id']) @error('confirm')<p class="error">{{ $message }}</p>@enderror @endif
            </form>
        </details>
    </section>
@empty
    <p class="card p-6 text-muted">Aucun {{ $acc }}{{ $filter !== 'all' ? ' dans cette catégorie' : '' }}.</p>
@endforelse
</div>

@if ($result['last_page'] > 1)
    <nav class="mt-6 flex items-center justify-between text-sm" aria-label="Pages">
        @if ($result['page'] > 1)<a class="btn btn-line btn-sm" href="{{ request()->fullUrlWithQuery(['page' => $result['page'] - 1]) }}">← Précédent</a>@else<span></span>@endif
        <span class="text-muted">Page {{ $result['page'] }} / {{ $result['last_page'] }}</span>
        @if ($result['page'] < $result['last_page'])<a class="btn btn-line btn-sm" href="{{ request()->fullUrlWithQuery(['page' => $result['page'] + 1]) }}">Suivant →</a>@else<span></span>@endif
    </nav>
@endif
@endsection
