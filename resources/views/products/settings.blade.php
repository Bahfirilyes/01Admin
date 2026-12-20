@php
    $v = $settings['values'];
    $acc = $meta['product']['account'];
@endphp
@extends('layouts.app', ['title' => $p->name().' · réglages'])
@section('content')
<p class="text-sm font-bold text-brand">{{ $p->name() }}</p>
<h1 class="text-3xl font-extrabold text-navy">Formules et réglages</h1>
<p class="mt-1 text-muted">Prennent effet dès l'enregistrement. Baisser une limite ne supprime rien chez les clients : seul l'ajout est bloqué.</p>

<form method="post" action="{{ route('products.settings.update', $p->key) }}" class="mt-8 grid gap-6">
    @csrf @method('put')
    <section class="card grid gap-5 p-6">
        <h2 class="font-extrabold text-navy">Formules</h2>
        <div class="grid gap-5 {{ count($meta['plans']) > 2 ? 'lg:grid-cols-3' : 'md:grid-cols-2' }}">
            @foreach ($meta['plans'] as $key => $plan)
                @php($pv = $v['plans'][$key] ?? [])
                <fieldset class="grid content-start gap-4 rounded-xl border border-line p-4">
                    <legend class="px-1 text-xs font-bold uppercase tracking-wide text-muted">{{ $key }}</legend>
                    @foreach ($meta['plan_fields'] as $f)
                        @php($name = "plans[$key][{$f['key']}]")
                        @php($old = "plans.$key.{$f['key']}")
                        @php($val = $pv[$f['key']] ?? null)
                        @switch($f['type'])
                            @case('bool')
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $name }}" value="1" class="check" @checked(old($old, $val))> {{ $f['label'] }}</label>
                                @break
                            @case('multi')
                                @php($selected = old($old, $val === null && ! empty($f['null_means_all']) ? array_keys($f['options']) : ($val ?? [])))
                                <div>
                                    <p class="label">{{ $f['label'] }}</p>
                                    <div class="flex flex-wrap gap-x-3 gap-y-2 text-sm">
                                        @foreach ($f['options'] as $ok => $ol)
                                            <label class="flex items-center gap-2"><input type="checkbox" name="{{ $name }}[]" value="{{ $ok }}" class="check" @checked(in_array($ok, (array) $selected))> {{ $ol }}</label>
                                        @endforeach
                                    </div>
                                    @error($old)<p class="error">{{ $message }}</p>@enderror
                                </div>
                                @break
                            @default
                                <div>
                                    <label class="label" for="{{ $key }}-{{ $f['key'] }}">{{ $f['label'] }}</label>
                                    <input class="input" id="{{ $key }}-{{ $f['key'] }}" name="{{ $name }}" type="{{ $f['type'] === 'number' ? 'number' : 'text' }}" @if($f['type'] === 'number') min="1" @endif value="{{ old($old, $val) }}" placeholder="{{ $f['placeholder'] ?? '' }}" @required($f['required'] ?? false)>
                                    @error($old)<p class="error">{{ $message }}</p>@enderror
                                </div>
                        @endswitch
                    @endforeach
                </fieldset>
            @endforeach
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card grid content-start gap-4 p-6">
            <h2 class="font-extrabold text-navy">Inscription et essai</h2>
            @if (array_key_exists('registration', $v))
            <input type="hidden" name="registration_shown" value="1">
            <label class="flex items-start gap-2"><input type="checkbox" name="registration" value="1" class="check mt-0.5" @checked(old('registration', $v['registration']))>
                <span><b class="text-navy">Inscription libre</b><span class="block text-sm text-muted">Les clients créent leur compte seuls sur {{ $p->name() }}. Décochez pour créer vous-même les comptes après paiement.</span></span></label>
            @endif
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label" for="trial_days">Durée d'essai</label>
                    <div class="flex items-center gap-2"><input class="input" id="trial_days" name="trial_days" type="number" min="0" max="365" value="{{ old('trial_days', $v['trial_days']) }}" required><span class="text-sm text-muted">jours</span></div>
                    @error('trial_days')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="trial_plan">Formule d'essai</label>
                    <select class="input" id="trial_plan" name="trial_plan">
                        @foreach ($meta['plans'] as $k => $plan)<option value="{{ $k }}" @selected(old('trial_plan', $v['trial_plan']) === $k)>{{ $plan['name'] }}</option>@endforeach
                    </select>
                </div>
            </div>
        </section>
        @if ($meta['setting_fields'])
            <section class="card grid content-start gap-4 p-6">
                <h2 class="font-extrabold text-navy">Réglages {{ $p->name() }}</h2>
                @foreach ($meta['setting_fields'] as $f)
                    <div>
                        <label class="label" for="{{ $f['key'] }}">{{ $f['label'] }}</label>
                        @if ($f['type'] === 'select')
                            <select class="input" id="{{ $f['key'] }}" name="{{ $f['key'] }}">
                                @foreach ($f['options'] as $ok => $ol)<option value="{{ $ok }}" @selected(old($f['key'], $v[$f['key']] ?? null) == $ok)>{{ $ol }}</option>@endforeach
                            </select>
                        @else
                            <input class="input w-32" id="{{ $f['key'] }}" name="{{ $f['key'] }}" type="{{ $f['type'] === 'number' ? 'number' : 'text' }}" min="{{ $f['min'] ?? '' }}" max="{{ $f['max'] ?? '' }}" value="{{ old($f['key'], $v[$f['key']] ?? '') }}">
                        @endif
                        @if (! empty($f['hint']))<p class="hint">{{ $f['hint'] }}</p>@endif
                        @error($f['key'])<p class="error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </section>
        @endif
    </div>
    <div><button class="btn">Enregistrer</button></div>
</form>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <form method="post" action="{{ route('products.test-mail', $p->key) }}" class="card grid gap-3 p-6 lg:col-span-2">
        @csrf
        <h2 class="font-extrabold text-navy">Tester l'envoi d'e-mail depuis {{ $p->name() }}</h2>
        <p class="text-sm text-muted">Les réglages SMTP se font dans « Plateforme et e-mails ». Mode actuel : <b>{{ $settings['mail']['mailer'] === 'smtp' ? 'SMTP' : 'journal (pas d\'envoi)' }}</b>.</p>
        <div class="flex flex-wrap gap-2">
            <label class="sr-only" for="to">Adresse de test</label>
            <input class="input max-w-sm" id="to" name="to" type="email" value="{{ old('to') }}" placeholder="votre@adresse.com" required>
            <button class="btn btn-line">Envoyer un test</button>
        </div>
        @error('to')<p class="error">{{ $message }}</p>@enderror
    </form>
    <form method="post" action="{{ route('products.reminders', $p->key) }}" class="card grid content-start gap-3 p-6">
        @csrf
        <h2 class="font-extrabold text-navy">Rappels d'échéance</h2>
        <p class="text-sm">@include('partials.last-run', ['run' => $settings['last_run']])</p>
        <div><button class="btn btn-line">Envoyer maintenant</button></div>
        <p class="text-xs text-muted">Jamais deux fois le même rappel.</p>
    </form>
</div>
@endsection
