<div>
    {{-- ═══ 1. OUVERTURE ═══
         Avec des visuels du carrousel (gérés dans l'admin) : diaporama. Sinon : bandeau de marque.
         Le message porte sur la promotion du sport ; à côté, l'article à la une. --}}
    @if ($carousels->isNotEmpty())
        <section x-data="{ i: 0, n: {{ $carousels->count() }}, t: null,
                start() { if (this.n > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) this.t = setInterval(() => this.i = (this.i + 1) % this.n, 6000) },
                stop() { clearInterval(this.t) } }"
            x-init="start()" x-on:mouseenter="stop()" x-on:mouseleave="start()"
            class="relative h-[min(72svh,620px)] min-h-[420px] overflow-hidden bg-ms-navy" aria-roledescription="carrousel" aria-label="À la une">
            @foreach ($carousels as $k => $slide)
                <div x-show="i === {{ $k }}" @if ($k > 0) x-cloak @endif
                    x-transition:enter="transition-opacity duration-700" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    class="absolute inset-0" role="group" aria-roledescription="diapositive" aria-label="{{ $k + 1 }} sur {{ $carousels->count() }}">
                    <img src="{{ asset('storage/'.$slide->image) }}" alt="" class="size-full object-cover" @if ($k === 0) fetchpriority="high" @else loading="lazy" @endif>
                    <div class="absolute inset-0 bg-gradient-to-t from-ms-navy via-ms-navy/55 to-ms-navy/10 sm:bg-gradient-to-r sm:from-ms-navy/90 sm:via-ms-navy/45 sm:to-transparent"></div>
                    <div class="absolute inset-0 flex items-end sm:items-center">
                        <div class="mx-auto w-full max-w-6xl px-4 pb-14 sm:px-6 sm:pb-0">
                            <div class="max-w-xl text-white">
                                @if ($slide->titre)<h1 class="ms-titre text-5xl sm:text-7xl">{{ $slide->titre }}</h1>@endif
                                @if ($slide->sous_titre)<p class="mt-3 text-lg text-white/85">{{ $slide->sous_titre }}</p>@endif
                                @if ($slide->chemin)
                                    <a href="{{ $slide->chemin }}" class="ms-focus mt-6 inline-flex rounded-full bg-ms-jaune px-6 py-3 font-bold text-ms-navy hover:brightness-95">En savoir plus</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
            @if ($carousels->count() > 1)
                <div class="absolute inset-x-0 bottom-5 flex justify-center gap-2">
                    @foreach ($carousels as $k => $_)
                        <button type="button" x-on:click="i = {{ $k }}; stop()" class="h-1.5 rounded-full transition-all" :class="i === {{ $k }} ? 'w-8 bg-ms-jaune' : 'w-3 bg-white/50'" aria-label="Diapositive {{ $k + 1 }}"></button>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if ($carousels->isEmpty())
        @php $une = $actualites->first(); @endphp
        <section class="relative overflow-hidden bg-ms-navy text-white">
            <img src="{{ asset('images/logo-blanc.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -right-24 -bottom-10 w-[520px] max-w-none opacity-[0.06] sm:-right-10">
            <div class="relative mx-auto grid max-w-6xl items-center gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-[1fr_420px]">
                <div>
                    <h1 class="ms-titre text-[clamp(2.9rem,9vw,5.6rem)]">L’excellence au cœur de vos événements sportifs</h1>
                    <p class="mt-4 max-w-xl text-lg text-white/80">
                        Mondialito Sports fait la promotion du sport en Côte d’Ivoire : actualités, mise en valeur des talents,
                        accompagnement des projets sportifs et organisation de compétitions.
                    </p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ route('actualites') }}" wire:navigate class="ms-focus inline-flex rounded-full bg-ms-jaune px-6 py-3 font-bold text-ms-navy hover:brightness-95">Lire les actualités</a>
                        <a href="#services" class="ms-focus inline-flex rounded-full px-6 py-3 font-semibold text-white ring-1 ring-white/35 hover:bg-white/10">Nos services</a>
                    </div>
                </div>

                @if ($une)
                    <a href="{{ route('actualites.show', $une->slug) }}" wire:navigate class="ms-focus group block overflow-hidden rounded-3xl bg-white text-ms-navy shadow-[0_20px_60px_-25px_rgba(0,0,0,.6)]">
                        <div class="aspect-[16/10] overflow-hidden bg-ms-ciel">
                            @if ($une->image)
                                <img src="{{ asset('storage/'.$une->image) }}" alt="" class="size-full object-cover transition duration-500 group-hover:scale-[1.03]" fetchpriority="high">
                            @else
                                <div class="grid size-full place-items-center"><img src="{{ asset('images/logo-noir.png') }}" alt="" class="w-40 opacity-20"></div>
                            @endif
                        </div>
                        <div class="p-5">
                            <p class="text-xs font-semibold text-ms-bleu">À la une{{ $une->categorie ? ' — '.$une->categorie : '' }}</p>
                            <h2 class="mt-1 text-xl font-bold leading-snug group-hover:underline">{{ $une->titre }}</h2>
                            <p class="mt-2 line-clamp-2 text-sm text-ms-gris">{{ $une->extrait }}</p>
                        </div>
                    </a>
                @endif
            </div>
        </section>
    @endif

    {{-- ═══ 2. ACTUALITÉS ═══ --}}
    @php $suite = $carousels->isEmpty() ? $actualites->skip(1) : $actualites; @endphp
    @if ($suite->isNotEmpty())
        <section class="bg-white py-14 sm:py-20" aria-labelledby="titre-actus">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="mb-6 flex items-baseline justify-between gap-4">
                    <h2 id="titre-actus" class="ms-titre text-4xl sm:text-5xl">Actualités</h2>
                    <a href="{{ route('actualites') }}" wire:navigate class="ms-lien text-sm">Toutes les actualités</a>
                </div>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($suite->take(4) as $a)
                        <a href="{{ route('actualites.show', $a->slug) }}" wire:navigate class="ms-focus group block">
                            <div class="aspect-[4/3] overflow-hidden rounded-2xl bg-ms-ciel">
                                @if ($a->image)
                                    <img src="{{ asset('storage/'.$a->image) }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-[1.03]">
                                @else
                                    <div class="grid size-full place-items-center"><img src="{{ asset('images/logo-noir.png') }}" alt="" class="w-1/3 opacity-20"></div>
                                @endif
                            </div>
                            @if ($a->categorie)<p class="mt-3 text-xs font-semibold text-ms-bleu">{{ $a->categorie }}</p>@endif
                            <h3 class="mt-1 line-clamp-2 font-semibold leading-snug group-hover:underline">{{ $a->titre }}</h3>
                            <p class="mt-1 text-xs text-ms-gris">{{ $a->published_at?->translatedFormat('j F Y') }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══ 3. FENÊTRE « TOURNOI ACTIF » ═══ (une activité parmi d'autres, pas le cœur du site) --}}
    @if ($enCours ?? $tournois->firstWhere('statut.value', 'ouvert'))
        <section class="bg-ms-fond py-14 sm:py-16" aria-label="Le tournoi en ce moment">
            <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 sm:px-6 lg:grid-cols-[1fr_440px]">
                <div>
                    <h2 class="ms-titre text-4xl sm:text-5xl">Le tournoi en ce moment</h2>
                    <p class="mt-3 max-w-md text-ms-gris">Scores en direct, classements et tableau final : suivez la compétition en cours et partagez-la en un geste.</p>
                    <a href="{{ route('tournois') }}" wire:navigate class="ms-lien mt-4 inline-block text-sm">Voir tous nos tournois</a>
                </div>
                <livewire:public.fenetre-tournoi />
            </div>
        </section>
    @endif

    {{-- ═══ 4. SERVICES ═══ (activités de Mondialito Sports, au-delà des tournois) --}}
    <section id="services" class="scroll-mt-20 bg-white py-14 sm:py-20" aria-labelledby="titre-services">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl">
                <h2 id="titre-services" class="ms-titre text-4xl sm:text-5xl">Ce que fait Mondialito Sports</h2>
                <p class="mt-3 text-ms-gris">Une structure dédiée à la promotion du sport et à la valorisation des jeunes talents en Côte d’Ivoire. Promoteurs, associations, entreprises : nous mettons notre savoir-faire au service de vos projets sportifs.</p>
            </div>
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Promotion du sport', 'Actualités, couverture des événements, mise en avant des athlètes, des clubs et des compétitions sur nos réseaux et sur ce site.'],
                    ['Documents de tournoi', 'Rédaction du règlement, du cahier des charges, des fiches d’inscription et de toute la documentation pour un tournoi bien cadré.'],
                    ['Organisation et accompagnement', 'Conception sur mesure, logistique, arbitrage, encadrement et gestion de projets sportifs, du lancement à la finale.'],
                    ['Tournoi en ligne', 'Calendrier, résultats en direct, classements, inscriptions et paiement en ligne pour votre compétition, à partager en un geste.'],
                ] as [$titre, $texte])
                    <div class="rounded-2xl bg-ms-fond p-6">
                        <h3 class="text-lg font-bold">{{ $titre }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ms-gris">{{ $texte }}</p>
                    </div>
                @endforeach
            </div>
            <a href="{{ route('contact') }}" wire:navigate class="ms-focus mt-8 inline-flex rounded-full bg-ms-bleu px-6 py-3 font-semibold text-white hover:bg-ms-navy">Parler de votre projet</a>
        </div>
    </section>
    {{-- ═══ 5. TOURNOIS ═══ (organisés ou accompagnés par Mondialito Sports) --}}
    @if ($tournois->isNotEmpty())
        <section class="py-14 sm:py-20" aria-labelledby="titre-tournois">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="mb-6 flex items-baseline justify-between gap-4">
                    <h2 id="titre-tournois" class="ms-titre text-4xl sm:text-5xl">Nos tournois</h2>
                    <a href="{{ route('tournois') }}" wire:navigate class="ms-lien text-sm">Tous les tournois</a>
                </div>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($tournois as $t)
                        <x-ms.carte-tournoi :t="$t" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Annonces : autres tournois et événements sportifs (gérées dans l'admin) --}}
    <x-ms.annonces emplacement="accueil" class="bg-ms-fond" />

</div>
