<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Mondialito Sports — Football en Côte d\'Ivoire' }}</title>
    @include('partials.seo')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    {{-- Google Fonts : Bebas Neue (titres) + DM Sans (corps) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">

    <style>
        :root {
            --jaune: #FEF503;
            --bleu:  #0C00FF;
            --navy:  #000d7d;
            --dark:  #2C3134;
            --white: #FFFFFF;
        }
        body { font-family: 'DM Sans', ui-sans-serif, system-ui, sans-serif; background: var(--white); color: var(--dark); }
        .font-display { font-family: 'Bebas Neue', cursive; }
    </style>
</head>
<body class="antialiased">

    {{-- Navbar --}}
    <livewire:public.navbar />

    {{-- Contenu principal --}}
    <main>
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <livewire:public.footer />

    @livewireScripts
</body>
</html>
