@php($acc = $meta['product']['account'])
@extends('layouts.app', ['title' => 'Nouveau '.$acc])
@section('content')
<a href="{{ route('accounts.index', $p->key) }}" class="text-sm font-semibold text-brand">← {{ $p->name() }}</a>
<h1 class="mt-2 text-3xl font-extrabold text-navy">Nouveau {{ $acc }} {{ $p->name() }}</h1>
<p class="mt-1 text-muted">Un mot de passe est généré automatiquement ; vous pourrez l'envoyer au client sur WhatsApp à l'étape suivante.</p>

<form method="post" action="{{ route('accounts.store', $p->key) }}" class="card mt-8 grid max-w-3xl gap-5 p-6">
    @csrf
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label class="label" for="account_name">Nom du {{ $acc }}</label>
            <input class="input" id="account_name" name="account_name" value="{{ old('account_name') }}" required maxlength="120" autofocus>
            @error('account_name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="name">Nom du gérant</label>
            <input class="input" id="name" name="name" value="{{ old('name') }}" required maxlength="120">
            @error('name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="email">E-mail de connexion</label>
            <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="190">
            <p class="hint">Sert d'identifiant et reçoit les rappels d'échéance.</p>
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="whatsapp">WhatsApp</label>
            <input class="input" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" maxlength="20" placeholder="0555 12 34 56" inputmode="tel">
            @error('whatsapp')<p class="error">{{ $message }}</p>@enderror
        </div>
        @foreach ($meta['create_fields'] as $f)
            <div>
                <label class="label" for="{{ $f['key'] }}">{{ $f['label'] }}</label>
                @if ($f['type'] === 'select')
                    <select class="input" id="{{ $f['key'] }}" name="{{ $f['key'] }}" @required($f['required'] ?? false)>
                        <option value="">—</option>
                        @foreach ($f['options'] as $k => $v)<option value="{{ $k }}" @selected(old($f['key']) == $k)>{{ $v }}</option>@endforeach
                    </select>
                @else
                    <input class="input" id="{{ $f['key'] }}" name="{{ $f['key'] }}" value="{{ old($f['key']) }}" @required($f['required'] ?? false)>
                @endif
                @error($f['key'])<p class="error">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </div>
    <div class="grid gap-5 border-t border-line pt-5 sm:grid-cols-2">
        <fieldset>
            <legend class="label">Formule</legend>
            @foreach ($meta['plans'] as $k => $plan)
                <label class="mt-2 flex items-start gap-2 text-sm"><input type="radio" name="plan" value="{{ $k }}" class="check mt-0.5" @checked(old('plan', 'pro') === $k)>
                    <span><b class="text-navy">{{ $plan['name'] }}</b> <span class="text-muted">— {{ $plan['tagline'] }}</span></span></label>
            @endforeach
            @error('plan')<p class="error">{{ $message }}</p>@enderror
        </fieldset>
        <div>
            <label class="label" for="duration">Durée</label>
            <select class="input" id="duration" name="duration">
                @foreach (['trial' => 'Essai gratuit ('.$meta['trial_days'].' jours)', '1' => '1 mois', '3' => '3 mois', '6' => '6 mois', '12' => '1 an', 'unlimited' => 'Sans échéance'] as $k => $label)
                    <option value="{{ $k }}" @selected(old('duration', '12') == $k)>{{ $label }}</option>
                @endforeach
            </select>
            @error('duration')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div><button class="btn">Créer le compte</button></div>
</form>
@endsection
