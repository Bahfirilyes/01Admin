@extends('layouts.app', ['title' => 'Plateforme et e-mails'])
@section('content')
<h1 class="text-3xl font-extrabold text-navy">Plateforme et e-mails</h1>
<p class="mt-1 text-muted">Réglages communs à toutes les solutions : saisis une fois, enregistrés dans chaque produit.</p>

<div class="mt-6 flex flex-wrap gap-2">
    @foreach ($status as $s)
        <span class="pill px-3 py-1 {{ $s['ok'] ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}" title="{{ $s['error'] ?? '' }}">{{ $s['name'] }} : {{ $s['ok'] ? 'connecté' : 'hors ligne' }}</span>
    @endforeach
</div>

@if (! $settings)
    <p class="card mt-6 p-6 text-muted">Aucun produit ne répond : impossible de lire les réglages.</p>
@else
@php($v = $settings['values'])
@php($mail = $settings['mail'])
<form method="post" action="{{ route('platform.update') }}" class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
    @csrf @method('put')
    <div class="grid content-start gap-6">
        <section class="card grid gap-5 p-6">
            <div>
                <h2 class="font-extrabold text-navy">Votre société</h2>
                <p class="mt-1 text-sm text-muted">Affichée aux clients (bandeaux, e-mails) et sur les menus et cartes qui gardent la mention.</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="vendor_name">Nom</label>
                    <input class="input" id="vendor_name" name="vendor_name" value="{{ old('vendor_name', $v['vendor_name']) }}" required maxlength="60">
                    @error('vendor_name')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="vendor_whatsapp">WhatsApp commercial</label>
                    <input class="input" id="vendor_whatsapp" name="vendor_whatsapp" value="{{ old('vendor_whatsapp', $v['vendor_whatsapp'] ? '+'.$v['vendor_whatsapp'] : '') }}" maxlength="20" placeholder="0555 12 34 56" inputmode="tel">
                    <p class="hint">Bouton « Renouveler sur WhatsApp » chez vos clients.</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="vendor_url">Site web</label>
                    <input class="input" id="vendor_url" name="vendor_url" type="url" value="{{ old('vendor_url', $v['vendor_url']) }}" maxlength="190" placeholder="https://01solutions.dz">
                    @error('vendor_url')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="card grid gap-5 p-6" id="mail">
            <div>
                <h2 class="font-extrabold text-navy">Envoi des e-mails</h2>
                <p class="mt-1 text-sm text-muted">Utilisé pour les rappels d'échéance de tous les produits. Paramètres fournis par votre hébergeur ou votre messagerie (Gmail, Zoho, OVH…).</p>
            </div>
            @php($mailer = old('mail_mailer', $mail['mailer']))
            <fieldset class="grid gap-2 text-sm">
                <legend class="label">Mode</legend>
                <label class="flex items-start gap-2"><input type="radio" name="mail_mailer" value="log" class="check mt-0.5" @checked($mailer === 'log')>
                    <span><b class="text-navy">Journal (pas d'envoi)</b> <span class="block text-muted">Les e-mails sont écrits dans le journal de chaque produit. Pour les tests.</span></span></label>
                <label class="flex items-start gap-2"><input type="radio" name="mail_mailer" value="smtp" class="check mt-0.5" @checked($mailer === 'smtp')>
                    <span><b class="text-navy">SMTP</b> <span class="block text-muted">Envoi réel à vos clients.</span></span></label>
            </fieldset>
            <div class="grid gap-5 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="label" for="mail_host">Serveur SMTP</label>
                    <input class="input" id="mail_host" name="mail_host" value="{{ old('mail_host', $mail['host'] === '127.0.0.1' ? '' : $mail['host']) }}" placeholder="smtp.gmail.com">
                    @error('mail_host')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="mail_port">Port</label>
                    <input class="input" id="mail_port" name="mail_port" type="number" value="{{ old('mail_port', $mail['port'] == 2525 ? 587 : $mail['port']) }}">
                    @error('mail_port')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="mail_scheme">Sécurité</label>
                    <select class="input" id="mail_scheme" name="mail_scheme">
                        <option value="" @selected(! old('mail_scheme', $mail['scheme']))>STARTTLS (port 587)</option>
                        <option value="smtps" @selected(old('mail_scheme', $mail['scheme']) === 'smtps')>SSL/TLS (port 465)</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="mail_username">Identifiant</label>
                    <input class="input" id="mail_username" name="mail_username" value="{{ old('mail_username', $mail['username']) }}" autocomplete="off">
                </div>
                <div>
                    <label class="label" for="mail_password">Mot de passe</label>
                    <input class="input" id="mail_password" name="mail_password" type="password" autocomplete="new-password" placeholder="{{ $mail['has_password'] ? '•••••••• (inchangé)' : '' }}">
                    @if ($mail['has_password'])<label class="mt-1 flex items-center gap-2 text-xs"><input type="checkbox" name="mail_password_clear" value="1" class="check"> Effacer</label>@endif
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="mail_from_address">Adresse d'expédition</label>
                    <input class="input" id="mail_from_address" name="mail_from_address" type="email" value="{{ old('mail_from_address', $mail['from_address'] === 'hello@example.com' ? '' : $mail['from_address']) }}" placeholder="contact@01solutions.dz">
                    @error('mail_from_address')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="mail_from_name">Nom d'expéditeur</label>
                    <input class="input" id="mail_from_name" name="mail_from_name" value="{{ old('mail_from_name', in_array($mail['from_name'], ['MenuQR', '01Fidelite', 'Laravel']) ? $v['vendor_name'] : $mail['from_name']) }}">
                </div>
            </div>
            <p class="hint">Gmail : activez la validation en deux étapes puis créez un « mot de passe d'application » ; serveur smtp.gmail.com, port 587. Le mot de passe est stocké chiffré dans chaque produit.</p>
        </section>
    </div>

    <div class="grid content-start gap-6">
        <section class="card grid gap-4 p-6">
            <h2 class="font-extrabold text-navy">Échéances et rappels</h2>
            <div>
                <label class="label" for="expiring_days">Signaler « à renouveler »</label>
                <div class="flex items-center gap-2"><input class="input w-24" id="expiring_days" name="expiring_days" type="number" min="1" max="60" value="{{ old('expiring_days', $v['expiring_days']) }}" required><span class="text-sm text-muted">jours avant</span></div>
                <p class="hint">Filtre « À renouveler » et bandeau chez le client.</p>
            </div>
            <fieldset>
                <legend class="label">E-mails de rappel au client</legend>
                <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                    @foreach ([30, 14, 7, 3, 1, 0] as $d)
                        <label class="flex items-center gap-2"><input type="checkbox" name="reminder_days[]" value="{{ $d }}" class="check" @checked(in_array($d, old('reminder_days', $v['reminder_days'])))> {{ $d === 0 ? 'le jour même' : 'J-'.$d }}</label>
                    @endforeach
                </div>
            </fieldset>
            <div class="grid gap-2 rounded-lg bg-soft px-4 py-3 text-sm">
                @foreach ($status as $key => $s)
                    <p><b class="text-navy">{{ $s['name'] }}</b> : @if ($s['ok']) @include('partials.last-run', ['run' => $s['last_run']]) @else hors ligne @endif</p>
                @endforeach
                <p class="text-xs text-muted">Chaque produit envoie ses rappels tous les jours après 9 h. Bouton « Envoyer maintenant » dans les réglages de chaque produit.</p>
            </div>
        </section>
        <button class="btn">Enregistrer dans tous les produits</button>
    </div>
</form>
@endif
@endsection
