@extends('layouts.app', ['title' => 'Nouveau client'])
@section('content')
<a href="{{ route('clients.index') }}" class="text-sm font-semibold text-brand">← Clients 01Solutions</a>
<h1 class="mt-2 text-3xl font-extrabold text-navy">Nouveau client</h1>
<p class="mt-1 max-w-2xl text-muted">Les comptes MenuQR, 01Fidélité, Dolibarr… dont le propriétaire a le même e-mail seront rattachés automatiquement. Un mot de passe est généré, à transmettre au client.</p>
<form method="post" action="{{ route('clients.store') }}" class="card mt-6 grid max-w-2xl gap-5 p-6 sm:grid-cols-2">
    @csrf
    <div class="sm:col-span-2">
        <label class="label" for="name">Nom du client</label>
        <input class="input" id="name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="Nom du gérant ou de l'entreprise">
        @error('name')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="email">E-mail</label>
        <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required>
        <p class="hint">Le même que dans ses produits, pour les rattacher.</p>
        @error('email')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="whatsapp">WhatsApp</label>
        <input class="input" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" maxlength="20" placeholder="0555 12 34 56" inputmode="tel">
        @error('whatsapp')<p class="error">{{ $message }}</p>@enderror
    </div>
    <button class="btn justify-self-start sm:col-span-2">Créer le client</button>
</form>
@endsection
