<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>{{ $title ?? 'Tournoi Mondialito — Suivi en direct' }}</title>
    @include('partials.seo')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="ms-page flex min-h-screen flex-col antialiased">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Aller au contenu</a>

    <livewire:tournoi.navbar :tournoi="$tournoi ?? null" />

    <main id="contenu" class="flex-1">
        {{ $slot }}
    </main>

    <livewire:tournoi.footer :tournoi="$tournoi ?? null" />

    @livewireScripts
</body>
</html>
