<div>
    {{-- ═══ 1. À LA UNE : carrousel d'actualités ═══
         Les dernières actualités (tout le sport : Côte d'Ivoire, Ligue des champions, basket…),
         précédées des visuels du carrousel gérés dans l'admin. Glisser au doigt sur mobile. --}}
    @php
        $slides = collect();
        foreach ($carousels as $c) {
            $slides->push(['image' => $c->image ? asset('storage/'.$c->image) : null, 'etiquette' => null, 'titre' => $c->titre, 'texte' => $c->sous_titre, 'lien' => $c->chemin, 'bouton' => 'En savoir plus']);
        }
        foreach ($actualites->take(5) as $a) {
            $slides->push(['image' => $a->image ? asset('storage/'.$a->image) : null, 'etiquette' => $a->categorie ?: 'Actualité', 'titre' => $a->titre, 'texte' => $a->extrait, 'lien' => route('actualites.show', $a->slug), 'bouton' => 'Lire l’article']);
        }
    @endphp
    @if ($slides->isNotEmpty())
        <section x-data="{ i: 0, n: {{ $slides->count() }}, t: null, x0: null,
                start() { if (this.n > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) { this.stop(); this.t = setInterval(() => this.suivant(), 6500) } },
                stop() { clearInterval(this.t) },
                suivant() { this.i = (this.i + 1) % this.n }, precedent() { this.i = (this.i - 1 + this.n) % this.n } }"
            x-init="start()" x-on:mouseenter="stop()" x-on:mouseleave="start()" x-on:focusin="stop()"
            x-on:touchstart.passive="x0 = $event.touches[0].clientX; stop()"
            x-on:touchend="if (x0 !== null) { const d = $event.changedTouches[0].clientX - x0; if (Math.abs(d) > 40) { d < 0 ? suivant() : precedent() } x0 = null }"
            class="relative h-[min(74svh,600px)] min-h-[440px] overflow-hidden bg-ms-navy text-white" aria-roledescription="carrousel" aria-label="À la une">
            @foreach ($slides as $k => $sl)
                <div x-show="i === {{ $k }}" @if ($k > 0) x-cloak @endif
                    x-transition:enter="transition-opacity duration-700" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    class="absolute inset-0" role="group" aria-roledescription="diapositive" aria-label="{{ $k + 1 }} sur {{ $slides->count() }}">
                    @if ($sl['image'])
                        <img src="{{ $sl['image'] }}" alt="" class="size-full object-cover" @if ($k === 0) fetchpriority="high" @else loading="lazy" @endif>
                    @else
                        <div class="absolute inset-0 bg-gradient-to-br from-ms-bleu to-ms-navy" aria-hidden="true">
                            <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="absolute right-[-6%] top-1/2 w-[70%] max-w-[620px] -translate-y-1/2 opacity-10">
                        </div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-ms-navy via-ms-navy/60 to-ms-navy/0"></div>
                    <div class="absolute inset-x-0 bottom-0">
                        <div class="mx-auto max-w-6xl px-4 pb-16 sm:px-6 sm:pb-20">
                            <div class="max-w-2xl">
                                @if ($sl['etiquette'])<span class="inline-block rounded-full bg-ms-jaune px-3 py-1 text-xs font-bold text-ms-navy">{{ $sl['etiquette'] }}</span>@endif
                                @if ($sl['titre'])
                                    <h2 class="ms-titre mt-3 text-[clamp(2.4rem,7vw,4.6rem)]">
                                        @if ($sl['lien'])<a href="{{ $sl['lien'] }}" @if (str_starts_with($sl['lien'], url('/'))) wire:navigate @endif class="ms-focus hover:underline decoration-ms-jaune decoration-4 underline-offset-8">{{ $sl['titre'] }}</a>@else{{ $sl['titre'] }}@endif
                                    </h2>
                                @endif
                                @if ($sl['texte'])<p class="mt-3 line-clamp-2 max-w-xl text-white/85 sm:text-lg">{{ $sl['texte'] }}</p>@endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            @if ($slides->count() > 1)
                <div class="absolute inset-x-0 bottom-6">
                    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                        <div class="flex gap-2">
                            @foreach ($slides as $k => $_)
                                <button type="button" x-on:click="i = {{ $k }}; start()" class="h-1.5 rounded-full transition-all" :class="i === {{ $k }} ? 'w-8 bg-ms-jaune' : 'w-3 bg-white/45 hover:bg-white/70'" aria-label="Actualité {{ $k + 1 }}"></button>
                            @endforeach
                        </div>
                        <div class="hidden gap-2 sm:flex">
                            <button type="button" x-on:click="precedent(); start()" class="ms-focus grid size-10 place-items-center rounded-full ring-1 ring-white/35 hover:bg-white/10" aria-label="Actualité précédente">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
                            </button>
                            <button type="button" x-on:click="suivant(); start()" class="ms-focus grid size-10 place-items-center rounded-full ring-1 ring-white/35 hover:bg-white/10" aria-label="Actualité suivante">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </section>
    @endif

    {{-- Mondialito Sports en une phrase : ce que fait la structure --}}
    <section class="border-b border-ms-ligne bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-5 px-4 py-8 sm:px-6 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="ms-titre text-3xl sm:text-4xl">Mondialito Sports — l’excellence au cœur de vos événements sportifs</h1>
                <p class="mt-1 max-w-2xl text-ms-gris">Promotion du sport en Côte d’Ivoire, valorisation des talents, organisation et gestion de tournois.</p>
            </div>
            <div class="flex shrink-0 gap-3">
                <a href="#services" class="ms-focus inline-flex rounded-full bg-ms-navy px-5 py-2.5 text-sm font-semibold text-white hover:bg-ms-bleu">Nos services</a>
                <a href="{{ route('apropos') }}" wire:navigate class="ms-focus inline-flex rounded-full px-5 py-2.5 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-ms-fond">Qui sommes-nous</a>
            </div>
        </div>
    </section>

    {{-- ═══ 2. ACTUALITÉS ═══ --}}
    @php $suite = $actualites->slice(5); @endphp
    @if ($suite->isNotEmpty())
        <section class="bg-white py-14 sm:py-20" aria-labelledby="titre-actus">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="mb-6 flex items-baseline justify-between gap-4">
                    <h2 id="titre-actus" class="ms-titre text-4xl sm:text-5xl">Plus d’actualités</h2>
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
    @if ($enCours)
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
