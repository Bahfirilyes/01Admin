@extends('layouts.portal', ['title' => 'Mot de passe'])
@section('content')
<h1 class="text-3xl font-extrabold text-navy">Mot de passe</h1>
<p class="mt-1 text-muted">Le mot de passe de votre espace 01Consulting (celui de vos produits n'est pas modifié).</p>
<form method="post" action="{{ route('portal.password') }}" class="card mt-6 grid max-w-lg gap-5 p-6">
    @csrf @method('put')
    <div>
        <label class="label" for="current_password">Mot de passe actuel</label>
        <input class="input" id="current_password" name="current_password" type="password" required autocomplete="current-password">
        @error('current_password')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="password">Nouveau mot de passe</label>
        <input class="input" id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
        <p class="hint">8 caractères minimum.</p>
        @error('password')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="password_confirmation">Confirmer</label>
        <input class="input" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
    </div>
    <button class="btn justify-self-start">Enregistrer</button>
</form>
@endsection
