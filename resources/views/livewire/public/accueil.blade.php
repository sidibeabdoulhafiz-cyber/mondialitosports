<div>
    {{-- ═══ 1. OUVERTURE ═══
         Avec des visuels du carrousel (gérés dans l'admin) : diaporama.
         Sans visuel : bandeau de marque. Dans les deux cas, le match du moment est mis en avant. --}}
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

    @if ($carousels->isEmpty() || $matchDuMoment)
        <section class="relative overflow-hidden bg-ms-navy text-white">
            <img src="{{ asset('images/logo-blanc.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -right-24 -bottom-10 w-[520px] max-w-none opacity-[0.06] sm:-right-10">
            <div class="relative mx-auto grid max-w-6xl items-center gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-[1fr_440px]">
                <div>
                    @if ($carousels->isEmpty())
                        <h1 class="ms-titre text-[clamp(2.9rem,9vw,5.6rem)]">L’excellence au cœur de vos événements sportifs</h1>
                        <p class="mt-4 max-w-xl text-lg text-white/80">
                            Mondialito Sports organise et fait vivre les tournois de football de Toumodi : calendrier, résultats en direct, classements et phases finales, au même endroit.
                        </p>
                    @else
                        <h2 class="ms-titre text-5xl">{{ $enCours?->nom }}</h2>
                        <p class="mt-3 max-w-xl text-white/80">Suivez chaque match, chaque but et la course au titre.</p>
                    @endif
                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ route('tournoi.accueil') }}" wire:navigate class="ms-focus inline-flex rounded-full bg-ms-jaune px-6 py-3 font-bold text-ms-navy hover:brightness-95">
                            {{ $enCours ? 'Suivre le tournoi' : 'Voir le tournoi' }}
                        </a>
                        <a href="{{ route('contact') }}" wire:navigate class="ms-focus inline-flex rounded-full px-6 py-3 font-semibold text-white ring-1 ring-white/35 hover:bg-white/10">
                            Organiser un tournoi avec nous
                        </a>
                    </div>
                </div>

                @if ($matchDuMoment)
                    <a href="{{ route('tournoi.accueil') }}" wire:navigate class="ms-focus block rounded-2xl transition hover:-translate-y-0.5" aria-label="Voir le tournoi en direct">
                        <x-ms.tableau-affichage :match="$matchDuMoment" :titre="$enCours->nom" class="bg-white/[0.07] ring-1 ring-white/15" />
                    </a>
                @endif
            </div>
        </section>
    @endif

    {{-- ═══ 2. ACTUALITÉS ═══ --}}
    @if ($actualites->isNotEmpty())
        @php $une = $actualites->first(); @endphp
        <section class="bg-white py-14 sm:py-20" aria-labelledby="titre-actus">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="mb-6 flex items-baseline justify-between gap-4">
                    <h2 id="titre-actus" class="ms-titre text-4xl sm:text-5xl">Actualités</h2>
                    <a href="{{ route('actualites') }}" wire:navigate class="ms-lien text-sm">Toutes les actualités</a>
                </div>
                <div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
                    <a href="{{ route('actualites.show', $une->slug) }}" wire:navigate class="ms-focus group block overflow-hidden rounded-2xl bg-ms-fond">
                        <div class="aspect-[16/9] overflow-hidden bg-ms-ciel">
                            @if ($une->image)
                                <img src="{{ asset('storage/'.$une->image) }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-[1.03]">
                            @else
                                <div class="grid size-full place-items-center"><img src="{{ asset('images/logo-noir.png') }}" alt="" class="w-40 opacity-20"></div>
                            @endif
                        </div>
                        <div class="p-5">
                            @if ($une->categorie)<p class="text-sm font-semibold text-ms-bleu">{{ $une->categorie }}</p>@endif
                            <h3 class="mt-1 text-xl font-bold leading-snug group-hover:underline">{{ $une->titre }}</h3>
                            <p class="mt-2 text-sm text-ms-gris">{{ $une->published_at?->translatedFormat('j F Y') }}</p>
                        </div>
                    </a>
                    <ul class="divide-y divide-ms-ligne">
                        @foreach ($actualites->skip(1) as $a)
                            <li>
                                <a href="{{ route('actualites.show', $a->slug) }}" wire:navigate class="ms-focus group flex gap-4 py-4 first:pt-0">
                                    <div class="size-20 shrink-0 overflow-hidden rounded-xl bg-ms-ciel">
                                        @if ($a->image)<img src="{{ asset('storage/'.$a->image) }}" alt="" loading="lazy" class="size-full object-cover">@endif
                                    </div>
                                    <div class="min-w-0">
                                        @if ($a->categorie)<p class="text-xs font-semibold text-ms-bleu">{{ $a->categorie }}</p>@endif
                                        <h3 class="line-clamp-2 font-semibold leading-snug group-hover:underline">{{ $a->titre }}</h3>
                                        <p class="mt-1 text-xs text-ms-gris">{{ $a->published_at?->translatedFormat('j F Y') }}</p>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>
    @endif

    {{-- ═══ 3. TOURNOIS ═══ --}}
    @if ($tournois->isNotEmpty())
        <section class="py-14 sm:py-20" aria-labelledby="titre-tournois">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <h2 id="titre-tournois" class="ms-titre text-4xl sm:text-5xl">Nos tournois</h2>
                <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($tournois as $t)
                        @php $st = $t->statut?->value; @endphp
                        <article class="ms-carte flex flex-col overflow-hidden">
                            <div class="relative aspect-[16/9] bg-ms-navy">
                                @if ($t->photo_couverture || $t->logo)
                                    <img src="{{ asset('storage/'.($t->photo_couverture ?: $t->logo)) }}" alt="" loading="lazy" class="size-full object-cover">
                                @else
                                    <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="absolute inset-0 m-auto w-1/2 opacity-90">
                                @endif
                                <span class="absolute left-3 top-3 rounded-full px-2.5 py-1 text-xs font-bold {{ $st === 'en_cours' ? 'bg-ms-jaune text-ms-navy' : ($st === 'ouvert' ? 'bg-white text-ms-bleu' : 'bg-white/90 text-ms-gris') }}">
                                    {{ $st === 'en_cours' ? 'En cours' : ($st === 'ouvert' ? 'Inscriptions ouvertes' : 'Terminé') }}
                                </span>
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <h3 class="ms-titre text-3xl">{{ $t->nom }}</h3>
                                <p class="mt-1 text-sm text-ms-gris">
                                    {{ $t->ville?->nom ?? 'Toumodi' }}
                                    @if ($t->date_debut) — {{ $t->date_debut->translatedFormat('j M') }}@if ($t->date_fin) au {{ $t->date_fin->translatedFormat('j M Y') }}@endif @endif
                                </p>
                                @if ($t->description)<p class="mt-3 line-clamp-3 text-sm leading-relaxed">{{ $t->description }}</p>@endif
                                <p class="mt-3 text-sm font-semibold">{{ $t->equipes_count }} équipes</p>
                                <div class="mt-auto pt-5">
                                    <a href="{{ $st === 'ouvert' ? route('contact') : route('tournoi.accueil') }}" wire:navigate
                                        class="ms-focus inline-flex rounded-full bg-ms-navy px-5 py-2.5 text-sm font-semibold text-white hover:bg-ms-bleu">
                                        {{ $st === 'en_cours' ? 'Suivre en direct' : ($st === 'ouvert' ? 'Inscrire une équipe' : 'Voir les résultats') }}
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══ 4. CE QUE NOUS FAISONS ═══ (textes des affiches Mondialito) --}}
    <section class="bg-white py-14 sm:py-20" aria-labelledby="titre-services">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-[1fr_1.2fr] lg:items-center">
            <div>
                <h2 id="titre-services" class="ms-titre text-4xl sm:text-5xl">Votre tournoi, de l’idée au coup de sifflet final</h2>
                <p class="mt-4 max-w-md text-ms-gris">Promoteurs, associations, entreprises : confiez-nous l’organisation, nous nous occupons du terrain et de la plateforme.</p>
                <a href="{{ route('contact') }}" wire:navigate class="ms-focus mt-6 inline-flex rounded-full bg-ms-bleu px-6 py-3 font-semibold text-white hover:bg-ms-navy">Parler de votre projet</a>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-2xl bg-ms-fond p-6">
                    <h3 class="text-lg font-bold">Organisation et accompagnement</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ms-gris">Conception sur mesure, logistique, encadrement et gestion de projets sportifs.</p>
                </div>
                <div class="rounded-2xl bg-ms-fond p-6">
                    <h3 class="text-lg font-bold">Création et gestion de tournois</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ms-gris">Compétitions clés en main, animation, arbitrage et tournois de tous niveaux.</p>
                </div>
                <div class="rounded-2xl bg-ms-fond p-6 sm:col-span-2">
                    <h3 class="text-lg font-bold">Le tournoi en ligne, en direct</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ms-gris">Calendrier, scores, classements et tableau final mis à jour pendant la compétition, à partager en un geste sur WhatsApp et Facebook.</p>
                </div>
            </div>
        </div>
    </section>
</div>
