<div>

    {{-- ══════════════════════════════════════════════════
         ACTE I — L'ANNONCE
         Plein écran, tension maximale, titre explosif
    ══════════════════════════════════════════════════ --}}
    <section
        class="relative overflow-visible flex items-center 
                justify-center min-h-[40vh] sm:min-h-[80vh] lg:min-h-[80vh] bg-[var(--navy)]">

        {{-- Grille de fond — texture terrain --}}
        <div class="absolute inset-0 pointer-events-none pulse"
            style="background-image:
            linear-gradient(rgba(255, 255, 255, 0.405) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.411) 1px, transparent 1px);
            background-size: 48px 48px;">
        </div>


        {{-- photo terrain --}}

        @if ($tournoi?->photo_couverture || $tournoi?->logo)
            <img src="{{ asset('storage/' . ($tournoi->photo_couverture ?: $tournoi->logo)) }}" alt=""
                class="absolute inset-0 w-full h-full object-cover opacity-25" fetchpriority="high">
        @endif
        <div class="absolute inset-0"
            style="background: linear-gradient(to bottom, rgba(0, 19, 189, 0.616), var(--navy));"></div>

        <div class="absolute bottom-0 left-1/2 -translate-x-1/2 translate-y-1/2 rounded-xl">

            <img src="{{ asset('element_graphique/icon1.svg') }}" class="w-20 h-20 animate-[spin_8s_linear_infinite]"
                alt="icone">

        </div>

        <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">

            {{-- Numéro d'édition --}}
            @if ($tournoi)
                <div class="inline-flex items-center gap-3 mb-8">
                    <p class="text-xs font-bold tracking-[0.35em] uppercase" style="color: var(--jaune);">
                        Tournoi MONDIALITO </p>
                </div>
            @endif

            {{-- Titre principal --}}
            <h1 class="font-display leading-none text-white mb-6"
                style="font-size: clamp(2rem, 7vw, 9rem); letter-spacing: 0.02em;">
                {{ $tournoi?->nom ?? 'Tournoi Mondialito' }}
            </h1>

            {{-- Sous-titre date --}}
            @if ($tournoi?->date_debut)
                <p class="font-display text-2xl sm:text-3xl tracking-widest mb-10" style="color: var(--jaune);">
                    {{ \Carbon\Carbon::parse($tournoi->date_debut)->translatedFormat('d F Y') }}
                </p>
            @else
                <p class="font-display text-2xl sm:text-3xl tracking-widest mb-10" style="color: var(--jaune);">
                    La compétition commence.
                </p>
            @endif

            {{-- Description courte --}}
            <p class="text-lg sm:text-xl max-w-xl mx-auto leading-relaxed mb-12" style="color: rgba(255,255,255,0.5);">
                Des équipes. Un terrain. Une seule ambition.
                Bienvenue dans la plus grande compétition sportive organisée à Toumodi.
            </p>

            <div class="mb-12 -mt-6 flex justify-center">
                <x-partage theme="sombre" :url="route('tournoi.accueil')" :titre="$tournoi?->nom ?? 'Tournoi Mondialito'"
                    texte="Suivez le tournoi en direct : matchs, résultats et classements" libelle="Partager le tournoi" />
            </div>

            {{-- Chiffres rapides --}}
            @if ($tournoi)
                <div class="flex flex-wrap items-center justify-center gap-8 sm:gap-16">
                    <div class="text-center">
                        <p class="font-display text-5xl text-white leading-none">
                            {{ $tournoi->equipes_count }}
                        </p>
                        <p class="text-xs font-medium tracking-[0.2em] uppercase mt-1"
                            style="color: rgba(255,255,255,0.35);">Équipes</p>
                    </div>
                    <div class="w-px h-10" style="background: rgba(255,255,255,0.1);"></div>
                    @if ($tournoi->nb_phases ?? null)
                        <div class="text-center">
                            <p class="font-display text-5xl text-white leading-none">
                                {{ $tournoi->nb_phases }}
                            </p>
                            <p class="text-xs font-medium tracking-[0.2em] uppercase mt-1"
                                style="color: rgba(255,255,255,0.35);">Phases</p>
                        </div>
                        <div class="w-px h-10" style="background: rgba(255,255,255,0.1);"></div>
                    @endif
                    <div class="text-center">
                        <p class="font-display text-5xl leading-none" style="color: var(--jaune);">1</p>
                        <p class="text-xs font-medium tracking-[0.2em] uppercase mt-1"
                            style="color: rgba(255,255,255,0.35);">Champion</p>
                    </div>
                </div>
            @endif
        </div>
    </section>


    {{-- ══════════════════════════════════════════════════
         ACTE II — LE CONTEXTE
         Image + texte narratif côte à côte
    ══════════════════════════════════════════════════ --}}
    <section class="py-20 lg:py-28" style="background: var(--dark); relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-20 items-center">

                {{-- ── PLACE POUR IMAGE (terrain, ambiance, foule) ── --}}
                <div class="relative order-2 lg:order-1">
                    <div class="relative rounded-2xl overflow-hidden" style="aspect-ratio: 4/3;">
                        {{-- Placeholder visuel — remplacer par <img> quand disponible --}}
                        <div class="w-full h-full flex flex-col items-center justify-center gap-3"
                            style="background: var(--dark-card); border: 1px dashed var(--dark-border);">
                            <svg class="w-10 h-10" style="color: rgba(255,255,255,0.15);" fill="none"
                                stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                <circle cx="8.5" cy="8.5" r="1.5" />
                                <polyline points="21 15 16 10 5 21" />
                            </svg>
                            <p class="text-xs font-medium tracking-widest uppercase"
                                style="color: rgba(255,255,255,0.2);">Photo — ambiance du tournoi</p>
                        </div>

                        {{-- Décommenter quand l'image est disponible :
                        <img src="{{ asset('storage/...') }}"
                             alt="Ambiance du tournoi"
                             class="w-full h-full object-cover">
                        --}}

                        {{-- Cadre décoratif décalé --}}
                        <div class="absolute -bottom-3 -right-3 w-full h-full rounded-2xl -z-10"
                            style="border: 1px solid rgba(254,245,3,0.2);"></div>
                    </div>
                </div>

                {{-- Texte narratif --}}
                <div class="order-1 lg:order-2">
                    <div class="flex items-center gap-3 mb-6">
                        <p class="text-xs font-bold tracking-[0.3em] uppercase" style="color: var(--jaune);">Un vrai
                            tournoi</p>
                    </div>

                    <h2 class="font-display text-4xl sm:text-5xl leading-none tracking-wide text-white mb-8">
                        Chaque édition,<br>une nouvelle page<br>
                        <span style="color: var(--jaune);">s'écrit.</span>
                    </h2>

                    <div class="space-y-5 leading-relaxed" style="color: rgba(255,255,255,0.55);">
                        <p>
                            Le Mondialito n'est pas un tournoi comme les autres.
                            C'est un rendez-vous. Celui que les équipes préparent des mois à l'avance,
                            celui que les supporters attendent avec impatience,
                            celui qui crée des rivalités, des amitiés, des souvenirs.
                        </p>
                        <p>
                            Chaque édition réunit les meilleures équipes de la compétition
                            sur un même terrain, avec une seule règle :
                            <strong class="text-white">mériter sa place jusqu'au bout.</strong>
                        </p>
                        <p>
                            Phases de poule, phases à élimination directe, grande finale —
                            le format est conçu pour que chaque match compte,
                            que chaque point soit disputé, que personne n'abandonne.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>


    {{-- ══════════════════════════════════════════════════
         ACTE III — LE FORMAT
         Explication du déroulement, timeline visuelle
    ══════════════════════════════════════════════════ --}}
    <section class="py-20 lg:py-28 relative overflow-hidden" style="background: var(--navy);">

        {{-- Points décoratifs --}}
        <div class="absolute inset-0 pointer-events-none opacity-[0.04]"
            style="background-image: radial-gradient(var(--jaune) 1px, transparent 1px);
                    background-size: 28px 28px;">
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">

            <div class="text-center max-w-xl mx-auto mb-16">
                <div class="flex items-center justify-center gap-3 mb-5">
                    <p class="text-xs font-bold tracking-[0.3em] uppercase" style="color: var(--jaune);">Le déroulement
                    </p>
                </div>
                <h2 class="font-display text-4xl sm:text-5xl leading-none tracking-wide text-white">
                    Comment ça fonctionne ?
                </h2>
            </div>

            {{-- Étapes --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-0 relative">

                {{-- Ligne de connexion desktop --}}
                <div class="hidden md:block absolute top-8 left-[16.7%] right-[16.7%] h-px"
                    style="background: linear-gradient(to right, transparent, var(--jaune), transparent); opacity: 0.3;">
                </div>

                @foreach ([['01', 'Phase de poules', 'Les équipes sont réparties en poules. Chaque équipe affronte tous ses adversaires du groupe. Les points s\'accumulent, les classements se dessinent.'], ['02', 'Phase à élimination', 'Les meilleurs de chaque poule se qualifient. À partir de là, une seule défaite suffit à tout perdre. La pression monte d\'un cran.'], ['03', 'La grande finale', 'Deux équipes. Un terrain. Une seule victoire possible. Le champion du Mondialito est couronné devant tous les supporters.']] as $etape)
                    <div class="flex flex-col items-center text-center px-6 py-8 relative">
                        {{-- Numéro --}}
                        <div class="w-16 h-16 rounded-full flex items-center justify-center mb-6 relative z-10"
                            style="background: var(--dark); border: 2px solid var(--jaune);">
                            <span class="font-display text-xl tracking-wider"
                                style="color: var(--jaune);">{{ $etape[0] }}</span>
                        </div>
                        <h3 class="font-display text-xl tracking-wide text-white mb-3">{{ $etape[1] }}</h3>
                        <p class="text-sm leading-relaxed" style="color: rgba(255,255,255,0.45);">{{ $etape[2] }}
                        </p>
                    </div>
                @endforeach
            </div>

        </div>
    </section>


    {{-- ══════════════════════════════════════════════════
         ACTE IV — L'ATMOSPHÈRE
         Grande image plein cadre + citation
    ══════════════════════════════════════════════════ --}}
    <section class="relative overflow-hidden min-h-[40vh] sm:min-h-[80vh] lg:min-h-[80vh] ">

        {{-- ── PLACE POUR IMAGE PLEIN CADRE (foule, terrain, action) ── --}}
        <div class="absolute inset-0">
            {{-- Décommenter quand disponible : --}}
            <img src="{{ asset('storage/' . $tournoi?->logo) }}" alt="Action Mondialito"
                class="w-full h-full object-cover">
        </div>

        {{-- Overlay + citation --}}
        <div class="absolute inset-0 flex items-center justify-center"
            style="background: linear-gradient(to top, rgba(5, 0, 149, 0.95) 0%, rgba(0,10,103,0.7) 100%);">
            <div class="text-center max-w-2xl mx-auto px-6">
                <p class="font-display text-3xl sm:text-4xl lg:text-5xl leading-tight text-white tracking-wide">
                    "Le sport est le langage<br>
                    <span style="color: var(--jaune);">universel</span><br>
                    qui unit les peuples."
                </p>
                <p class="mt-6 text-sm font-medium tracking-widest uppercase"
                    style="color: rgba(163, 163, 163, 0.311);">
                    BAMBA Karim — Président</p>
            </div>
        </div>

    </section>


    {{-- ══════════════════════════════════════════════════
         ACTE V — LA PROMESSE
         Edition en cours + CTA matchs
    ══════════════════════════════════════════════════ --}}
    <section class="py-20 lg:py-24" style="background: var(--dark);">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">

                {{-- Texte --}}
                <div>
                    <div class="flex items-center gap-3 mb-6">
                        <p class="text-xs font-bold tracking-[0.3em] uppercase" style="color: var(--jaune);">Cette
                            édition</p>
                    </div>

                    <h2 class="font-display text-4xl sm:text-5xl leading-none tracking-wide text-white mb-8">
                        Votre équipe<br>est dans la course.
                    </h2>

                    <div class="space-y-5 leading-relaxed" style="color: rgba(255,255,255,0.55);">
                        <p>
                            Les matchs sont lancés. Les classements bougent à chaque coup de sifflet.
                            Suivez chaque résultat en temps réel, consultez les classements par poule
                            et retrouvez toutes les équipes engagées dans cette édition.
                        </p>
                        <b>
                            <p style="color: rgba(255, 255, 255, 0.938);">
                                Rien ne se décide avant la finale.
                                Jusqu'au dernier match, tout peut basculer.
                            </p>
                        </b>
                    </div>

                    <div class="flex flex-wrap gap-3 mt-10">
                        <a wire:navigate href="{{ route('tournoi.matchs') }}"
                            class="px-6 py-3 rounded-xl font-bold text-sm transition-all hover:scale-105"
                            style="background: var(--jaune); color: var(--navy);">
                            Voir les matchs
                        </a>
                        <a wire:navigate href="{{ route('tournoi.classements') }}"
                            class="px-6 py-3 rounded-xl font-semibold text-sm border transition-all hover:bg-white/05"
                            style="border-color: rgba(255,255,255,0.15); color: rgba(255,255,255,0.7);">
                            Classements
                        </a>
                    </div>
                </div>


                {{-- ── PLACE POUR IMAGE (joueur, équipe, trophée) ── --}}
                <div class="relative">
                    <div class="rounded-2xl overflow-hidden" style="aspect-ratio: 1;">
                        <img src="{{ asset('storage/' . $tournoi?->logo) }}" alt="Trophée Mondialito"
                            class="w-full h-full object-cover">

                    </div>

                    {{-- Badge flottant --}}
                    <div class="absolute -top-4 -left-4 px-4 py-3 rounded-xl"
                        style="background: var(--navy); border: 1px solid rgba(254,245,3,0.3);">
                        <p class="font-display text-2xl text-white leading-none tracking-wider">9e</p>
                        <p class="text-[10px] font-bold tracking-[0.2em] uppercase mt-0.5"
                            style="color: var(--jaune);">Édition</p>
                    </div>
                    <div class="absolute -bottom-5 -right-4 px-4 py-3 rounded-xl" style="background: var(--navy);">
                        <img src="{{ asset('element_graphique/icon2.svg') }}"
                            class="w-20 h-20 p-2 animate-[spin_8s_linear_infinite] relative" alt="icone">
                    </div>

                </div>

            </div>

        </div>
    </section>

    {{-- ══════════════════════════════════════════════════
         ACTE V — EN CE MOMENT
         Résultats récents + Prochains matchs côte à côte
    ══════════════════════════════════════════════════ --}}
    <section class="py-20 lg:py-24" style="background:rgb(21, 0, 112)">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Titre de section --}}
            <div class="flex items-center justify-center gap-3 mb-12">
                <p class="text-xs font-bold tracking-[0.3em] uppercase" style="color: var(--jaune);">
                    En ce moment
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                {{-- ─────────────────────────────────────────
                     COLONNE GAUCHE — Derniers résultats
                ───────────────────────────────────────── --}}
                <div class="rounded-2xl overflow-hidden"
                    style="background: var(--dark-card); border: 1px solid var(--dark-border);">

                    {{-- En-tête --}}
                    <div class="px-5 py-4 flex items-center justify-between"
                        style="background: var(--navy); border-bottom: 1px solid rgba(255,255,255,0.07);">
                        <div class="flex items-center gap-2.5">
                            <h3 class="font-display text-lg tracking-wide text-white">
                                Derniers résultats
                            </h3>
                        </div>
                        <a wire:navigate href="{{ route('tournoi.matchs') }}"
                            class="text-[11px] font-bold tracking-widest uppercase transition-colors"
                            style="color: rgba(255,255,255,0.35);" onmouseenter="this.style.color='var(--jaune)'"
                            onmouseleave="this.style.color='rgba(255,255,255,0.35)'">
                            Voir plus
                        </a>
                    </div>

                    {{-- Liste résultats --}}
                    @if ($derniersResultats->isNotEmpty())
                        <div class="divide-y" style="divide-color: rgba(255,255,255,0.04);">
                            @foreach ($derniersResultats as $match)
                                <div class="px-5 py-4 grid grid-cols-3 items-center gap-3">

                                    {{-- Équipe dom --}}
                                    <div class="flex items-center gap-2 justify-end">
                                        <span
                                            class="text-xs font-bold text-white text-right leading-tight hidden sm:block truncate max-w-[80px]">
                                            {{ $match->equipeDomicile?->nom ?? 'Équipe A' }}
                                        </span>
                                        <span class="text-xs font-bold text-white sm:hidden">
                                            {{ strtoupper(substr($match->equipeDomicile?->nom ?? 'A', 0, 3)) }}
                                        </span>
                                        @if ($match->equipeDomicile?->logo)
                                            <img src="{{ asset('storage/' . $match->equipeDomicile->logo) }}"
                                                alt="" class="w-8 h-8 rounded-full object-cover flex-shrink-0"
                                                style="border: 1.5px solid rgba(255,255,255,0.1);">
                                        @else
                                            <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-[10px] font-black"
                                                style="background: var(--navy); color: var(--jaune);
                                            border: 1.5px solid rgba(254,245,3,0.2);">
                                                {{ strtoupper(substr($match->equipeDomicile?->nom ?? 'A', 0, 2)) }}
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Score --}}
                                    <div class="flex flex-col items-center">
                                        <div class="flex items-center gap-2">
                                            <span class="font-display text-2xl leading-none"
                                                style="{{ $match->score_domicile > $match->score_exterieur ? 'color:white;' : 'color:rgba(255,255,255,0.35);' }}">
                                                {{ $match->score_domicile }}
                                            </span>
                                            <span class="text-sm" style="color: rgba(255,255,255,0.15);">–</span>
                                            <span class="font-display text-2xl leading-none"
                                                style="{{ $match->score_exterieur > $match->score_domicile ? 'color:white;' : 'color:rgba(255,255,255,0.35);' }}">
                                                {{ $match->score_exterieur }}
                                            </span>
                                        </div>
                                        <span class="text-[9px] font-medium mt-0.5"
                                            style="color: rgba(255,255,255,0.2);">
                                            {{ \Carbon\Carbon::parse($match->date_reelle)->diffForHumans() }}
                                        </span>
                                    </div>

                                    {{-- Équipe ext --}}
                                    <div class="flex items-center gap-2 justify-start">
                                        @if ($match->equipeExterieur?->logo)
                                            <img src="{{ asset('storage/' . $match->equipeExterieur->logo) }}"
                                                alt="" class="w-8 h-8 rounded-full object-cover flex-shrink-0"
                                                style="border: 1.5px solid rgba(255,255,255,0.1);">
                                        @else
                                            <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-[10px] font-black"
                                                style="background: var(--navy); color: var(--jaune);
                                            border: 1.5px solid rgba(254,245,3,0.2);">
                                                {{ strtoupper(substr($match->equipeExterieur?->nom ?? 'B', 0, 2)) }}
                                            </div>
                                        @endif
                                        <span
                                            class="text-xs font-bold text-white leading-tight hidden sm:block truncate max-w-[80px]">
                                            {{ $match->equipeExterieur?->nom ?? 'Équipe B' }}
                                        </span>
                                        <span class="text-xs font-bold text-white sm:hidden">
                                            {{ strtoupper(substr($match->equipeExterieur?->nom ?? 'B', 0, 3)) }}
                                        </span>
                                    </div>

                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="px-5 py-12 text-center">
                            <p class="text-sm" style="color: rgba(255,255,255,0.25);">
                                Aucun résultat pour le moment.
                            </p>
                        </div>
                    @endif
                </div>


                {{-- ─────────────────────────────────────────
                     COLONNE DROITE — Prochains matchs
                ───────────────────────────────────────── --}}
                <div class="rounded-2xl overflow-hidden"
                    style="background: var(--dark-card); border: 1px solid var(--dark-border);">

                    {{-- En-tête --}}
                    <div class="px-5 py-4 flex items-center justify-between"
                        style="background: var(--navy); border-bottom: 1px solid rgba(255,255,255,0.07);">
                        <div class="flex items-center gap-2.5">
                            <h3 class="font-display text-lg tracking-wide text-white">
                                Prochains matchs
                            </h3>
                        </div>
                        <a wire:navigate href="{{ route('tournoi.matchs') }}"
                            class="text-[11px] font-bold tracking-widest uppercase transition-colors"
                            style="color: rgba(255,255,255,0.35);" onmouseenter="this.style.color='var(--jaune)'"
                            onmouseleave="this.style.color='rgba(255,255,255,0.35)'">
                            Voir plus
                        </a>
                    </div>

                    {{-- Liste prochains matchs --}}
                    @if ($prochainsMatchs->isNotEmpty())
                        <div class="divide-y" style="divide-color: rgba(255,255,255,0.04);">
                            @foreach ($prochainsMatchs as $match)
                                <div class="px-5 py-4 grid grid-cols-3 items-center gap-3">

                                    {{-- Équipe dom --}}
                                    <div class="flex items-center gap-2 justify-end">
                                        <span
                                            class="text-xs font-bold text-white text-right leading-tight hidden sm:block truncate max-w-[80px]">
                                            {{ $match->equipeDomicile?->nom ?? 'Équipe A' }}
                                        </span>
                                        <span class="text-xs font-bold text-white sm:hidden">
                                            {{ strtoupper(substr($match->equipeDomicile?->nom ?? 'A', 0, 3)) }}
                                        </span>
                                        @if ($match->equipeDomicile?->logo)
                                            <img src="{{ asset('storage/' . $match->equipeDomicile->logo) }}"
                                                alt="" class="w-8 h-8 rounded-full object-cover flex-shrink-0"
                                                style="border: 1.5px solid rgba(255,255,255,0.1);">
                                        @else
                                            <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-[10px] font-black"
                                                style="background: var(--navy); color: var(--jaune);
                                            border: 1.5px solid rgba(254,245,3,0.2);">
                                                {{ strtoupper(substr($match->equipeDomicile?->nom ?? 'A', 0, 2)) }}
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Heure --}}
                                    <div class="flex flex-col items-center">
                                        <span class="font-display text-xl text-white tracking-wider leading-none">
                                            {{ \Carbon\Carbon::parse($match->date_prevue)->format('H\hi') }}
                                        </span>
                                        <span class="text-[10px] font-medium mt-1"
                                            style="color: rgba(255,255,255,0.3);">
                                            {{ \Carbon\Carbon::parse($match->date_prevue)->translatedFormat('d M') }}
                                        </span>
                                        @if ($match->poule)
                                            <span class="text-[9px] font-medium mt-0.5"
                                                style="color: rgba(255,255,255,0.2);">
                                                {{ $match->poule->nom }}
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Équipe ext --}}
                                    <div class="flex items-center gap-2 justify-start">
                                        @if ($match->equipeExterieur?->logo)
                                            <img src="{{ asset('storage/' . $match->equipeExterieur->logo) }}"
                                                alt="" class="w-8 h-8 rounded-full object-cover flex-shrink-0"
                                                style="border: 1.5px solid rgba(255,255,255,0.1);">
                                        @else
                                            <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-[10px] font-black"
                                                style="background: var(--navy); color: var(--jaune);
                                            border: 1.5px solid rgba(254,245,3,0.2);">
                                                {{ strtoupper(substr($match->equipeExterieur?->nom ?? 'B', 0, 2)) }}
                                            </div>
                                        @endif
                                        <span
                                            class="text-xs font-bold text-white leading-tight hidden sm:block truncate max-w-[80px]">
                                            {{ $match->equipeExterieur?->nom ?? 'Équipe B' }}
                                        </span>
                                        <span class="text-xs font-bold text-white sm:hidden">
                                            {{ strtoupper(substr($match->equipeExterieur?->nom ?? 'B', 0, 3)) }}
                                        </span>
                                    </div>

                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="px-5 py-12 text-center">
                            <p class="text-sm" style="color: rgba(255,255,255,0.25);">
                                Aucun match programmé.
                            </p>
                        </div>
                    @endif

                </div>
            </div>{{-- fin grid --}}

            {{-- CTA bas de page --}}
            <div class="flex flex-wrap gap-3 justify-center mt-10">
                <a wire:navigate href="{{ route('tournoi.matchs') }}"
                    class="px-6 py-3 rounded-xl font-bold text-sm transition-all hover:scale-105"
                    style="background: var(--jaune); color: var(--navy);">
                    Programme complet
                </a>
                <a wire:navigate href="{{ route('tournoi.classements') }}"
                    class="px-6 py-3 rounded-xl font-semibold text-sm border transition-all hover:bg-white/05"
                    style="border-color: rgba(255,255,255,0.15); color: rgba(255,255,255,0.7);">
                    Classements
                </a>
                <a wire:navigate href="{{ route('tournoi.equipes') }}"
                    class="px-6 py-3 rounded-xl font-semibold text-sm border transition-all hover:bg-white/05"
                    style="border-color: rgba(255,255,255,0.15); color: rgba(255,255,255,0.7);">
                    Équipes
                </a>
            </div>

        </div>
    </section>

</div>
