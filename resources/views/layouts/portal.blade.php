<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Mon espace' }} · 01Consulting</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
<header class="bg-navy text-white">
    <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-8">
        <a href="{{ route('portal.home') }}" class="flex items-center gap-2">
            <img src="{{ asset('img/logo-01-white.png') }}" alt="01" width="51" height="28" class="h-7 w-auto">
            <span class="leading-tight"><b class="block font-semibold text-[#6cc4f5]">Mon espace</b><span class="text-xs text-[#8ea3c4]">01Consulting</span></span>
        </a>
        <nav class="flex flex-wrap items-center gap-1 text-sm font-semibold">
            <a href="{{ route('portal.home') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('portal.home') ? 'bg-white/12' : 'text-[#b9c8de] hover:text-white' }}">Mes produits</a>
            <a href="{{ route('portal.password') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('portal.password') ? 'bg-white/12' : 'text-[#b9c8de] hover:text-white' }}">Mot de passe</a>
            <form method="post" action="{{ route('portal.logout') }}">@csrf<button class="rounded-lg px-3 py-2 text-[#b9c8de] hover:text-white">Déconnexion</button></form>
        </nav>
    </div>
</header>
<main class="mx-auto max-w-5xl px-4 py-8 sm:px-8">
    @if (session('status'))
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ session('error') }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
