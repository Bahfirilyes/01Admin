<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · 01Consulting</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-navy">
<div class="min-h-screen grid place-items-center p-6">
    <div class="w-full max-w-md">
        <div class="mb-6 flex items-center justify-center gap-2"><img src="{{ asset('img/logo-01-white.png') }}" alt="01" width="58" height="32" class="h-9 w-auto"><b class="text-xl font-semibold text-[#6cc4f5]">@yield('brand', 'Admin')</b></div>
        <div class="rounded-2xl bg-white p-8">@yield('content')</div>
        <p class="mt-6 text-center text-sm text-[#8ea3c4]">@yield('footer', 'Administration des solutions 01Consulting')</p>
    </div>
</div>
</body>
</html>
