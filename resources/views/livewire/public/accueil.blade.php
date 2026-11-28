<div>

    {{-- ═══════════════════════════════════════════
         1. HERO CAROUSEL
         Présentation de l'organisation
    ═══════════════════════════════════════════ --}}
    @if ($carousels->isNotEmpty())
        <section x-data="{
            current: 0,
            total: {{ $carousels->count() }},
            timer: null,
            start() { this.timer = setInterval(() => this.next(), 4000) },
            stop() { clearInterval(this.timer) },
            next() { this.current = (this.current + 1) % this.total },
            prev() { this.current = (this.current - 1 + this.total) % this.total },
        }" x-init="start()" @mouseenter="stop()" @mouseleave="start()"
            class="relative w-full overflow-hidden" style="height: clamp(500px, 62vh, 660px);">

            @foreach ($carousels as $i => $slide)
                <div x-show="current === {{ $i }}" x-transition:enter="transition ease-out duration-700"
                    x-transition:enter-start="opacity-0 scale-105" x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" class="absolute inset-0">
                    <img src="{{ asset('storage/' . $slide->image) }}" alt="{{ $slide->titre }}"
                        class="w-full h-full object-cover">

                    {{-- Overlay gradient navy --}}
                    <div class="absolute inset-0"
                        style="background: linear-gradient(to right, rgba(0, 16, 165, 0.88) 0%, rgba(0, 18, 176, 0.45) 45%, transparent 100%);">
                    </div>

                    <div class="absolute inset-0 flex items-center">
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
                            <div class="max-w-lg">
                                @if ($slide->badge)
                                    <span
                                        class="inline-block px-3 py-1 rounded-full text-xs font-bold tracking-widest uppercase mb-4"
                                        style="background: var(--jaune); color: var(--navy);">
                                        {{ $slide->badge }}
                                    </span>
                                @endif

                                <h1
                                    class="font-display text-3xl mt-110 sm:text-5xl mb-1 mt-60  lg:text-6xl leading-none text-white tracking-wide">
                                    {{ $slide->titre }}
                                </h1>

                                @if ($slide->sous_titre)
                                    <p class="text-base mb-10 sm:text-lg mb-70 text-slate-200 mb-7 leading-relaxed ">
                                        {{ $slide->sous_titre }}
                                    </p>
                                @endif

                                <div class="flex flex-wrap gap-3">
                                    @if ($slide->lien_principal)
                                        <a wire:navigate href="{{ $slide->lien_principal }}"
                                            class="px-6 py-2.5 rounded-lg font-bold text-sm transition-all hover:scale-105"
                                            style="background: var(--jaune); color: var(--navy);">
                                            {{ $slide->label_principal ?? 'En savoir plus' }}
                                        </a>
                                    @endif
                                    @if ($slide->lien_secondaire)
                                        <a wire:navigate href="{{ $slide->lien_secondaire }}"
                                            class="px-6 py-2.5 rounded-lg font-semibold text-sm border text-white transition-all hover:bg-white/10"
                                            style="border-color: rgba(255,255,255,0.4);">
                                            {{ $slide->label_secondaire ?? 'Plus d\'information' }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
            <img src="{{ asset('element_graphique/icon2.svg') }}"
                class=" mt-113 mx-60 absolute w-25 h-25 animate-[spin_6s_linear_infinite]" alt="icone">

            {{-- Flèches --}}
            <button @click="prev()"
                class="absolute left-4 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full flex items-center justify-center transition-all hover:scale-110"
                style="background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.2);">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2.5"
                    viewBox="0 0 24 24">
                    <path d="M15 18l-6-6 6-6" />
                </svg>
            </button>
            <button @click="next()"
                class="absolute right-4 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full flex items-center justify-center transition-all hover:scale-110"
                style="background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.2);">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2.5"
                    viewBox="0 0 24 24">
                    <path d="M9 18l6-6-6-6" />
                </svg>
            </button>

            {{-- Indicateurs --}}
            <div class="absolute bottom-5 left-1/2 -translate-x-1/2 flex gap-2">
                @foreach ($carousels as $i => $_)
                    <button @click="current = {{ $i }}"
                        :class="current === {{ $i }} ? 'w-6 opacity-100' : 'w-2 opacity-40'"
                        class="h-2 rounded-full transition-all duration-300" style="background: var(--jaune);"></button>
                @endforeach
            </div>
        </section>
    @endif


    {{-- 2. ACTUALITÉS RÉCENTES --}}

    @if ($actualites->isNotEmpty())
        <section class="py-16 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <div class="flex items-end justify-between mb-10">
                    <div>
                        <p class="text-xs font-bold tracking-[0.25em] uppercase mb-1" style="color: var(--bleu);">
                            Vie du club
                        </p>
                        <h2 class="font-display text-4xl tracking-wide" style="color: var(--navy);">
                            Actualités
                        </h2>
                    </div>
                    <a wire:navigate href="{{ route('actualites') }}"
                        class="hidden sm:flex items-center gap-1.5 text-sm font-medium transition-all hover:gap-3"
                        style="color: var(--bleu); ">
                        Voir toutes
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5"
                            viewBox="0 0 24 24">
                            <path d="M5 12h14M12 5l7 7-7 7" />
                        </svg>
                    </a>
                </div>

                {{-- 1 article principal + 5 secondaires --}}
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                    {{-- Article vedette --}}
                    
                    <a wire:navigate href="{{ route('actualites', $actualites->first()->slug) }}"
                        class="lg:col-span-2 group relative overflow-hidden rounded-2xl block"
                        style="min-height: 380px;">
                        <img src="{{ asset('storage/' . $actualites->first()->image) }}"
                            alt="{{ $actualites->first()->titre }}"
                            class="w-full h-full object-cover absolute inset-0 transition-transform duration-700 group-hover:scale-105">
                        <div class="absolute inset-0"
                            style="background: linear-gradient(to top, rgba(0,10,103,0.92) 0%, transparent 55%);"></div>
                        <div class="absolute bottom-0 left-0 right-0 p-6">
                            @if ($actualites->first()->categorie)
                                <span
                                    class="inline-block px-2.5 py-0.5 rounded text-[10px] font-bold tracking-widest uppercase mb-2"
                                    style="background: var(--jaune); color: var(--navy);">
                                    {{ $actualites->first()->categorie }}
                                </span>
                            @endif
                            <h3 class="font-display text-2xl sm:text-3xl leading-tight text-white tracking-wide mb-2">
                                {{ $actualites->first()->titre }}
                            </h3>
                            <p class="text-xs text-slate-300">
                                {{ $actualites->first()->published_at?->translatedFormat('d F Y') }}
                            </p>
                        </div>
                    </a>

                    {{-- Articles secondaires --}}
                    <div class="flex flex-col gap-3">
                        @foreach ($actualites->skip(1)->take(4) as $actu)
                            <a wire:navigate href="{{ route('actualites.show', $actu->slug) }}"
                                class="group flex gap-3 p-3 rounded-xl border border-gray-100 hover:border-blue-100 hover:bg-blue-50/30 transition-colors"
                                style="box-shadow:0 2px 10px rgba(220, 220, 220, 0.593)">
                                <div class="w-18 h-16 rounded-lg overflow-hidden flex-shrink-0 w-[72px]">
                                    <img src="{{ asset('storage/' . $actu->image) }}" alt="{{ $actu->titre }}"
                                        class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110">
                                </div>
                                <div class="flex-1 min-w-0">
                                    @if ($actu->categorie)
                                        <span class="text-[10px] font-bold tracking-widest uppercase"
                                            style="color: var(--bleu);">
                                            {{ $actu->categorie }}
                                        </span>
                                    @endif
                                    <h4
                                        class="text-sm font-semibold text-gray-900 line-clamp-2 leading-snug mt-0.5 group-hover:text-blue-700 transition-colors">
                                        {{ $actu->titre }}
                                    </h4>
                                    <p class="text-xs text-gray-400 mt-1">{{ $actu->published_at?->diffForHumans() }}
                                    </p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>

            </div>
        </section>
    @endif


    @if ($tournois->isNotEmpty())
        <section class="py-16" style="background: #F7F8FA;">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <div class="flex items-end justify-between mb-10">
                    <div>
                        <p class="text-xs font-bold tracking-[0.25em] uppercase mb-1" style="color: var(--bleu);">
                            Compétitions
                        </p>
                        <h2 class="font-display text-4xl tracking-wide" style="color: var(--navy);">
                            Nos Tournois
                        </h2>
                    </div>
                    {{-- {{ route('tournoi.accueil') }} --}}
                    <a wire:navigate href="#"
                        class="hidden sm:flex items-center gap-1.5 text-sm font-medium transition-all hover:gap-3"
                        style="color: var(--bleu);">
                        Accéder au module tournoi
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5"
                            viewBox="0 0 24 24">
                            <path d="M5 12h14M12 5l7 7-7 7" />
                        </svg>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($tournois as $tournoi)
                        <div
                            class="bg-white rounded-2xl overflow-hidden border border-gray-100 flex flex-col hover:shadow-md transition-shadow">

                            {{-- En-tête coloré --}}
                            <div class="relative w-full h-48 bg-gray-100">
                                @if ($tournoi->logo)
                                    <img src="{{ asset('storage/' . $tournoi->logo) }}" alt="{{ $tournoi->nom }}"
                                        class="w-full h-full object-cover">
                                @else
                                    <div
                                        class="w-full h-full bg-gradient-to-br from-gray-200 to-gray-300 flex items-center justify-center text-gray-400">
                                        Pas d'image
                                    </div>
                                @endif
                            </div>

                            <div class="flex justify-center -mt-6 relative z-10">
                                <div class="w-12 h-12 rounded-full flex items-center justify-center shadow-md"
                                    style="background: {{ $tournoi->nom === 'KO Mondialito' ? '#FFD700' : ($tournoi->nom === 'Veteran Ligue' ? '#00BFFF' : 'var(--navy)') }}; color: white;">
                                    @if ($tournoi->nom === 'KO Mondialito')
                                        <span class="font-bold text-lg">⚡</span>
                                    @elseif($tournoi->nom === 'Veteran Ligue')
                                        <span class="font-bold text-lg">♉</span>
                                    @else
                                        <span class="font-bold text-lg">⚽</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Corps --}}
                            <div class="px-6 py-4 flex-1 text-center">
                                <h3
                                    class="font-display text-xl font-bold tracking-wide text-gray-900 leading-tight mt-2">
                                    {{ $tournoi->nom }}
                                </h3>

                                @if ($tournoi->description)
                                    <p class="text-sm text-gray-500 leading-relaxed mt-3 line-clamp-3">
                                        {{ $tournoi->description }}
                                    </p>
                                @endif

                                <ul class="mt-4 space-y-1.5 text-xs text-gray-600 inline-block text-left mx-auto">
                                    @if ($tournoi->nom === 'Mondialito')
                                        <li class="flex items-center gap-2"><span
                                                class="text-yellow-500 font-bold">✓</span> Phase de poules</li>
                                        <li class="flex items-center gap-2"><span
                                                class="text-yellow-500 font-bold">✓</span> Phase finale</li>
                                        <li class="flex items-center gap-2"><span
                                                class="text-yellow-500 font-bold">✓</span>
                                            {{ $tournoi->licences_gratuites ?? 10 }} licences gratuites</li>
                                    @elseif($tournoi->nom === 'KO Mondialito')
                                        <li class="flex items-center gap-2"><span
                                                class="text-yellow-500 font-bold">✓</span>
                                            {{ $tournoi->max_equipe ?? 16 }} équipes max</li>
                                        <li class="flex items-center gap-2"><span
                                                class="text-yellow-500 font-bold">✓</span> Élimination directe</li>
                                        <li class="flex items-center gap-2"><span
                                                class="text-yellow-500 font-bold">✓</span> 1 weekend</li>
                                    @else
                                        <li class="flex items-center gap-2"><span
                                                class="text-yellow-500 font-bold">✓</span> 35+ ans</li>
                                        <li class="flex items-center gap-2"><span
                                                class="text-yellow-500 font-bold">✓</span>
                                            {{ $tournoi->max_equipe ?? 12 }} équipes</li>
                                        <li class="flex items-center gap-2"><span
                                                class="text-yellow-500 font-bold">✓</span> Règles adaptées</li>
                                    @endif
                                </ul>
                            </div>

                            {{-- Actions --}}
                            <div class="flex align-items-center justify-center">
                                <a wire:navigate href="{{ route('tournoi.accueil') }}"
                                    class="w-60 mb-5 flex align-items-center justify-center gap-2 px-6 py-2.5 rounded-full text-sm font-bold shadow-sm transition-all hover:scale-105 text-white"
                                    style="background: var(--navy); color: white;">
                                    <span>ℹ</span> En savoir plus
                                </a>

                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

    @endif
    <img src="{{ asset('element_graphique/icon1.svg') }}"
        class=" mx-35 my-2 absolute w-10 h-10 animate-[spin_10s_linear_infinite]" alt="icone">

    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">

                {{-- Texte --}}
                <div>
                    <p class="text-xs font-bold tracking-[0.25em] uppercase mb-2" style="color: var(--bleu);">
                        Notre organisation
                    </p>
                    <h2 class="font-display text-4xl tracking-wide mb-5" style="color: var(--navy);">
                        Mondialito Sports<br>en quelques chiffres
                    </h2>
                    <p class="text-gray-600 leading-relaxed mb-6">
                        Fondée avec la vision de démocratiser le sport en Côte d'Ivoire,
                        Mondialito Sports est devenue une référence incontournable du football
                        amateur et semi-professionnel dans la région.
                    </p>
                    <a wire:navigate href="{{ route('apropos') }}"
                        class="inline-flex items-center gap-2 text-sm font-semibold transition-all hover:gap-3 "
                        style="color: var(--bleu);">
                        Découvrir notre histoire
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5"
                            viewBox="0 0 24 24">
                            <path d="M5 12h14M12 5l7 7-7 7" />
                        </svg>
                    </a>
                </div>

                {{-- Chiffres --}}
                <div class="grid grid-cols-2 gap-4">
                    @foreach ([['9', 'Éditions', 'du Mondialito'], ['200+', 'Équipes', 'ayant participé'], ['2015', 'Année de création', 'de l\'organisation'], ['CI', 'Côte d\'Ivoire', 'pays d\'origine']] as [$num, $label, $sublabel])
                        <div class="rounded-2xl p-6 text-center"
                            style="background: #ffffff;box-shadow:0 2px 10px rgba(220, 220, 220, 0.593)">
                            <p class="font-display text-4xl tracking-wider mb-1" style="color: var(--navy);">
                                {{ $num }}</p>
                            <p class="text-sm font-semibold text-gray-800">{{ $label }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $sublabel }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>


    {{-- ═══════════════════════════════════════════
         5. CTA INSCRIPTION — appel à l'action final
    ═══════════════════════════════════════════ --}}
    <section class="py-16" style="background: var(--navy);">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center items-center">

            <div class="flex justify-center items-center gap-3 mb-6">
                <!-- SVG en rotation -->
                <img src="{{ asset('element_graphique/icon1.svg') }}"
                    class="w-16 h-16 animate-[spin_6s_linear_infinite]" alt="icone">
                <h2 class="font-display text-4xl sm:text-5xl tracking-wide text-white mb-3">
                    La 9e Edition du Mondialito
                </h2>
            </div>


            <p class="text-white text-base sm:text-lg max-w-xl mx-auto mb-8">
                Rendez-vous le <strong class="text-white">11 Juillet 2026</strong> sur le même terrain.
                Inscriptions ouvertes dès maintenant.
            </p>
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                {{-- Inscription en ligne : prochaine étape (paiement Wave). En attendant : formulaire de contact. --}}
                <a wire:navigate href="{{ route('contact') }}"
                    class="px-8 py-3 rounded-xl font-bold text-sm tracking-wide transition-all hover:scale-105"
                    style="background: var(--jaune); color: var(--navy);">
                    S'inscrire maintenant
                </a>
                {{-- {{ route('tournoi.accueil') }} --}}
                <a wire:navigate href="#"
                    class="px-8 py-3 rounded-xl font-semibold text-sm border text-white transition-all hover:bg-white/10"
                    style="border-color: rgba(255,255,255,0.4);">
                    Plus d'information
                </a>
            </div>
        </div>
    </section>

</div>
