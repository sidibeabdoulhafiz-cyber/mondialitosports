<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>{{ $title ?? 'Mondialito Sports — Promotion du sport en Côte d\'Ivoire' }}</title>
    @include('partials.seo')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        /* Variables conservées pour les pages existantes (à propos, contact, actualités) */
        :root { --jaune: #FEF503; --bleu: #0C00FF; --navy: #000A67; --dark: #2C3134; --white: #FFFFFF; }
        .font-display { font-family: var(--font-display); }
    </style>
</head>
<body class="ms-page bg-white antialiased">
    <livewire:public.navbar />

    <main id="contenu">
        {{ $slot }}
    </main>

    <livewire:public.footer />

    @livewireScripts
</body>
</html>
