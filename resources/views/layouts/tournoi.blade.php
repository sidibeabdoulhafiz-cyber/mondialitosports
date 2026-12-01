<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    @include('partials.head-site')
</head>
<body class="ms-page flex min-h-dvh flex-col pb-[calc(4rem+env(safe-area-inset-bottom))] antialiased md:pb-0">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Aller au contenu</a>

    <livewire:tournoi.navbar :tournoi="$tournoi ?? null" />

    @php
        $tournoiHero = $tournoi ?? \App\Models\Tournoi::actif();
        $rubriques = ['tournois.matchs' => 'Matchs', 'tournois.match' => 'Match', 'tournois.classements' => 'Classements', 'tournois.phase-finale' => 'Phase finale',
            'tournois.equipes' => 'Équipes', 'tournois.statistiques' => 'Statistiques', 'tournois.billets' => 'Billetterie', 'tournois.votes' => 'Votes', 'tournois.licences' => 'Licences', 'tournois.inscription' => 'Inscription'];
        $rubrique = collect($rubriques)->first(fn ($l, $route) => request()->routeIs($route));
    @endphp
    {{-- Accueil du tournoi : grand en-tête dans la page. Autres rubriques : bandeau court avec le nom du tournoi. --}}
    @if ($rubrique)
        <x-ms.hero-tournoi :tournoi="$tournoiHero" :rubrique="$rubrique" />
        <x-ms.rappel-tirage :tournoi="$tournoiHero" format="bande" />
    @endif

    <main id="contenu" class="flex-1">
        <div class="px-4 sm:px-6"><x-ms.bienvenue /></div>
        {{ $slot }}
    </main>

    <livewire:tournoi.footer :tournoi="$tournoi ?? null" />

    @include('partials.nouvelles-alertes')
    @livewireScripts
</body>
</html>
