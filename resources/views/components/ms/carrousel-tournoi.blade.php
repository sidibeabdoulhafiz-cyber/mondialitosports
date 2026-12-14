{{--
    Carrousel de l'accueil du tournoi (diapositives de DiapoTournoi::pourAccueil) : cartes arrondies qui défilent au
    doigt, la suivante dépassant sur le côté ; défilement automatique, arrêté dès qu'on y touche.
--}}
@props(['diapos'])
@if ($diapos->isNotEmpty())
@php $n = $diapos->count(); @endphp
<section aria-roledescription="carrousel" aria-label="À la une du tournoi"
    x-data="{ i: 0, n: {{ $n }}, t: null,
        aller(k) { const el = this.$refs.piste.children[k]; if (el) this.$refs.piste.scrollTo({ left: el.offsetLeft - this.$refs.piste.offsetLeft - (this.$refs.piste.clientWidth - el.clientWidth) / 2, behavior: 'smooth' }) },
        suivre() { const p = this.$refs.piste, c = p.scrollLeft + p.clientWidth / 2; let best = 0, d = Infinity; [...p.children].forEach((el, k) => { const m = el.offsetLeft - p.offsetLeft + el.clientWidth / 2; if (Math.abs(m - c) < d) { d = Math.abs(m - c); best = k } }); this.i = best },
        start() { if (this.n > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) { this.stop(); this.t = setInterval(() => this.aller((this.i + 1) % this.n), 6000) } },
        stop() { clearInterval(this.t) } }"
    x-init="start()" x-on:mouseenter="stop()" x-on:mouseleave="start()" x-on:focusin="stop()" x-on:touchstart.passive="stop()">
    <div x-ref="piste" x-on:scroll.debounce.80ms="suivre()"
        class="flex snap-x snap-mandatory gap-3 overflow-x-auto scroll-smooth px-4 pb-1 [scrollbar-width:none] sm:gap-4 sm:px-6 [&::-webkit-scrollbar]:hidden">
        @foreach ($diapos as $k => $d)
            @php
                $m = $d['match'];
                $s = $m?->statut?->value ?? $m?->statut;
                $joue = $m && in_array($s, ['termine', 'encours'], true) && $m->score_domicile !== null;
                $couleur = ['En direct' => 'bg-ms-direct text-white', 'Résultat' => 'bg-white text-ms-navy', 'À venir' => 'bg-ms-jaune text-ms-navy'][$d['etiquette']] ?? 'bg-ms-jaune text-ms-navy';
            @endphp
            <article class="relative isolate w-[88%] shrink-0 snap-center overflow-hidden rounded-3xl bg-ms-navy text-white ring-1 ring-white/10 shadow-[0_18px_40px_-20px_rgba(0,0,0,.6)] sm:w-[78%] lg:w-[64%] {{ $n === 1 ? 'mx-auto !w-full max-w-6xl' : '' }}"
                role="group" aria-roledescription="diapositive" aria-label="{{ $k + 1 }} sur {{ $n }}">
                <div class="relative flex min-h-[19rem] flex-col justify-end pt-16 sm:min-h-[22rem] lg:min-h-[25rem]">
                    @if ($d['image'])
                        <img src="{{ $d['image'] }}" alt="" class="absolute inset-0 -z-20 size-full object-cover" @if ($k === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                    @else
                        <div class="absolute inset-0 -z-20 bg-[radial-gradient(120%_120%_at_100%_0%,#0C00FF_0%,#000A67_62%)]" aria-hidden="true">
                            <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="absolute -right-[8%] top-1/2 w-[62%] -translate-y-1/2 opacity-[.07]">
                        </div>
                    @endif
                    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ms-navy via-ms-navy/55 to-ms-navy/0" aria-hidden="true"></div>

                    <span class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wide sm:left-6 sm:top-6 {{ $couleur }}">
                        @if ($s === 'encours')<span class="size-1.5 animate-pulse rounded-full bg-white" aria-hidden="true"></span>@endif
                        {{ $d['etiquette'] }}
                    </span>

                    <div class="p-4 sm:p-6 lg:p-8">
                        @if ($m)
                            {{-- Face-à-face : écusson et nom de chaque équipe, le score (ou l'heure) au centre --}}
                            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 text-center sm:gap-4">
                                <div class="flex min-w-0 flex-col items-center {{ $joue ? 'gap-2' : 'gap-1.5' }}">
                                    <x-ms.equipe-logo :equipe="$m->equipeDomicile" :taille="$joue ? 'xl' : 'lg'" class="{{ $joue ? 'ring-4' : 'ring-2' }} ring-white/15" />
                                    <p class="line-clamp-2 font-bold uppercase leading-tight tracking-wide {{ $joue ? 'text-xs sm:text-sm' : 'text-[11px] sm:text-xs' }}">{{ $m->equipeDomicile?->nom ?? 'À désigner' }}</p>
                                </div>
                                <div class="px-1">
                                    @if ($joue)
                                        <p class="ms-score text-5xl leading-none text-ms-jaune sm:text-6xl">{{ $m->score_domicile }}<span class="px-1 text-white/40">:</span>{{ $m->score_exterieur }}</p>
                                        @if ($tab = $m->texteTirsAuBut())<p class="mt-1 text-xs text-white/75">{{ $tab }}</p>@endif
                                    @elseif ($d['date'])
                                        <x-ms.symbole-vs :tournoi-id="$m->tournoi_id" taille="mx-auto mb-1 size-7" class="{{ \App\Models\ThemeTournoi::pourTournoi($m->tournoi_id)?->symbole_vs ? '' : 'hidden' }}" />
                                        <p class="ms-score text-3xl leading-none sm:text-4xl">{{ $d['date']->format('H:i') }}</p>
                                        <p class="mt-1.5 rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-ms-jaune">{{ ucfirst($d['date']->translatedFormat('D j M')) }}</p>
                                    @else
                                        <x-ms.symbole-vs :tournoi-id="$m->tournoi_id" taille="size-10" class="text-2xl" />
                                    @endif
                                </div>
                                <div class="flex min-w-0 flex-col items-center {{ $joue ? 'gap-2' : 'gap-1.5' }}">
                                    <x-ms.equipe-logo :equipe="$m->equipeExterieur" :taille="$joue ? 'xl' : 'lg'" class="{{ $joue ? 'ring-4' : 'ring-2' }} ring-white/15" />
                                    <p class="line-clamp-2 font-bold uppercase leading-tight tracking-wide {{ $joue ? 'text-xs sm:text-sm' : 'text-[11px] sm:text-xs' }}">{{ $m->equipeExterieur?->nom ?? 'À désigner' }}</p>
                                </div>
                            </div>
                        @else
                            <h2 class="ms-titre mt-3 line-clamp-2 text-[clamp(1.5rem,5.2vw,2.6rem)] leading-[1.05]">{{ $d['titre'] }}</h2>
                        @endif
                        @if ($m && $d['titre'] !== trim(($m->equipeDomicile?->nom ?? 'À désigner').' – '.($m->equipeExterieur?->nom ?? 'À désigner')))
                            <h2 class="ms-titre mt-4 line-clamp-2 text-center text-xl leading-tight sm:text-2xl">{{ $d['titre'] }}</h2>
                        @elseif ($m)
                            <h2 class="sr-only">{{ $d['titre'] }}</h2>
                        @endif
                        @if ($d['texte'])<p class="mt-2 line-clamp-1 text-sm text-white/75 sm:text-base {{ $m ? 'text-center' : '' }}">{{ $d['texte'] }}</p>@endif
                        @if ($d['lien'])
                            <div class="{{ $m ? 'flex justify-center' : '' }}">
                            <a href="{{ $d['lien'] }}" @if (str_starts_with($d['lien'], url('/'))) wire:navigate @endif
                                class="ms-focus mt-3 inline-flex min-h-10 items-center gap-2 rounded-full bg-white px-5 text-sm font-bold text-ms-navy transition hover:bg-ms-jaune sm:mt-4 sm:min-h-11">
                                {{ $d['bouton'] }}
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                                <span class="absolute inset-0" aria-hidden="true"></span>
                            </a>
                            </div>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    @if ($n > 1)
        <div class="mt-3 flex justify-center gap-1.5">
            @foreach ($diapos as $k => $_)
                <button type="button" x-on:click="aller({{ $k }}); start()" class="h-1.5 rounded-full transition-all"
                    x-bind:class="i === {{ $k }} ? 'w-7 bg-ms-navy' : 'w-2.5 bg-ms-ligne hover:bg-ms-gris/50'" aria-label="Diapositive {{ $k + 1 }}"></button>
            @endforeach
        </div>
    @endif
</section>
@endif
