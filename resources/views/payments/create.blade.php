@extends('layouts.app', ['title' => 'Noter un paiement'])
@section('content')
@php($v = fn ($k) => old($k, $prefill[$k] ?? null))
<div>
    <a class="text-sm font-bold text-brand hover:underline" href="{{ route('payments.index') }}">← Paiements</a>
    <h1 class="mt-1 text-3xl font-extrabold text-navy">Noter un paiement</h1>
    @if ($order)
        <p class="mt-1 text-muted">Commande n° {{ $order->id }} · {{ $order->shop }} · {{ $order->name }} · {{ $order->plan_label }}. Elle sera marquée « payée ».</p>
    @endif
</div>

<form method="post" action="{{ route('payments.store') }}" class="card mt-6 grid max-w-3xl gap-5 p-6 sm:grid-cols-2">
    @csrf
    @if ($order)<input type="hidden" name="order_id" value="{{ $order->id }}">@endif
    <input type="hidden" name="account_id" value="{{ $v('account_id') }}" data-account-id>

    <div>
        <label class="label" for="product">Produit</label>
        <select class="input" id="product" name="product" required>
            @foreach (\App\Models\Payment::products() as $k => $name)<option value="{{ $k }}" @selected($v('product') === $k)>{{ $name }}</option>@endforeach
        </select>
        @error('product')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="account_name">Commerce</label>
        <input class="input" id="account_name" name="account_name" value="{{ $v('account_name') }}" required maxlength="120" list="known-accounts" autocomplete="off" @readonly($v('account_id'))>
        @if ($accounts)
            <datalist id="known-accounts">@foreach ($accounts as $a)<option value="{{ $a->account_name }}">{{ \App\Models\Payment::products()[$a->product] ?? $a->product }}</option>@endforeach</datalist>
        @endif
        @if ($v('account_id'))<p class="mt-1 text-xs text-muted">Compte n° {{ $v('account_id') }} dans le produit.</p>@endif
        @error('account_name')<p class="error">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label" for="amount">Montant reçu (DA)</label>
        <input class="input" id="amount" name="amount" type="number" min="1" step="1" inputmode="numeric" value="{{ $v('amount') }}" required>
        @error('amount')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="paid_at">Date du paiement</label>
        <input class="input" id="paid_at" name="paid_at" type="date" value="{{ old('paid_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
        @error('paid_at')<p class="error">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label" for="method">Moyen de paiement</label>
        <select class="input" id="method" name="method" required>
            @foreach (\App\Models\Payment::METHODS as $k => $name)<option value="{{ $k }}" @selected(old('method', 'especes') === $k)>{{ $name }}</option>@endforeach
        </select>
        @error('method')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="reference">Référence <span class="font-normal text-muted">(facultatif)</span></label>
        <input class="input" id="reference" name="reference" value="{{ old('reference') }}" maxlength="120" placeholder="N° de reçu, de versement…">
    </div>

    <div>
        <label class="label" for="plan_label">Formule</label>
        <input class="input" id="plan_label" name="plan_label" value="{{ $v('plan_label') }}" maxlength="120" placeholder="Pro · 1 an">
    </div>
    <div>
        <label class="label" for="months">Durée payée</label>
        <select class="input" id="months" name="months">
            <option value="">—</option>
            @foreach ([1 => '1 mois', 3 => '3 mois', 6 => '6 mois', 12 => '1 an', 24 => '2 ans'] as $m => $label)<option value="{{ $m }}" @selected((int) $v('months') === $m)>{{ $label }}</option>@endforeach
        </select>
        @error('months')<p class="error">{{ $message }}</p>@enderror
    </div>

    @if ($v('account_id'))
        <label class="flex items-center gap-2 text-sm font-semibold sm:col-span-2">
            <input type="checkbox" name="extend" value="1" class="check" @checked(old('extend', true))>
            Prolonger aussi son abonnement de la durée payée
        </label>
    @endif

    <div class="sm:col-span-2">
        <label class="label" for="notes">Notes <span class="font-normal text-muted">(facultatif)</span></label>
        <textarea class="input min-h-20" id="notes" name="notes" maxlength="2000">{{ old('notes') }}</textarea>
    </div>

    <div class="sm:col-span-2"><button class="btn">Enregistrer le paiement</button></div>
</form>
@endsection
