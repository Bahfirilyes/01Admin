@extends('layouts.app', ['title' => $campaign->exists ? 'Modifier l\'envoi groupé' : 'Nouvel envoi groupé'])
@section('content')
<a class="text-sm font-bold text-brand hover:underline" href="{{ $campaign->exists ? route('campaigns.show', $campaign) : route('campaigns.index') }}">← Envois groupés</a>
<h1 class="mt-1 text-3xl font-extrabold text-navy">{{ $campaign->exists ? 'Modifier l\'envoi groupé' : 'Nouvel envoi groupé' }}</h1>

<form method="post" action="{{ $campaign->exists ? route('campaigns.update', $campaign) : route('campaigns.store') }}" class="card mt-6 grid max-w-3xl gap-5 p-6">
    @csrf @if ($campaign->exists) @method('put') @endif
    <input type="hidden" name="product" value="{{ old('product', $campaign->product ?: 'fidelite') }}">
    <div>
        <label class="label" for="name">Nom de l'envoi</label>
        <input class="input" id="name" name="name" value="{{ old('name', $campaign->name) }}" required maxlength="120">
        @error('name')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="text">Message</label>
        <textarea class="input min-h-64" id="text" name="text" dir="auto" required maxlength="4000">{{ old('text', $campaign->text) }}</textarea>
        <p class="mt-1 text-xs text-muted">Envoyé tel quel à ceux qui ont écrit au robot dans les dernières 24 h (gratuit). Gardez la ligne « stop » : ceux qui répondent « stop » ne reçoivent plus rien.</p>
        @error('text')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="grid gap-5 sm:grid-cols-[1fr_8rem]">
        <div>
            <label class="label" for="template">Modèle Meta approuvé <span class="font-normal text-muted">(pour tous les autres)</span></label>
            <input class="input" id="template" name="template" value="{{ old('template', $campaign->template) }}" maxlength="120" placeholder="offre_pack_salon" dir="ltr">
            <p class="mt-1 text-xs text-muted">WhatsApp n'autorise, hors des 24 h, que les modèles « Marketing » approuvés dans le WhatsApp Manager (facturés par Meta). Recopiez-y le même texte. Vide : seuls les prospects des dernières 24 h sont visés.</p>
            @error('template')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="template_lang">Langue</label>
            <select class="input" id="template_lang" name="template_lang">
                @foreach (['ar' => 'Arabe', 'fr' => 'Français', 'en' => 'Anglais'] as $k => $l)<option value="{{ $k }}" @selected(old('template_lang', $campaign->template_lang) === $k)>{{ $l }}</option>@endforeach
            </select>
        </div>
    </div>
    <div>
        <label class="label" for="keywords">Mots du métier visé <span class="font-normal text-muted">(un par ligne)</span></label>
        <textarea class="input min-h-40" id="keywords" name="keywords" dir="auto" required maxlength="3000">{{ old('keywords', $campaign->keywords) }}</textarea>
        <p class="mt-1 text-xs text-muted">Cherchés dans l'activité, le nom, les notes de la prospection et les messages envoyés au robot. Un début de mot suffit (« coiff » trouve coiffeur, coiffure…).</p>
        @error('keywords')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div><button class="btn">Enregistrer</button></div>
</form>
@endsection
