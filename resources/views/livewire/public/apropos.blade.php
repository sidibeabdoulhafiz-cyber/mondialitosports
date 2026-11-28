{{--
    resources/views/livewire/public/a-propos.blade.php

    Vitrine institutionnelle — À Propos de Mondialito Sports
    Contenu : origine, mission, fondateur, chiffres clés, CTA contact
    Règles : zéro emoji, zéro données de tournoi (scores/classements),
             charte couleurs (#FEF503, #0C00FF, #000A67), Bebas Neue + DM Sans
--}}
<div>

    {{-- ══════════════════════════════════════════════
         HERO — Header de page
    ══════════════════════════════════════════════ --}}
    <div class="py-16 lg:py-24 relative overflow-hidden" style="background: var(--navy);">

        {{-- Grille décorative de fond --}}
        <div class="absolute inset-0 pointer-events-none opacity-[0.04]"
             style="background-image: linear-gradient(var(--jaune) 1px, transparent 1px),
                                      linear-gradient(90deg, var(--jaune) 1px, transparent 1px);
                    background-size: 56px 56px;"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">
            <p class="text-xs font-bold tracking-[0.3em] uppercase mb-3"
               style="color: var(--jaune);">Notre histoire</p>

            <h1 class="font-display text-5xl sm:text-6xl lg:text-7xl leading-none tracking-wide text-white mb-6">
                Mondialito Sports
            </h1>

            <p class="text-white/60 text-lg leading-relaxed max-w-2xl">
                Une vision née en Côte d'Ivoire, une mission qui place
                le sport au service de la jeunesse ivoirienne.
            </p>
        </div>
    </div>


    {{-- ══════════════════════════════════════════════
         SECTION 1 — L'ORIGINE
    ══════════════════════════════════════════════ --}}
    <section class="py-20 lg:py-28 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">

                {{-- Texte --}}
                <div>
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-8 h-px" style="background: var(--jaune);"></div>
                        <p class="text-xs font-bold tracking-[0.25em] uppercase"
                           style="color: var(--bleu);">Les débuts</p>
                    </div>

                    <h2 class="font-display text-4xl sm:text-5xl leading-none tracking-wide mb-8"
                        style="color: var(--navy);">
                        Une idée,<br>un terrain,<br>une ambition.
                    </h2>

                    <div class="space-y-5 text-gray-600 leading-relaxed">
                        <p>
                            Mondialito Sports est né d'un constat simple : le sport local en Côte d'Ivoire
                            manquait de structure, de transparence et de visibilité. Les compétitions
                            s'organisaient dans le désordre, sans classements fiables, sans suivi des performances.
                        </p>
                        <p>
                            L'idée fondatrice est de changer cela — de créer une organisation capable
                            d'encadrer les compétitions sportives de manière professionnelle,
                            de valoriser les talents locaux et de donner au sport ivoirien
                            la place qu'il mérite.
                        </p>
                        <p>
                            De cette vision est née une association-média sportive orientée vers
                            la digitalisation, la couverture terrain et l'organisation de compétitions
                            structurées en Côte d'Ivoire.
                        </p>
                    </div>
                </div>

                {{-- Bloc visuel numéroté --}}
                <div class="relative flex items-center justify-center">
                    {{-- Fond décoratif décalé --}}
                    <div class="absolute w-72 h-72 rounded-3xl rotate-3"
                         style="background: var(--jaune); opacity: 0.12;"></div>
                    <div class="absolute w-72 h-72 rounded-3xl -rotate-2 border-2"
                         style="border-color: var(--navy); opacity: 0.08;"></div>

                    {{-- Carte centrale --}}
                    <div class="relative rounded-3xl px-10 py-12 text-center border border-gray-100 bg-white shadow-sm w-72">
                        <p class="font-display text-8xl leading-none tracking-wide mb-2"
                           style="color: var(--navy);">01</p>
                        <div class="w-8 h-px mx-auto my-4" style="background: var(--jaune);"></div>
                        <p class="text-sm font-semibold tracking-wide uppercase"
                           style="color: var(--bleu);">L'origine</p>
                        <p class="text-xs text-gray-400 mt-2">Côte d'Ivoire</p>
                    </div>
                </div>

            </div>
        </div>
    </section>


    {{-- ══════════════════════════════════════════════
         SECTION 2 — LA MISSION
    ══════════════════════════════════════════════ --}}
    <section class="py-20 lg:py-28 relative overflow-hidden" style="background: var(--navy);">

        {{-- Grille de fond --}}
        <div class="absolute inset-0 pointer-events-none opacity-[0.04]"
             style="background-image: linear-gradient(var(--jaune) 1px, transparent 1px),
                                      linear-gradient(90deg, var(--jaune) 1px, transparent 1px);
                    background-size: 56px 56px;"></div>

        {{-- Numéro décoratif --}}
        <div class="absolute right-0 top-1/2 -translate-y-1/2 font-display
                    text-white/[0.04] select-none pointer-events-none leading-none"
             style="font-size: 22rem;">02</div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">

            {{-- En-tête section --}}
            <div class="text-center max-w-2xl mx-auto mb-16">
                <div class="flex items-center justify-center gap-3 mb-5">
                    <div class="w-8 h-px" style="background: var(--jaune);"></div>
                    <p class="text-xs font-bold tracking-[0.25em] uppercase"
                       style="color: var(--jaune);">Notre mission</p>
                    <div class="w-8 h-px" style="background: var(--jaune);"></div>
                </div>
                <h2 class="font-display text-4xl sm:text-5xl leading-none tracking-wide text-white mb-5">
                    Valoriser le sport ivoirien.<br>
                    <span style="color: var(--jaune);">Créer des opportunités.</span>
                </h2>
                <p class="text-white/50 leading-relaxed">
                    Mondialito Sports est un écosystème au service du sport
                    et de la jeunesse de Côte d'Ivoire.
                </p>
            </div>

            {{-- Grille des piliers --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach([
                    ['Organiser',   'Des compétitions structurées',   'Tirages transparents, classements automatiques, gestion rigoureuse. Une organisation sans favoritisme.'],
                    ['Promouvoir',  'Le sport ivoirien',              'Couverture terrain, photos, actualités. Mondialito met la lumière sur les talents locaux.'],
                    ['Former',      'Les jeunes talents',             'Encadrement des sportifs, perfectionnement des pratiques, développement de clubs structurés.'],
                    ['Digitaliser', 'Le sport local',                 'Inscriptions en ligne, classements temps réel, historique des compétitions. Le sport dans l\'ère numérique.'],
                    ['Créer',       'Des opportunités réelles',       'Visibilité, progression, emploi. Le sport comme tremplin pour la jeunesse ivoirienne.'],
                    ['Archiver',    'Les performances',               'Licences, palmarès, historique des résultats. Chaque performance mérite d\'être tracée et reconnue.'],
                ] as $pilier)
                <div class="group rounded-2xl p-7 border transition-all duration-300"
                     style="background: rgba(255,255,255,0.04); border-color: rgba(255,255,255,0.08);"
                     onmouseenter="this.style.background='rgba(254,245,3,0.07)'; this.style.borderColor='rgba(254,245,3,0.2)'"
                     onmouseleave="this.style.background='rgba(255,255,255,0.04)'; this.style.borderColor='rgba(255,255,255,0.08)'">

                    <p class="text-xs font-bold tracking-[0.25em] uppercase mb-1"
                       style="color: var(--jaune);">{{ $pilier[0] }}</p>
                    <h3 class="font-semibold text-white text-base mb-3">{{ $pilier[1] }}</h3>
                    <p class="text-sm text-white/45 leading-relaxed">{{ $pilier[2] }}</p>
                </div>
                @endforeach
            </div>

        </div>
    </section>


    {{-- ══════════════════════════════════════════════
         SECTION 3 — LE FONDATEUR
    ══════════════════════════════════════════════ --}}
    <section class="py-20 lg:py-28 bg-white relative overflow-hidden">

        {{-- Numéro décoratif --}}
        <div class="absolute left-0 top-1/2 -translate-y-1/2 font-display
                    select-none pointer-events-none leading-none"
             style="font-size: 22rem; color: #F7F8FA;">03</div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 lg:gap-24 items-center">

                {{-- Carte fondateur --}}
                <div class="relative flex justify-center lg:justify-start">
                    {{-- Décors empilés --}}
                    <div class="absolute inset-0 max-w-sm mx-auto lg:mx-0 rounded-3xl rotate-2"
                         style="background: var(--navy);"></div>
                    <div class="absolute inset-0 max-w-sm mx-auto lg:mx-0 rounded-3xl -rotate-1 opacity-30"
                         style="background: var(--jaune);"></div>

                    {{-- Carte principale --}}
                    <div class="relative max-w-sm w-full rounded-3xl px-8 py-10 text-center"
                         style="background: var(--navy);">

                        {{-- Avatar initiales --}}
                        <div class="w-24 h-24 rounded-full flex items-center justify-center mx-auto mb-5"
                             style="background: var(--jaune);">
                            <span class="font-display text-3xl tracking-widest"
                                  style="color: var(--navy);">BK</span>
                        </div>

                        <h3 class="font-display text-2xl tracking-wide text-white leading-tight mb-1">
                            BAMBA Karim
                        </h3>
                        <p class="text-xs font-bold tracking-[0.2em] uppercase mb-6"
                           style="color: var(--jaune);">Fondateur & Directeur</p>

                        {{-- Tags --}}
                        <div class="flex flex-wrap gap-2 justify-center mb-7">
                            @foreach(['Informaticien', 'Photographe', 'Digital', 'Sport', 'Entrepreneur'] as $tag)
                            <span class="px-3 py-1 text-[11px] font-medium rounded-full"
                                  style="background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.6);">
                                {{ $tag }}
                            </span>
                            @endforeach
                        </div>

                        {{-- Citation --}}
                        <div class="border-t pt-6" style="border-color: rgba(255,255,255,0.1);">
                            <p class="text-sm leading-relaxed" style="color: rgba(255,255,255,0.45);">
                                "Le sport est le langage universel qui unit les peuples.
                                Notre mission : donner à chaque jeune ivoirien les moyens
                                de s'exprimer à travers lui."
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Texte --}}
                <div>
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-8 h-px" style="background: var(--jaune);"></div>
                        <p class="text-xs font-bold tracking-[0.25em] uppercase"
                           style="color: var(--bleu);">Le fondateur</p>
                    </div>

                    <h2 class="font-display text-4xl sm:text-5xl leading-none tracking-wide mb-8"
                        style="color: var(--navy);">
                        Un homme,<br>
                        une <span style="color: var(--bleu);">vision digitale</span>
                    </h2>

                    <div class="space-y-5 text-gray-600 leading-relaxed">
                        <p>
                            <strong style="color: var(--navy);">BAMBA Karim</strong> est informaticien,
                            photographe et entrepreneur passionné de sport. Il incarne l'union entre
                            la technologie et le sport — deux domaines qu'il a toujours cherché à faire
                            travailler ensemble.
                        </p>
                        <p>
                            Sa vision : utiliser le numérique comme levier pour professionnaliser
                            le sport ivoirien, structurer les compétitions, former les clubs
                            et ouvrir des portes aux talents qui manquent encore de visibilité.
                        </p>
                        <p>
                            Mondialito Sports est son projet de fond — une association-média sportive
                            qui croit que chaque jeune ivoirien mérite une scène à la hauteur de son talent.
                        </p>
                    </div>

                    {{-- Valeurs --}}
                    <div class="mt-10 grid grid-cols-2 gap-4">
                        @foreach([
                            ['Transparence', 'Classements et tirages automatisés, sans intervention humaine.'],
                            ['Inclusivité',  'Le sport accessible à tous les jeunes, quelle que soit leur origine.'],
                            ['Innovation',   'Digitalisation complète des compétitions et du suivi sportif.'],
                            ['Engagement',   'Le sport comme moteur de développement personnel et collectif.'],
                        ] as $valeur)
                        <div class="rounded-2xl p-5 border border-gray-100" style="background: #F7F8FA;">
                            <p class="text-sm font-bold mb-1" style="color: var(--navy);">{{ $valeur[0] }}</p>
                            <p class="text-xs text-gray-400 leading-relaxed">{{ $valeur[1] }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>

            </div>
        </div>
    </section>


    {{-- ══════════════════════════════════════════════
         SECTION 4 — CHIFFRES CLÉS
    ══════════════════════════════════════════════ --}}
    <section class="py-20 relative overflow-hidden" style="background: var(--jaune);">

        {{-- Cercle décoratif --}}
        <div class="absolute top-0 right-0 w-80 h-80 rounded-full -translate-y-1/3 translate-x-1/3"
             style="background: var(--navy); opacity: 0.08;"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">

            <div class="text-center mb-14">
                <h2 class="font-display text-4xl sm:text-5xl tracking-wide"
                    style="color: var(--navy);">Mondialito en chiffres</h2>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
                @foreach([
                    ['8+',   'Éditions organisées'],
                    ['40+',  'Équipes participantes'],
                    ['350+', 'Joueurs engagés'],
                    ['6',    'Disciplines sportives'],
                ] as $stat)
                <div>
                    <p class="font-display text-6xl sm:text-7xl leading-none tracking-wide mb-2"
                       style="color: var(--navy);">{{ $stat[0] }}</p>
                    <p class="text-sm font-medium" style="color: rgba(0,10,103,0.55);">{{ $stat[1] }}</p>
                </div>
                @endforeach
            </div>

            {{-- Sports couverts --}}
            <div class="mt-16 text-center">
                <p class="text-xs font-bold tracking-[0.25em] uppercase mb-5"
                   style="color: rgba(0,10,103,0.45);">Disciplines couvertes</p>
                <div class="flex flex-wrap justify-center gap-2">
                    @foreach(['Basketball', 'Maracana', 'Tchinchin', 'Vétéran Ligue', 'KO Mondialito', 'Maramonde'] as $sport)
                    <span class="px-4 py-2 rounded-full text-sm font-semibold"
                          style="background: var(--navy); color: white;">
                        {{ $sport }}
                    </span>
                    @endforeach
                </div>
            </div>

        </div>
    </section>


    {{-- ══════════════════════════════════════════════
         CTA FINAL — Contact
    ══════════════════════════════════════════════ --}}
    <section class="py-20 relative overflow-hidden" style="background: var(--navy);">

        {{-- Points décoratifs --}}
        <div class="absolute inset-0 pointer-events-none opacity-[0.04]"
             style="background-image: radial-gradient(var(--jaune) 1px, transparent 1px);
                    background-size: 24px 24px;"></div>

        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative">

            <h2 class="font-display text-4xl sm:text-5xl tracking-wide text-white mb-4 leading-none">
                Une place pour vous<br>
                dans <span style="color: var(--jaune);">l'aventure</span>
            </h2>

            <p class="text-white/50 leading-relaxed mb-10 max-w-xl mx-auto">
                Président d'équipe, joueur, sponsor ou simple passionné de sport —
                Mondialito Sports est ouvert à toutes celles et ceux qui croient
                au potentiel du sport ivoirien.
            </p>

            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a wire:navigate href="{{ route('contact') }}"
                   class="px-7 py-3 rounded-xl font-bold text-sm transition-all hover:scale-105"
                   style="background: var(--jaune); color: var(--navy);">
                    Nous contacter
                </a>
                <a wire:navigate href="{{ route('actualites') }}"
                   class="px-7 py-3 rounded-xl font-semibold text-sm border text-white transition-all hover:bg-white/10"
                   style="border-color: rgba(255,255,255,0.3);">
                    Suivre nos actualités
                </a>
            </div>

        </div>
    </section>

</div>