<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Tournoi Mondialito — Suivi en direct' }}</title>
    @include('partials.seo')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --jaune:      #FEF503;
            --bleu:       #0C00FF;
            --navy:       #000A67;
            --dark:       #000a52;
            --dark-card:  #130058;
            --dark-border:#3d4449;
            --dark-muted: rgba(255,255,255,0.45);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--dark);
            color: #e2e8f0;
        }

        .font-display { font-family: 'Bebas Neue', cursive; }

        /* Scrollbar discrète */
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-track { background: var(--dark); }
        ::-webkit-scrollbar-thumb { background: var(--dark-border); border-radius: 2px; }
    </style>
</head>
<body class="antialiased min-h-screen flex flex-col">

    {{-- Navbar module Tournoi --}}
    <livewire:tournoi.navbar />

    {{-- Contenu --}}
    <main class="flex-1">
        {{ $slot }}
    </main>

    {{-- Footer module Tournoi --}}
    <livewire:tournoi.footer />

    @livewireScripts
</body>
</html>