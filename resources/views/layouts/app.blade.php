<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Administration' }} · 01Consulting Admin</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
@php($current = request()->route('product'))
<div class="lg:flex">
    <aside id="side" class="max-lg:hidden bg-navy text-white lg:fixed lg:inset-y-0 lg:w-64 flex flex-col">
        <div class="hidden lg:flex items-center gap-2 px-6 h-18 border-b border-white/10">
            <img src="{{ asset('img/logo-01-white.png') }}" alt="01" width="58" height="32" class="h-8 w-auto">
            <div class="leading-tight"><b class="block text-lg font-semibold text-[#6cc4f5]">Admin</b><span class="text-xs text-[#8ea3c4]">01Consulting</span></div>
        </div>
        <nav class="flex flex-col gap-1 p-4">
            <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'on' : '' }}">Vue d'ensemble</a>
            <a href="{{ route('clients.index') }}" class="nav-link {{ request()->routeIs('clients.*') ? 'on' : '' }}">Clients 01Consulting</a>
            @php($newOrders = \App\Models\Order::newCount())
            <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders.*') ? 'on' : '' }}">Commandes @if ($newOrders)<span class="ms-auto rounded-full bg-amber-400 px-2 text-xs font-extrabold text-navy">{{ $newOrders }}</span>@endif</a>
            <a href="{{ route('payments.index') }}" class="nav-link {{ request()->routeIs('payments.*') ? 'on' : '' }}">Paiements</a>
            <a href="{{ route('prospects.index') }}" class="nav-link {{ request()->routeIs('prospects.*') ? 'on' : '' }}">Prospection</a>
            <a href="{{ route('campaigns.index') }}" class="nav-link {{ request()->routeIs('campaigns.*') ? 'on' : '' }}">Envois groupés</a>
            @foreach (config('products') as $key => $prod)
                <div class="mt-4 mb-1 px-3 text-xs font-bold text-[#8ea3c4]">{{ $prod['name'] }}</div>
                <a href="{{ route('accounts.index', $key) }}" class="nav-link {{ $current === $key && request()->routeIs('accounts.*') ? 'on' : '' }}">Clients</a>
                <a href="{{ route('products.settings', $key) }}" class="nav-link {{ $current === $key && request()->routeIs('products.*') ? 'on' : '' }}">Formules et réglages</a>
            @endforeach
            <div class="mt-4 mb-1 px-3 text-xs font-bold text-[#8ea3c4]">Tous les produits</div>
            <a href="{{ route('platform.edit') }}" class="nav-link {{ request()->routeIs('platform.*') ? 'on' : '' }}">Plateforme et e-mails</a>
        </nav>
        <div class="mt-auto p-4 border-t border-white/10">
            <div class="px-3 text-sm"><b class="block truncate">{{ auth()->user()->name }}</b><span class="block truncate text-xs text-[#8ea3c4]">{{ auth()->user()->email }}</span></div>
            <form method="post" action="{{ route('logout') }}" class="mt-2">@csrf<button class="nav-link w-full">Déconnexion</button></form>
        </div>
    </aside>

    <div class="flex-1 lg:ms-64 min-w-0">
        <header class="lg:hidden sticky top-0 z-30 flex items-center justify-between h-16 px-4 bg-navy text-white">
            <span class="flex items-center gap-2"><img src="{{ asset('img/logo-01-white.png') }}" alt="01" width="51" height="28" class="h-7 w-auto"><b class="font-semibold text-[#6cc4f5]">Admin</b></span>
            <button type="button" data-toggle-nav class="btn btn-sm bg-white/10 hover:bg-white/20" aria-controls="side">Menu</button>
        </header>
        <main class="mx-auto {{ ($wide ?? false) ? 'max-w-none' : 'max-w-6xl' }} px-4 sm:px-8 py-8">
            @if (session('status'))
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ session('error') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
