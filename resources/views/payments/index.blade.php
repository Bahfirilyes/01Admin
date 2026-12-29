@extends('layouts.app', ['title' => 'Paiements'])
@section('content')
@php($money = fn ($n) => \App\Models\Payment::money((int) $n))
@php($months = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'])
@php($filters = request()->only(['produit', 'mois', 'q', 'compte']))
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-sm font-bold text-brand">Tous les produits</p>
        <h1 class="text-3xl font-extrabold text-navy">Paiements</h1>
        <p class="mt-1 text-muted">Chaque abonnement encaissé. Ce mois-ci : <b class="text-navy">{{ $money($thisMonth) }}</b></p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a class="btn btn-line" href="{{ route('payments.export', ['annee' => $year] + $filters) }}">Exporter (Excel)</a>
        <a class="btn" href="{{ route('payments.create') }}">Noter un paiement</a>
    </div>
</div>

<div class="mt-6 grid gap-4 lg:grid-cols-[2fr_1fr]">
    <section class="card p-5">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-extrabold text-navy">{{ $year }} · {{ $money($total) }}</h2>
            <form method="get" class="flex gap-2">
                @foreach (array_diff_key($filters, ['mois' => 1]) as $k => $val)<input type="hidden" name="{{ $k }}" value="{{ $val }}">@endforeach
                <label class="sr-only" for="annee">Année</label>
                <select class="input min-h-9 w-28 text-sm" id="annee" name="annee" onchange="this.form.submit()">
                    @foreach ($years as $y)<option @selected($y === $year)>{{ $y }}</option>@endforeach
                </select>
            </form>
        </div>
        @php($max = max(1, (int) $byMonth->max()))
        <div class="mt-4 grid grid-cols-12 items-end gap-1.5" style="height: 140px">
            @foreach (range(1, 12) as $m)
                @php($t = (int) ($byMonth[$m] ?? 0))
                <a href="{{ route('payments.index', ['annee' => $year, 'mois' => (int) request('mois') === $m ? null : $m] + array_diff_key($filters, ['mois' => 1])) }}"
                   class="group flex h-full flex-col justify-end" title="{{ $months[$m] }} : {{ $money($t) }}">
                    <span class="block rounded-t {{ (int) request('mois') === $m ? 'bg-navy' : 'bg-brand/70 group-hover:bg-brand' }}" style="height: {{ $t ? max(4, round($t / $max * 100)) : 0 }}%"></span>
                </a>
            @endforeach
        </div>
        <div class="mt-1 grid grid-cols-12 gap-1.5 text-center text-[11px] text-muted">
            @foreach (range(1, 12) as $m)<span>{{ $months[$m] }}</span>@endforeach
        </div>
    </section>
    <section class="card p-5">
        <h2 class="font-extrabold text-navy">Par produit</h2>
        <ul class="mt-3 grid gap-2 text-sm">
            @forelse ($byProduct as $row)
                <li class="flex justify-between gap-3">
                    <a class="font-semibold text-navy hover:underline" href="{{ route('payments.index', ['annee' => $year, 'produit' => $row->product] + array_diff_key($filters, ['produit' => 1])) }}">{{ \App\Models\Payment::products()[$row->product] ?? $row->product }}</a>
                    <span><b class="text-navy">{{ $money($row->total) }}</b> <span class="text-muted">· {{ $row->n }}</span></span>
                </li>
            @empty
                <li class="text-muted">Aucun paiement.</li>
            @endforelse
        </ul>
    </section>
</div>

<form method="get" class="mt-6 flex flex-wrap items-end gap-2">
    <input type="hidden" name="annee" value="{{ $year }}">
    @if (request('mois'))<input type="hidden" name="mois" value="{{ request('mois') }}">@endif
    <select class="input w-56" name="produit" aria-label="Produit">
        <option value="">Tous les produits</option>
        @foreach (\App\Models\Payment::products() as $k => $name)<option value="{{ $k }}" @selected(request('produit') === $k)>{{ $name }}</option>@endforeach
    </select>
    <input class="input w-64" name="q" value="{{ request('q') }}" placeholder="Commerce ou référence" aria-label="Rechercher">
    <button class="btn btn-line">Filtrer</button>
    @if ($filters)<a class="btn btn-line" href="{{ route('payments.index', ['annee' => $year]) }}">Tout afficher</a>@endif
    @if (request('mois'))<span class="chip on">{{ $months[(int) request('mois')] }} {{ $year }}</span>@endif
</form>

<div class="card mt-4 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="border-b border-line text-start text-xs text-muted">
            <tr><th class="p-3 text-start">Date</th><th class="p-3 text-start">Commerce</th><th class="p-3 text-start">Produit · formule</th><th class="p-3 text-end">Montant</th><th class="p-3 text-start">Moyen</th><th class="p-3"></th></tr>
        </thead>
        <tbody>
        @forelse ($payments as $pay)
            <tr class="border-b border-line last:border-0 align-top">
                <td class="p-3 whitespace-nowrap">{{ $pay->paid_at->format('d/m/Y') }}</td>
                <td class="p-3"><b class="text-navy">{{ $pay->account_name }}</b>
                    @if ($pay->order_id)<span class="block text-xs text-muted">Commande n° {{ $pay->order_id }}</span>@endif
                    @if ($pay->notes)<span class="block text-xs text-muted">{{ $pay->notes }}</span>@endif
                </td>
                <td class="p-3">{{ $pay->productName() }}@if ($pay->plan_label)<span class="block text-xs text-muted">{{ $pay->plan_label }}{{ $pay->months ? ' · '.($pay->months % 12 === 0 ? ($pay->months / 12).' an'.($pay->months > 12 ? 's' : '') : $pay->months.' mois') : '' }}</span>@endif</td>
                <td class="p-3 text-end font-extrabold text-navy whitespace-nowrap">{{ $money($pay->amount) }}</td>
                <td class="p-3">{{ $pay->methodName() }}@if ($pay->reference)<span class="block text-xs text-muted">{{ $pay->reference }}</span>@endif</td>
                <td class="p-3 text-end">
                    <form method="post" action="{{ route('payments.destroy', $pay) }}" data-confirm="Supprimer le paiement de {{ $money($pay->amount) }} pour {{ $pay->account_name }} ?">
                        @csrf @method('delete')
                        <button class="text-xs font-semibold text-red-600 hover:underline">Supprimer</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-6 text-muted">Aucun paiement {{ $filters ? 'pour ce filtre' : 'en '.$year }}. Notez-les depuis « Noter un paiement », la liste des clients ou une commande.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $payments->links() }}</div>
@endsection
