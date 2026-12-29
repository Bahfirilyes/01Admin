@extends('layouts.app', ['title' => 'Commandes'])
@section('content')
@php($st = \App\Models\Order::STATUSES)
<div>
    <p class="text-sm font-bold text-brand">Site 01Consulting</p>
    <h1 class="text-3xl font-extrabold text-navy">Commandes</h1>
    <p class="mt-1 max-w-2xl text-muted">Les commandes passées sur la page 01Fidélité du site. Appelez le client, puis changez le statut.</p>
</div>

<div class="mt-6 flex flex-wrap gap-2">
    <a href="{{ route('orders.index') }}" class="chip {{ $status ? '' : 'on' }}">Toutes <b>{{ $counts->sum() }}</b></a>
    @foreach ($st as $k => [$label])
        <a href="{{ route('orders.index', ['statut' => $k]) }}" class="chip {{ $status === $k ? 'on' : '' }} {{ $k === 'nouvelle' && ($counts[$k] ?? 0) ? 'warn' : '' }}">{{ $label }} <b>{{ $counts[$k] ?? 0 }}</b></a>
    @endforeach
</div>

<div class="mt-6 grid gap-4">
@forelse ($orders as $o)
    @php($wa = $o->waNumber())
    <article class="card p-5 {{ $o->status === 'nouvelle' ? 'border-amber-300' : '' }}">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold text-muted">N° {{ $o->id }} · {{ $o->created_at->format('d/m/Y à H:i') }} · {{ $o->product === 'fidelite' ? '01Fidélité' : $o->product }}</p>
                <h2 class="text-xl font-extrabold text-navy">{{ $o->shop }}</h2>
                <p class="text-sm text-ink">{{ $o->name }} · {{ $o->city }}{{ $o->activity ? ' · '.$o->activity : '' }}</p>
            </div>
            <div class="text-end">
                @if ($o->whatsapp_order_id)<span class="pill bg-emerald-50 text-emerald-700">Robot WhatsApp</span>@endif
                <span class="pill {{ $st[$o->status][1] ?? '' }}">{{ $st[$o->status][0] ?? $o->status }}</span>
                <p class="mt-1 font-extrabold text-navy">{{ $o->plan_label }}</p>
                <p class="text-lg font-extrabold text-brand">{{ number_format($o->price, 0, ',', ' ') }} DA @if ($o->period !== 'unique')<span class="text-sm font-semibold text-muted">/ {{ $o->period }}</span>@endif</p>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <a class="btn btn-sm btn-line" href="tel:{{ preg_replace('/[^\d+]/', '', $o->phone) }}">📞 {{ $o->phone }}</a>
            @if ($wa)
                <a class="btn btn-sm btn-line" target="_blank" rel="noopener"
                   href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Bonjour '.$o->name.', merci pour votre commande 01Fidélité ('.$o->plan_label.' à '.number_format($o->price, 0, ',', ' ').' DA). Je vous appelle pour l\'activer.') }}">💬 WhatsApp</a>
            @endif
            <a class="btn btn-sm btn-line" href="{{ route('accounts.create', $o->product) }}">Créer son compte</a>
            @if ($paid = $o->payments->sum('amount'))
                <a class="btn btn-sm btn-line" href="{{ route('payments.index', ['q' => $o->shop]) }}">✓ Payé : {{ \App\Models\Payment::money($paid) }}</a>
            @else
                <a class="btn btn-sm" href="{{ route('payments.create', ['commande' => $o->id]) }}">Noter le paiement</a>
            @endif
        </div>

        @if ($o->message)
            <p class="mt-3 rounded-lg bg-soft px-3 py-2 text-sm"><b class="text-navy">Message :</b> {{ $o->message }}</p>
        @endif

        <form method="post" action="{{ route('orders.update', $o) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-line pt-4">
            @csrf @method('put')
            <label class="text-xs font-bold text-navy">Statut
                <select name="status" class="input mt-1 min-h-9 w-44 text-sm">
                    @foreach ($st as $k => [$label]) <option value="{{ $k }}" @selected($o->status === $k)>{{ $label }}</option> @endforeach
                </select>
            </label>
            <label class="min-w-64 flex-1 text-xs font-bold text-navy">Notes internes
                <input name="notes" class="input mt-1 min-h-9 text-sm" value="{{ $o->notes }}" placeholder="Appelé le…, paiement…" maxlength="5000">
            </label>
            <button class="btn btn-sm">Enregistrer</button>
        </form>
        <form method="post" action="{{ route('orders.destroy', $o) }}" class="mt-2 text-end" data-confirm="Supprimer la commande de {{ $o->shop }} ?">
            @csrf @method('delete')
            <button class="text-xs font-semibold text-red-600 hover:underline">Supprimer</button>
        </form>
    </article>
@empty
    <p class="card p-6 text-muted">{{ $status ? 'Aucune commande avec ce statut.' : 'Aucune commande pour l\'instant. Elles arriveront ici dès qu\'un commerçant commandera sur le site.' }}</p>
@endforelse
</div>
<div class="mt-6">{{ $orders->links() }}</div>
@endsection
