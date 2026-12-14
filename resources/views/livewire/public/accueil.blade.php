<div>
    {{-- ═══ 1. À LA UNE : carrousel ═══
         Visuels du carrousel (admin) + actualités que l'administration a marquées « à la une ». --}}
    @php
        $slides = collect();
        foreach ($carousels as $c) {
            $slides->push(['image' => $c->image ? asset('storage/'.$c->image) : null, 'position' => '50% 30%', 'etiquette' => null, 'titre' => $c->titre, 'texte' => $c->sous_titre, 'lien' => $c->chemin, 'bouton' => 'En savoir plus']);
        }
        foreach ($aLaUne as $a) {
            $slides->push(['image' => $a->image ? asset('storage/'.$a->image) : null, 'position' => $a->position_image, 'etiquette' => $a->categorie ?: 'À la une', 'titre' => $a->titre, 'texte' => $a->extrait, 'lien' => route('actualites.show', $a->slug), 'bouton' => 'Lire l’article']);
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
            class="relative h-[min(78svh,640px)] min-h-[460px] overflow-hidden bg-ms-navy text-white" aria-roledescription="carrousel" aria-label="À la une">
            @foreach ($slides as $k => $sl)
                <div x-show="i === {{ $k }}" @if ($k > 0) x-cloak @endif
                    x-transition:enter="transition-opacity duration-700" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    class="absolute inset-0" role="group" aria-roledescription="diapositive" aria-label="{{ $k + 1 }} sur {{ $slides->count() }}">
                    @if ($sl['image'])
                        <img src="{{ $sl['image'] }}" alt="" style="object-position: {{ $sl['position'] }}" class="size-full object-cover" @if ($k === 0) fetchpriority="high" @else loading="lazy" @endif>
                    @else
                        <div class="absolute inset-0 bg-gradient-to-br from-ms-bleu to-ms-navy" aria-hidden="true">
                            <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="absolute right-[-6%] top-1/2 w-[70%] max-w-[620px] -translate-y-1/2 opacity-10">
                        </div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-ms-navy via-ms-navy/55 to-ms-navy/0"></div>
                    <div class="absolute inset-0 bg-gradient-to-r from-ms-navy/70 to-transparent" aria-hidden="true"></div>
                    <div class="absolute inset-x-0 bottom-0">
                        <div class="mx-auto max-w-6xl px-4 pb-24 sm:px-6 sm:pb-32">
                            <div class="max-w-2xl">
                                @if ($sl['etiquette'])<span class="inline-block rounded-full bg-ms-jaune px-3 py-1 text-xs font-bold text-ms-navy">{{ $sl['etiquette'] }}</span>@endif
                                @if ($sl['titre'])
                                    <h2 class="ms-titre mt-4 text-[clamp(2.4rem,7vw,5rem)] uppercase leading-[.95]">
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
                <div class="absolute inset-x-0 bottom-14 sm:bottom-16">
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

    {{-- Billets en vente, vote ouvert : mis en avant juste sous la une --}}
    {{-- Mondialito Sports en une phrase --}}
    <section class="relative z-10 px-4 sm:px-6 {{ $slides->isNotEmpty() ? '-mt-10 sm:-mt-12' : 'pt-6' }}">
        <div class="mx-auto flex max-w-6xl flex-col gap-5 rounded-3xl bg-white p-6 shadow-[0_24px_60px_-28px_rgba(0,10,103,.45)] ring-1 ring-ms-ligne sm:p-8 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="ms-titre text-[1.7rem] leading-tight sm:text-4xl">Mondialito Sports, le média qui fait vivre le sport</h1>
                <p class="mt-2 max-w-2xl text-ms-gris">L’actualité sportive en Côte d’Ivoire, en Afrique et dans le monde : compétitions, résultats, portraits et tout ce qui fait vivre le sport populaire.</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-3">
                <a href="{{ route('actualites') }}" wire:navigate class="ms-focus inline-flex min-h-12 items-center gap-2 rounded-full bg-ms-bleu px-6 text-sm font-bold text-white shadow-[0_10px_24px_-12px_rgba(12,0,255,.8)] transition hover:bg-ms-navy">
                    Toute l’actualité
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </a>
                <a href="{{ route('apropos') }}" wire:navigate class="ms-focus inline-flex min-h-12 items-center rounded-full px-6 text-sm font-bold ring-1 ring-ms-ligne transition hover:bg-ms-fond">Qui sommes-nous</a>
            </div>
        </div>
    </section>

    {{-- Billets en vente, vote ouvert : mis en avant juste sous la présentation --}}
    <div class="px-4 pt-6 sm:px-6"><x-ms.a-vendre class="mx-auto max-w-6xl" /></div>

    {{-- ═══ 2. ACTUALITÉS ═══ Le cœur du média : toujours affichée, juste après la présentation. --}}
    @php
        $une = $actualites->first();
        $aCote = $actualites->slice(1, 3);
        $suite = $actualites->slice(4, 4);
    @endphp
    <section class="py-12 sm:py-20" aria-labelledby="titre-actus">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mb-8 flex items-end justify-between gap-4">
                <h2 id="titre-actus" class="ms-titre text-3xl uppercase sm:text-5xl">L’actualité</h2>
                @if ($une)<a href="{{ route('actualites') }}" wire:navigate class="ms-lien text-sm">Toutes les actualités</a>@endif
            </div>

            @if ($une)
                <div class="grid grid-cols-1 gap-8 lg:grid-cols-[1.4fr_1fr]">
                    {{-- Article principal --}}
                    <a href="{{ route('actualites.show', $une->slug) }}" wire:navigate class="ms-focus group relative block min-h-[420px] overflow-hidden rounded-3xl bg-ms-navy text-white shadow-[0_24px_60px_-30px_rgba(0,10,103,.6)] sm:min-h-[480px]">
                        @if ($une->image)
                            <img src="{{ asset('storage/'.$une->image) }}" alt="" style="object-position: {{ $une->position_image }}" decoding="async" width="800" height="450" class="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-[1.04] motion-reduce:transition-none">
                        @else
                            <div class="absolute inset-0 grid place-items-center bg-gradient-to-br from-ms-bleu to-ms-navy"><img src="{{ asset('images/logo-blanc.png') }}" alt="" class="w-1/3 opacity-15"></div>
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-ms-navy via-ms-navy/50 to-transparent" aria-hidden="true"></div>
                        <div class="absolute inset-x-0 bottom-0 p-6 sm:p-8">
                            <p class="flex flex-wrap items-center gap-2 text-sm text-white/80">
                                @if ($une->categorie)<span class="rounded-full bg-ms-jaune px-3 py-1 text-xs font-bold text-ms-navy">{{ $une->categorie }}</span>@endif
                                <time datetime="{{ $une->published_at?->toDateString() }}">{{ $une->published_at?->translatedFormat('j F Y') }}</time>
                            </p>
                            <h3 class="ms-titre mt-3 text-2xl decoration-ms-jaune decoration-[3px] underline-offset-[6px] group-hover:underline sm:text-4xl">{{ $une->titre }}</h3>
                            <p class="mt-2 line-clamp-2 max-w-xl text-white/80">{{ $une->extrait }}</p>
                        </div>
                    </a>

                    {{-- Trois suivants, en liste --}}
                    @if ($aCote->isNotEmpty())
                        <ul class="grid content-start gap-3">
                            @foreach ($aCote as $a)
                                <li>
                                    <a href="{{ route('actualites.show', $a->slug) }}" wire:navigate class="ms-focus group flex gap-4 rounded-2xl bg-white p-3 ring-1 ring-ms-ligne transition hover:-translate-y-0.5 hover:shadow-[0_16px_32px_-20px_rgba(0,10,103,.45)] hover:ring-ms-bleu/30">
                                        <div class="aspect-square w-24 shrink-0 overflow-hidden rounded-xl bg-ms-ciel sm:w-28">
                                            @if ($a->image)
                                                <img src="{{ asset('storage/'.$a->image) }}" alt="" style="object-position: {{ $a->position_image }}" loading="lazy" decoding="async" width="224" height="168" class="size-full object-cover">
                                            @else
                                                <div class="grid size-full place-items-center"><img src="{{ asset('images/logo-noir.png') }}" alt="" class="w-1/2 opacity-20"></div>
                                            @endif
                                        </div>
                                        <div class="min-w-0 self-center">
                                            <p class="text-xs text-ms-gris">@if ($a->categorie)<span class="font-bold text-ms-bleu">{{ $a->categorie }}</span> · @endif{{ $a->published_at?->translatedFormat('j M Y') }}</p>
                                            <h3 class="mt-1 line-clamp-3 text-[1.05rem] font-bold leading-snug group-hover:text-ms-bleu">{{ $a->titre }}</h3>
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- Plus d'articles --}}
                @if ($suite->isNotEmpty())
                    <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($suite as $a)
                            <a href="{{ route('actualites.show', $a->slug) }}" wire:navigate class="ms-focus group block overflow-hidden rounded-2xl bg-white ring-1 ring-ms-ligne transition hover:-translate-y-0.5 hover:shadow-[0_16px_32px_-20px_rgba(0,10,103,.45)]">
                                <div class="aspect-[16/10] overflow-hidden bg-ms-ciel">
                                    @if ($a->image)
                                        <img src="{{ asset('storage/'.$a->image) }}" alt="" style="object-position: {{ $a->position_image }}" loading="lazy" decoding="async" width="400" height="250" class="size-full object-cover transition duration-500 group-hover:scale-[1.04] motion-reduce:transition-none">
                                    @else
                                        <div class="grid size-full place-items-center"><img src="{{ asset('images/logo-noir.png') }}" alt="" class="w-1/3 opacity-20"></div>
                                    @endif
                                </div>
                                <div class="p-4">
                                    <p class="text-xs text-ms-gris">@if ($a->categorie)<span class="font-bold text-ms-bleu">{{ $a->categorie }}</span> · @endif{{ $a->published_at?->translatedFormat('j M Y') }}</p>
                                    <h3 class="mt-1 line-clamp-3 font-bold leading-snug group-hover:text-ms-bleu">{{ $a->titre }}</h3>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
                @if (config('mondialito.push.cle_publique'))
                    <div class="mt-10 flex flex-col gap-3 rounded-2xl bg-white px-5 py-4 ring-1 ring-ms-ligne sm:flex-row sm:items-center sm:justify-between">
                        <p class="font-semibold">Soyez prévenu dès qu’un article est publié.</p>
                        <x-ms.alertes />
                    </div>
                @endif
            @else
                {{-- Aucun article publié pour l'instant --}}
                <div class="rounded-3xl bg-white px-6 py-10 text-center ring-1 ring-ms-ligne">
                    <p class="text-lg font-semibold">Les premières actualités arrivent bientôt.</p>
                    @if (config('mondialito.push.cle_publique'))<p class="mt-1 text-ms-gris">Activez les alertes pour être prévenu du premier article.</p>@endif
                    <x-ms.alertes class="mt-4 flex flex-col items-center" />
                    @auth
                        @if (auth()->user()->estAdmin())
                            <a href="{{ url('/admin/actualites/create') }}" class="ms-focus mt-5 inline-flex rounded-full bg-ms-bleu px-5 py-2.5 text-sm font-semibold text-white hover:bg-ms-navy">Publier un article</a>
                        @endif
                    @endauth
                </div>
            @endif
        </div>
    </section>

    {{-- ═══ 3. TOURNOI DU MOMENT ═══ (seulement s'il y a un tournoi en cours ou aux inscriptions ouvertes) --}}
    @if ($actif)
        @include('livewire.public.partials.promo-tournoi', ['t' => $actif])
    @endif

    {{-- ═══ 4. L'ÉCOSYSTÈME ═══ --}}
    <section id="services" class="scroll-mt-20 bg-white py-12 sm:py-20" aria-labelledby="titre-services">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl">
                <h2 id="titre-services" class="ms-titre text-3xl uppercase sm:text-5xl">Plus qu’un média</h2>
                <p class="mt-3 text-ms-gris">Informer, couvrir, valoriser et promouvoir : Mondialito Sports accompagne les sportifs, les clubs, les organisateurs et les partenaires qui font vivre le sport.</p>
            </div>
            <div class="mt-6 grid grid-cols-1 gap-3 sm:mt-10 sm:grid-cols-2 sm:gap-5 lg:grid-cols-3">
                @foreach ([
                    ['Média sportif', 'Site d’information, réseaux sociaux, vidéos, reportages et interviews : l’actualité de toutes les disciplines.',
                        'M4 11a9 9 0 0 1 9 9M4 4a16 16 0 0 1 16 16M5 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z'],
                    ['Couverture d’événements', 'Couverture médiatique des compétitions organisées par les clubs, associations et promoteurs.',
                        'M4 8h3l2-3h6l2 3h3v11H4V8Zm8 9a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z'],
                    ['Production audiovisuelle', 'Interviews, émissions, reportages et contenus sportifs pour le web et les réseaux.',
                        'M3 7h12v10H3zM15 10l6-3v10l-6-3'],
                    ['Promotion sportive', 'Visibilité des clubs, des sportifs, des sportives et des compétitions auprès du public et des partenaires.',
                        'M3 10v4h3l7 5V5L6 10H3Zm14-2a5 5 0 0 1 0 8m2-11a9 9 0 0 1 0 14'],
                    ['Organisation de compétitions', 'Nos propres événements (Mondialito, KO Mondialito, Veteran Ligue) et l’accompagnement de vos tournois.',
                        'M7 4h10v3a5 5 0 0 1-10 0V4Zm5 8v4m-4 4h8M7 6H4v1a3 3 0 0 0 3 3m10-4h3v1a3 3 0 0 1-3 3'],
                    ['Sport business', 'Partenariats, sponsoring et mise en relation entre entreprises et acteurs du sport.',
                        'M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 7h18v12H3zM3 12h18m-9-1v2'],
                ] as $i => [$titre, $texte, $icone])
                    <article class="group relative flex items-start gap-4 overflow-hidden rounded-2xl bg-ms-fond p-4 ring-1 ring-ms-ligne transition duration-300 sm:block sm:rounded-3xl sm:p-7 sm:hover:-translate-y-1 sm:hover:shadow-[0_18px_40px_-20px_rgba(0,10,103,.35)] sm:hover:ring-ms-bleu/30">
                        <span class="relative grid size-12 shrink-0 place-items-center rounded-2xl bg-ms-navy text-ms-jaune shadow-[0_10px_20px_-10px_rgba(0,10,103,.7)] transition duration-300 sm:size-14 sm:group-hover:rotate-[-6deg] sm:group-hover:bg-ms-bleu" aria-hidden="true">
                            <svg class="size-6 sm:size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icone }}"/></svg>
                        </span>
                        <div class="relative min-w-0">
                            <h3 class="text-base font-bold sm:mt-5 sm:text-lg">{{ $titre }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-ms-gris sm:mt-2">{{ $texte }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="relative mt-8 flex flex-col items-stretch gap-4 overflow-hidden rounded-3xl bg-gradient-to-br from-ms-bleu to-ms-navy p-6 text-white sm:mt-10 sm:flex-row sm:items-center sm:justify-between sm:p-10">
                <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="pointer-events-none absolute -right-6 top-1/2 hidden w-64 -translate-y-1/2 opacity-10 sm:block" aria-hidden="true">
                <div>
                    <p class="ms-titre relative text-2xl sm:text-3xl">Un tournoi, un club, un projet sportif ?</p>
                    <p class="relative mt-1 text-white/80">Couverture, visibilité, organisation ou partenariat : parlons-en.</p>
                </div>
                <a href="{{ route('contact') }}" wire:navigate class="ms-focus relative inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-full bg-ms-jaune px-7 font-bold text-ms-navy transition hover:brightness-95">
                    Parler de votre projet
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </a>
            </div>
        </div>
    </section>

    {{-- ═══ 5. NOS COMPÉTITIONS ═══ (compétitions propres à Mondialito Sports, épinglées dans l'administration) --}}
    @if ($competitions->isNotEmpty())
        <section class="py-12 sm:py-20" aria-labelledby="titre-tournois">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="mb-8 flex items-end justify-between gap-4">
                    <h2 id="titre-tournois" class="ms-titre text-3xl uppercase sm:text-5xl">Nos compétitions</h2>
                    <a href="{{ route('tournois') }}" wire:navigate class="ms-lien text-sm">Tous les tournois</a>
                </div>
                <div class="ms-defile -mx-4 flex snap-x snap-mandatory scroll-pl-4 gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-5 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-3">
                    @foreach ($competitions as $t)
                        <x-ms.carte-tournoi :t="$t" class="w-[82%] shrink-0 snap-start sm:w-auto" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Annonces : autres tournois et événements sportifs (gérées dans l'admin) --}}
    <x-ms.annonces emplacement="accueil" class="bg-white" />

</div>
