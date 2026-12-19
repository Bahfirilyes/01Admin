@extends('layouts.auth')
@section('title', 'Connexion')
@section('content')
    <h1 class="text-2xl font-extrabold text-navy">Connexion</h1>
    <form method="post" action="{{ route('login') }}" class="mt-6 grid gap-5">
        @csrf
        <div>
            <label class="label" for="email">E-mail</label>
            <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">Mot de passe</label>
            <input class="input" id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="check"> Rester connecté</label>
        <button class="btn w-full">Se connecter</button>
    </form>
@endsection
