<!DOCTYPE html>
<html lang="fr">
<head>
    @include('partials.head-site')
    <meta name="robots" content="noindex, nofollow">
</head>
{{--
    Espace utilisateur : sa propre mise en page, distincte du site vitrine (barre navy, pied de page)
    et des pages de connexion (panneau de marque). Menu à gauche sur ordinateur, barre d'onglets en bas sur téléphone.
--}}
@php
    $u = auth()->user();
    $menu = [
        ['compte', 'Accueil', 'M3 11.5 12 4l9 7.5M5 10v10h5v-6h4v6h5V10'],
        ['compte.billets', 'Mes billets', 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM14 18h2v2'],
        ['compte.paiements', 'Mes paiements', 'M3 7h18v10H3zM3 11h18M7 15h3'],
        ...($u?->peutGererEquipe() ? [['compte.equipes', 'Mon équipe et licences', 'M12 3 4 6v5c0 5 3.5 8.5 8 10 4.5-1.5 8-5 8-10V6z']] : []),
        ['profile.edit', 'Mon profil', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0'],
        ['security.edit', 'Sécurité', 'M6 10V8a6 6 0 1 1 12 0v2M5 10h14v11H5zM12 14v3'],
    ];
    // Barre du bas (téléphone) adaptée au rôle : le contrôleur a son scanner, le président son équipe
    $bas = [['compte', 'Accueil'], ...($u?->estGestionnaire() ? [['gestion.matchs', 'Matchs']] : []), ...($u?->peutControler() && ! $u?->estAdmin() ? [['billets.controle.index', 'Contrôle']] : []), ['compte.billets', 'Billets'], ['compte.paiements', 'Paiements'], ...($u?->peutGererEquipe() ? [['compte.equipes', 'Équipe']] : []), ['profile.edit', 'Profil']];
    $icones = collect($menu)->mapWithKeys(fn ($m) => [$m[0] => $m[2]])->put('billets.controle.index', 'M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M8 12h8')
        ->put('gestion.matchs', 'M9 4h6M9 4a2 2 0 0 0-2 2H6a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1h-1a2 2 0 0 0-2-2M9 12h6M9 16h4');
    $actif = fn (string $r) => request()->routeIs($r) || ($r === 'gestion.matchs' && request()->routeIs('gestion.*')) || ($r === 'compte.equipes' && request()->routeIs('compte.effectif', 'compte.licences', 'compte.regles', 'compte.inscription')) || ($r === 'compte.billets' && request()->routeIs('billets.show')) || ($r === 'compte.paiements' && request()->routeIs('paiements.suivi'));
    $initiales = collect(explode(' ', (string) $u?->name))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('');
@endphp
<body class="min-h-dvh bg-[#F3F5FC] font-[family-name:var(--font-corps)] text-ms-navy antialiased">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Aller au contenu</a>

    {{-- Menu latéral (ordinateur) --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-72 flex-col border-r border-ms-ligne bg-white lg:flex" aria-label="Mon espace">
        <div class="flex items-center gap-3 px-6 pb-4 pt-6">
            <a href="{{ route('accueil') }}" wire:navigate class="ms-focus rounded-md" aria-label="Site Mondialito Sports">
                <img src="{{ asset('images/logo-noir.png') }}" alt="Mondialito Sports" class="h-10 w-auto">
            </a>
        </div>
        <div class="mx-4 flex items-center gap-3 rounded-2xl bg-[#F3F5FC] p-3">
            <x-ms.avatar :user="$u" taille="md" />
            <div class="min-w-0">
                <p class="truncate font-bold">{{ $u?->name }}</p>
                <p class="truncate text-xs text-ms-gris">{{ $u?->email }}</p>
                <p class="mt-0.5 truncate text-xs font-semibold text-ms-bleu">{{ $u?->libelleRole() }}</p>
            </div>
        </div>
        <nav class="mt-4 flex-1 space-y-0.5 overflow-y-auto px-3" aria-label="Rubriques de mon espace">
            @foreach ($menu as [$route, $libelle, $icone])
                <a href="{{ route($route) }}" wire:navigate @if ($actif($route)) aria-current="page" @endif
                    class="ms-focus group flex min-h-11 items-center gap-3 rounded-xl px-3 text-[15px] font-semibold transition {{ $actif($route) ? 'bg-ms-navy text-white' : 'text-ms-navy/80 hover:bg-[#F3F5FC] hover:text-ms-navy' }}">
                    <svg class="size-5 shrink-0 {{ $actif($route) ? 'text-ms-jaune' : 'text-ms-gris group-hover:text-ms-navy' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icone }}"/></svg>
                    {{ $libelle }}
                </a>
            @endforeach
            @if ($u?->estGestionnaire() || $u?->estAdmin())
                <a href="{{ route('gestion.matchs') }}" wire:navigate class="ms-focus mt-3 flex min-h-11 items-center gap-3 rounded-xl px-3 text-[15px] font-semibold {{ request()->routeIs('gestion.*') ? 'bg-ms-navy text-white' : 'text-ms-navy/80 hover:bg-[#F3F5FC]' }}">
                    <svg class="size-5 shrink-0 {{ request()->routeIs('gestion.*') ? 'text-ms-jaune' : 'text-ms-gris' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4h6M9 4a2 2 0 0 0-2 2v0H6a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1h-1a2 2 0 0 0-2-2M9 12h6M9 16h4"/></svg>
                    Mes matchs à gérer
                </a>
            @endif
            @if ($u?->peutControler())
                <a href="{{ route('billets.controle.index') }}" wire:navigate class="ms-focus mt-3 flex min-h-11 items-center gap-3 rounded-xl px-3 text-[15px] font-semibold {{ request()->routeIs('billets.controle*') ? 'bg-ms-navy text-white' : 'text-ms-navy/80 hover:bg-[#F3F5FC]' }}">
                    <svg class="size-5 shrink-0 text-ms-gris" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M8 12h8"/></svg>
                    Contrôle à l’entrée
                </a>
            @endif
            @if ($u?->estAdmin())
                <a href="{{ url('/admin') }}" class="ms-focus flex min-h-11 items-center gap-3 rounded-xl px-3 text-[15px] font-semibold text-ms-navy/80 hover:bg-[#F3F5FC]">
                    <svg class="size-5 shrink-0 text-ms-gris" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                    Administration
                </a>
            @endif
        </nav>
        <div class="space-y-1 border-t border-ms-ligne p-3">
            @if ($tournoiActif = \App\Models\Tournoi::actif())
                <a href="{{ route('tournois.show', $tournoiActif) }}" wire:navigate class="ms-focus flex min-h-11 items-center gap-3 rounded-xl bg-ms-jaune/50 px-3 text-sm font-bold text-ms-navy hover:bg-ms-jaune">
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17 3V2H7v1H3v4a4 4 0 0 0 4 4h.4A5 5 0 0 0 11 13.9V17H8v2h8v-2h-3v-3.1a5 5 0 0 0 3.6-2.9h.4a4 4 0 0 0 4-4V3h-4ZM5 7V5h2v4a2 2 0 0 1-2-2Zm14 0a2 2 0 0 1-2 2V5h2v2Z"/></svg>
                    <span class="truncate">Tournoi en cours</span>
                </a>
            @endif
            <a href="{{ route('accueil') }}" wire:navigate class="ms-focus flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-ms-gris hover:bg-[#F3F5FC] hover:text-ms-navy">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
                Retour au site
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="ms-focus flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold text-ms-gris hover:bg-red-50 hover:text-ms-direct">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H3"/></svg>
                    Se déconnecter
                </button>
            </form>
        </div>
    </aside>

    {{-- Barre du haut (téléphone et tablette) --}}
    <header class="sticky top-0 z-30 border-b border-ms-ligne bg-white/95 pt-[env(safe-area-inset-top)] backdrop-blur lg:hidden">
        <div class="flex h-14 items-center justify-between gap-3 px-4">
            <a href="{{ route('profile.edit') }}" wire:navigate class="ms-focus flex min-w-0 items-center gap-2.5 rounded-full" aria-label="Mon profil">
                <x-ms.avatar :user="$u" taille="sm" />
                <span class="truncate text-sm font-bold">{{ \Illuminate\Support\Str::of($u?->name)->before(' ') }}</span>
            </a>
            <div class="flex items-center gap-1.5">
                @if ($u?->estGestionnaire())
                    <a href="{{ route('gestion.matchs') }}" wire:navigate class="ms-focus grid size-10 place-items-center rounded-full ring-1 ring-ms-ligne" aria-label="Mes matchs à gérer">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 4h6M9 4a2 2 0 0 0-2 2H6a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1h-1a2 2 0 0 0-2-2M9 12h6M9 16h4"/></svg>
                    </a>
                @endif
                @if ($u?->peutControler())
                    <a href="{{ route('billets.controle.index') }}" wire:navigate class="ms-focus grid size-10 place-items-center rounded-full ring-1 ring-ms-ligne" aria-label="Contrôle à l’entrée">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M8 12h8"/></svg>
                    </a>
                @endif
                @if ($tournoiMobile = \App\Models\Tournoi::actif())
                    <a href="{{ route('tournois.show', $tournoiMobile) }}" wire:navigate class="ms-focus grid size-10 place-items-center rounded-full bg-ms-jaune text-ms-navy" aria-label="Tournoi en cours : {{ $tournoiMobile->nom }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17 3V2H7v1H3v4a4 4 0 0 0 4 4h.4A5 5 0 0 0 11 13.9V17H8v2h8v-2h-3v-3.1a5 5 0 0 0 3.6-2.9h.4a4 4 0 0 0 4-4V3h-4ZM5 7V5h2v4a2 2 0 0 1-2-2Zm14 0a2 2 0 0 1-2 2V5h2v2Z"/></svg>
                    </a>
                @endif
                <a href="{{ route('accueil') }}" wire:navigate class="ms-focus inline-flex min-h-10 items-center gap-1 rounded-full px-3 text-sm font-semibold ring-1 ring-ms-ligne">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
                    Site
                </a>
            </div>
        </div>
    </header>

    <main id="contenu" class="pb-[calc(5.5rem+env(safe-area-inset-bottom))] lg:pb-12 lg:pl-72">
        <div class="mx-auto w-full max-w-4xl px-4 pt-5 sm:px-6 lg:px-10 lg:pt-10">
            <x-ms.bienvenue />
            {{ $slot }}
        </div>
    </main>

    {{-- Barre d'onglets (téléphone) --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-ms-ligne bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="Mon espace">
        <ul class="grid" style="grid-template-columns: repeat({{ count($bas) }}, minmax(0, 1fr))">
            @foreach ($bas as [$route, $libelle])
                @php $on = $actif($route) || ($route === 'profile.edit' && request()->routeIs('security.edit')); @endphp
                <li>
                    <a href="{{ route($route) }}" wire:navigate @if ($on) aria-current="page" @endif
                        class="ms-focus flex min-h-16 flex-col items-center justify-center gap-1 text-[11px] font-semibold {{ $on ? 'text-ms-navy' : 'text-ms-gris' }}">
                        <span class="relative grid h-8 w-12 place-items-center rounded-full {{ $on ? 'bg-ms-navy text-ms-jaune' : '' }}">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icones[$route] }}"/></svg>
                        </span>
                        {{ $libelle }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Annonces brèves (élément caché, achat annulé…) --}}
    <div x-data="{ texte: '', minuterie: null }" x-on:ms-annonce.window="texte = $event.detail.message; clearTimeout(minuterie); minuterie = setTimeout(() => texte = '', 4000)"
        class="pointer-events-none fixed inset-x-0 bottom-[calc(5.5rem+env(safe-area-inset-bottom))] z-40 flex justify-center px-4 lg:bottom-6 lg:pl-72" aria-live="polite">
        <p x-show="texte" x-cloak x-transition.opacity x-text="texte" class="pointer-events-auto max-w-md rounded-2xl bg-ms-navy px-4 py-3 text-sm font-semibold text-white shadow-lg"></p>
    </div>

    @livewireScripts
    @fluxScripts
</body>
</html>
