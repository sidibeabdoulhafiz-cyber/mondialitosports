@php
    // Venu d'une page (tournoi…) : les boutons de retour y ramènent, au lieu du site officiel
    $retourUrl = route('accueil');
    $retourLibelle = 'Retour au site officiel';
    $retourCourt = 'Site';
    $intention = (string) session('url.intended', '');
    if ($intention !== '' && parse_url($intention, PHP_URL_HOST) === request()->getHost() && str_starts_with((string) parse_url($intention, PHP_URL_PATH), '/tournois/')) {
        $retourUrl = $intention;
        $retourLibelle = 'Retour au tournoi';
        $retourCourt = 'Tournoi';
    }
@endphp
<!DOCTYPE html>
<html lang="fr">
    <head>
        {{-- Pas de @fluxAppearance : les pages de connexion restent toujours en mode clair --}}
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ filled($title ?? null) ? $title.' | Mondialito Sports' : 'Mondialito Sports' }}</title>
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="theme-color" content="#000A67">
        <meta name="robots" content="noindex, nofollow">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
        <style>
            :root { --color-accent: #0C00FF; --color-accent-content: #0C00FF; --color-accent-foreground: #ffffff; }
        </style>
    </head>
    <body class="ms-page min-h-dvh bg-ms-fond antialiased">
        <div class="grid grid-cols-1 min-h-dvh lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">

            {{-- Panneau de marque : bandeau en haut sur téléphone, colonne à gauche sur ordinateur --}}
            <aside class="relative isolate overflow-hidden bg-ms-navy px-6 pb-16 pt-[max(1.25rem,env(safe-area-inset-top))] text-white lg:flex lg:flex-col lg:justify-between lg:px-12 lg:py-12">
                {{-- Bandes de marque : bleu à droite, filet jaune juste à côté (sans se chevaucher) --}}
                <div class="absolute -right-12 top-0 -z-10 h-full w-28 -skew-x-12 bg-ms-bleu lg:w-56" aria-hidden="true"></div>
                <div class="absolute right-16 top-0 -z-10 h-full w-3 -skew-x-12 bg-ms-jaune lg:right-44 lg:w-4" aria-hidden="true"></div>

                <div class="flex items-center justify-between gap-4">
                    <a href="{{ route('accueil') }}" class="ms-focus rounded-md" aria-label="Mondialito Sports · accueil">
                        <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" width="200" height="91" class="h-11 w-auto lg:h-14">
                    </a>
                    <a href="{{ $retourUrl }}" class="ms-focus relative z-10 inline-flex min-h-10 items-center gap-1.5 rounded-full bg-white px-3 text-sm font-bold text-ms-navy shadow-sm hover:bg-ms-jaune lg:hidden">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
                        {{ $retourCourt }}
                    </a>
                </div>

                <div class="mt-6 max-w-md lg:mt-0">
                    <p class="ms-titre text-[clamp(1.7rem,5vw,3.25rem)] leading-[1.02]">Un compte pour tout Mondialito.</p>
                    <ul class="mt-6 hidden space-y-4 text-white/85 lg:block">
                        <li class="flex gap-3"><span class="mt-1 size-2.5 shrink-0 rounded-full bg-ms-jaune"></span><span><strong class="text-white">Vos billets</strong> avec QR code, payés avec Wave.</span></li>
                        <li class="flex gap-3"><span class="mt-1 size-2.5 shrink-0 rounded-full bg-ms-jaune"></span><span><strong class="text-white">Votre équipe</strong> : inscription, licences, paiements.</span></li>
                        <li class="flex gap-3"><span class="mt-1 size-2.5 shrink-0 rounded-full bg-ms-jaune"></span><span><strong class="text-white">Vos votes</strong> pour les meilleurs joueurs du tournoi.</span></li>
                    </ul>
                </div>

                <a href="{{ $retourUrl }}" class="ms-focus hidden w-fit items-center gap-2 rounded-full bg-white py-1 pl-1 pr-4 text-sm font-bold text-ms-navy hover:bg-ms-jaune lg:inline-flex">
                    <span class="grid size-8 place-items-center rounded-full bg-ms-navy text-ms-jaune" aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="m14 6-6 6 6 6"/></svg></span>
                    {{ $retourLibelle }}
                </a>
            </aside>

            {{-- Formulaire --}}
            <main class="relative z-10 -mt-10 px-4 pb-[max(2rem,env(safe-area-inset-bottom))] lg:mt-0 lg:flex lg:items-center lg:justify-center lg:px-12 lg:py-12">
                <div class="mx-auto w-full max-w-md rounded-3xl bg-white p-6 shadow-xl shadow-ms-navy/10 ring-1 ring-ms-ligne sm:p-8 lg:shadow-none lg:ring-0 lg:bg-transparent lg:p-0">
                    {{ $slot }}
                </div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @livewireScripts
        @fluxScripts
    </body>
</html>
