<!DOCTYPE html>
<html lang="fr">
    <head>
        {{-- Pas de @fluxAppearance ici : les pages de connexion restent toujours en mode clair --}}
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>{{ filled($title ?? null) ? $title.' — Mondialito Sports' : 'Mondialito Sports' }}</title>
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <meta name="theme-color" content="#000A67">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>body { font-family: 'DM Sans', ui-sans-serif, system-ui, sans-serif; }</style>
        <meta name="robots" content="noindex, nofollow">
        <style>
            /* Couleur d'action Mondialito pour les boutons et champs Flux */
            :root { --color-accent: #0C00FF; --color-accent-content: #0C00FF; --color-accent-foreground: #ffffff; }
            .auth-fond { background: radial-gradient(1200px 600px at 50% -10%, #0C00FF 0%, #000A67 55%, #00063f 100%); }
            .auth-carte { animation: auth-entree .35s ease-out both; }
            @keyframes auth-entree { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
            @media (prefers-reduced-motion: reduce) { .auth-carte { animation: none; } }
        </style>
    </head>
    <body class="min-h-screen antialiased auth-fond">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 p-5 sm:p-10">
            <div class="flex w-full max-w-sm flex-col gap-5">
                <a href="{{ route('accueil') }}" class="mx-auto block" aria-label="Mondialito Sports — accueil">
                    <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" width="200" height="91" class="h-auto w-[180px] sm:w-[200px]">
                </a>
                <div class="auth-carte rounded-2xl bg-white p-6 shadow-2xl shadow-black/30 sm:p-8">
                    {{ $slot }}
                </div>
                <a href="{{ route('accueil') }}" class="text-center text-sm text-white/70 hover:text-white">← Retour au site</a>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
