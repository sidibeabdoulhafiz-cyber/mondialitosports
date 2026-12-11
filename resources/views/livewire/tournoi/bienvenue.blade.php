<div>{{-- Racine unique exigée par Livewire --}}
@if (! $tournoi)
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        <div class="ms-carte px-6 py-16 text-center">
            <h1 class="ms-titre text-3xl">Aucun tournoi en cours</h1>
            <p class="mt-2 text-ms-gris">Le prochain tournoi Mondialito sera annoncé ici et dans nos actualités.</p>
            <a href="{{ route('actualites') }}" wire:navigate class="ms-lien mt-4 inline-block">Voir les actualités</a>
        </div>
    </div>
@else
@php
    $theme = $tournoi->theme;
    $statut = $tournoi->statut?->value;
    $pastille = ['ouvert' => ['Inscriptions ouvertes', 'bg-ms-jaune text-ms-navy'], 'en_cours' => ['En cours', 'bg-white text-ms-navy'], 'termine' => ['Terminé', 'bg-white/15 text-white']][$statut] ?? null;
    $dates = $tournoi->date_debut ? $tournoi->date_debut->translatedFormat('j M').($tournoi->date_fin ? ' – '.$tournoi->date_fin->translatedFormat('j M Y') : '') : null;
    // Raccourcis en tuiles (comme des rayons) : les rubriques les plus utiles du tournoi
    $tuiles = array_values(array_filter([
        ['Matchs', route('tournois.matchs', $tournoi)],
        ['Classements', route('tournois.classements', $tournoi)],
        ['Phase finale', route('tournois.phase-finale', $tournoi)],
        $offres->isNotEmpty() ? ['Billetterie', route('tournois.billets', $tournoi)] : null,
        $votes->isNotEmpty() ? ['Votes', route('tournois.votes', $tournoi)] : null,
        ['Équipes', route('tournois.equipes', $tournoi)],
        ['Statistiques', route('tournois.statistiques', $tournoi)],
        ['Comment se joue', route('tournois.schema', $tournoi)],
    ]));
    $resultats = $derniersResultats;
    $aVenir = $enDirect ? collect([$enDirect])->concat($prochainsMatchs)->take(4) : $prochainsMatchs;
@endphp

{{-- ═══ Haut de page bleu nuit (comme une application de football) : le tournoi, puis le carrousel posé à cheval ═══ --}}
<section class="relative isolate">
    <div class="absolute inset-x-0 top-0 -z-10 h-[calc(100%-4.5rem)] overflow-hidden bg-ms-navy bg-[radial-gradient(90%_120%_at_50%_0%,#0C00FF_0%,#000A67_65%)]" aria-hidden="true">
        {{-- Thème de l'édition : décors d'angle et élément qui tourne (Compétition › Thèmes des éditions) --}}
        @if ($theme?->decor_gauche)<img src="{{ $theme->url('decor_gauche') }}" alt="" class="absolute -left-4 -top-4 w-28 max-w-[30%] sm:w-44 lg:w-56">@endif
        @if ($theme?->decor_droite)<img src="{{ $theme->url('decor_droite') }}" alt="" class="absolute -right-4 -top-4 w-28 max-w-[30%] sm:w-44 lg:w-56">@endif
        @if ($theme?->element_tournant)
            <img src="{{ $theme->url('element_tournant') }}" alt="" class="absolute -right-10 top-6 w-32 opacity-60 motion-safe:animate-[spin_24s_linear_infinite] sm:-right-6 sm:w-44 lg:right-[8%] lg:w-52">
        @endif
    </div>
{{-- ═══ En-tête : le tournoi en une ligne (le logo et le nom sont aussi dans la barre du haut) ═══ --}}
<div class="mx-auto max-w-6xl px-4 pb-5 pt-5 text-center sm:px-6 sm:pt-7">
    <h1 class="ms-titre text-[clamp(1.7rem,6vw,3rem)] leading-[1.02] text-white [overflow-wrap:anywhere]">{{ $tournoi->nom }}</h1>
    <p class="mt-2 flex flex-wrap items-center justify-center gap-x-2 gap-y-1 text-sm text-white/70">
        @if ($pastille)<span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $pastille[1] }}">{{ $pastille[0] }}</span>@endif
        @if ($dates)<span class="font-semibold text-ms-jaune">{{ $dates }}</span>@endif
        <span>{{ $tournoi->ville?->nom ?? 'Toumodi' }}</span>
        <span aria-hidden="true">·</span><span>{{ $tournoi->equipes_count }} équipes</span>
        <span aria-hidden="true">·</span><span>{{ $tournoi->fixtures_count }} matchs</span>
    </p>
    <x-ms.date-changee :info="$tournoi->changementDate()" compact class="mx-auto mt-3 max-w-xl rounded-2xl text-left" />
</div>

{{-- ═══ Carrousel : résultats, matchs à venir ou annonces (Administration › Compétition › Carrousel des tournois) ═══ --}}
@if ($diapos->isNotEmpty())
    <x-ms.carrousel-tournoi :diapos="$diapos" />
@elseif ($tournoi->photo_couverture)
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <img src="{{ asset('storage/'.$tournoi->photo_couverture) }}" alt="" class="aspect-[4/3] w-full rounded-3xl object-cover sm:aspect-[16/7]" fetchpriority="high">
    </div>
@endif

</section>

{{-- Actions du tournoi : inscription, règlement, partage --}}
<div class="mx-auto mt-5 flex max-w-6xl flex-wrap items-center justify-center gap-2 px-4 sm:px-6">
    @if ($statut === 'ouvert' && \App\Support\Acces::voitInscription())
        <a href="{{ route('tournois.inscription', $tournoi) }}" wire:navigate class="ms-focus inline-flex min-h-12 items-center justify-center rounded-full bg-ms-navy px-6 font-bold text-white hover:bg-ms-bleu">Inscrire mon équipe</a>
    @endif
    @if ($tournoi->reglement_pdf)
        <a href="{{ asset('storage/'.$tournoi->reglement_pdf) }}" download="Reglement-{{ \Illuminate\Support\Str::slug($tournoi->nom) }}.pdf" target="_blank" rel="noopener" class="ms-focus inline-flex min-h-12 items-center justify-center rounded-full bg-white px-6 font-semibold ring-1 ring-ms-ligne hover:bg-ms-ciel">Règlement (PDF)</a>
    @endif
    <x-partage :url="route('tournois.show', $tournoi)" :titre="$tournoi->nom" texte="Suivez le tournoi en direct : matchs, résultats et classements" libelle="Partager le tournoi" />
</div>

<div class="mx-auto max-w-6xl space-y-4 px-4 pt-5 sm:px-6"><x-ms.rappel-tirage :tournoi="$tournoi" /><x-ms.infos-liees :tournoi="$tournoi" /><x-ms.a-vendre :tournoi="$tournoi" />@if ($tournoi->estElimination())<x-ms.regles-elimination :tournoi="$tournoi" />@endif</div>

{{-- ═══ Raccourcis en tuiles ═══ --}}
<nav aria-label="Rubriques du tournoi" class="mt-6">
    <ul class="mx-auto flex max-w-6xl gap-3 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:px-6 lg:grid lg:grid-cols-8 lg:overflow-visible [&::-webkit-scrollbar]:hidden">
        @foreach ($tuiles as [$libelle, $url])
            <li class="shrink-0">
                <a href="{{ $url }}" wire:navigate class="ms-focus flex h-[5.5rem] w-[5.75rem] flex-col items-center justify-center gap-2 rounded-2xl border border-ms-ligne bg-white px-2 text-center text-[13px] font-semibold leading-tight text-ms-navy transition hover:border-ms-navy hover:shadow-sm lg:w-full">
                    <x-ms.icone-onglet :nom="$libelle" class="size-7 {{ in_array($libelle, ['Billetterie', 'Votes'], true) ? 'text-ms-bleu' : '' }}" />
                    <span class="line-clamp-2">{{ $libelle === 'Comment se joue' ? 'Règles' : $libelle }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>

<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-[1fr_340px]">
        <div class="min-w-0 space-y-9">
            {{-- ═══ Matchs : onglets en pastilles (à venir / résultats), comme dans une application de football ═══ --}}
            <section aria-labelledby="titre-matchs" x-data="{ vue: @js($aVenir->isNotEmpty() || $resultats->isEmpty() ? 'a_venir' : 'resultats') }">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 id="titre-matchs" class="ms-titre text-xl sm:text-2xl">Matchs</h2>
                    <a :href="vue === 'a_venir' ? @js(route('tournois.matchs', [$tournoi, 'vue' => 'a_venir'])) : @js(route('tournois.matchs', [$tournoi, 'vue' => 'resultats']))"
                        href="{{ route('tournois.matchs', $tournoi) }}" wire:navigate class="ms-focus text-sm font-semibold text-ms-gris underline underline-offset-4 hover:text-ms-navy">Tout voir</a>
                </div>
                <div class="mb-4 inline-flex rounded-full bg-ms-navy p-1" role="tablist" aria-label="Matchs du tournoi">
                    <button type="button" role="tab" x-on:click="vue = 'a_venir'" :aria-selected="vue === 'a_venir'" aria-controls="matchs-a-venir"
                        class="ms-focus inline-flex min-h-10 items-center gap-2 rounded-full px-4 text-sm font-bold transition"
                        :class="vue === 'a_venir' ? 'bg-ms-jaune text-ms-navy' : 'text-white/75 hover:text-white'">
                        @if ($enDirect)<span class="size-2 animate-pulse rounded-full bg-ms-direct" aria-hidden="true"></span>@endif
                        {{ $enDirect ? 'En direct et à venir' : 'À venir' }}
                    </button>
                    <button type="button" role="tab" x-on:click="vue = 'resultats'" :aria-selected="vue === 'resultats'" aria-controls="matchs-resultats"
                        class="ms-focus inline-flex min-h-10 items-center rounded-full px-4 text-sm font-bold transition"
                        :class="vue === 'resultats' ? 'bg-ms-jaune text-ms-navy' : 'text-white/75 hover:text-white'">Résultats</button>
                </div>

                <div id="matchs-a-venir" role="tabpanel" x-show="vue === 'a_venir'">
                    @if ($aVenir->isNotEmpty())
                        <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-4">
                        @foreach ($aVenir as $m)<x-ms.carte-match-visuel :match="$m" :tournoi="$tournoi" />@endforeach
                    </div>
                    @else
                        <p class="ms-carte px-4 py-6 text-center text-ms-gris">Pas de match programmé pour l’instant.</p>
                    @endif
                </div>
                <div id="matchs-resultats" role="tabpanel" x-show="vue === 'resultats'" x-cloak>
                    <h3 class="sr-only">Derniers résultats</h3>
                    @if ($resultats->isNotEmpty())
                        <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-4">
                        @foreach ($resultats as $m)<x-ms.carte-match-visuel :match="$m" :tournoi="$tournoi" />@endforeach
                    </div>
                    @else
                        <p class="ms-carte px-4 py-6 text-center text-ms-gris">Les résultats s’afficheront ici dès le premier coup de sifflet final.</p>
                    @endif
                </div>
            </section>
        </div>

            <aside class="grid content-start gap-6">

                @if ($offres->isNotEmpty() || $votes->isNotEmpty())
                    <section class="ms-carte overflow-hidden" aria-labelledby="titre-participer">
                        <h2 id="titre-participer" class="ms-titre bg-ms-jaune px-5 py-3 text-xl text-ms-navy">Billets et votes</h2>
                        <ul class="divide-y divide-ms-ligne">
                            @foreach ($offres as $o)
                                <li><a href="{{ route('billetterie.offre', $o) }}" wire:navigate class="ms-focus flex items-center justify-between gap-3 px-5 py-3 hover:bg-ms-fond">
                                    <span class="min-w-0"><span class="block truncate text-sm font-semibold">{{ $o->libelle }}</span><span class="text-xs text-ms-gris">Billet · {{ $o->prixFormate() }}</span></span>
                                    <span class="shrink-0 text-sm font-semibold text-ms-bleu">Réserver</span>
                                </a></li>
                            @endforeach
                            @foreach ($votes as $v)
                                <li><a href="{{ route('votes.show', $v) }}" wire:navigate class="ms-focus flex items-center justify-between gap-3 px-5 py-3 hover:bg-ms-fond">
                                    <span class="min-w-0"><span class="block truncate text-sm font-semibold">{{ $v->titre }}</span><span class="text-xs text-ms-gris">Vote {{ $v->etat() === 'ouvert' ? 'ouvert' : 'à venir' }}</span></span>
                                    <span class="shrink-0 text-sm font-semibold text-ms-bleu">Voter</span>
                                </a></li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section class="ms-carte p-5" aria-labelledby="titre-buteurs">
                    <h2 id="titre-buteurs" class="ms-titre text-xl">Meilleurs buteurs</h2>
                    @if ($buteurs->isEmpty())
                        <p class="mt-2 text-sm text-ms-gris">Aucun but enregistré pour le moment.</p>
                    @else
                        <ol class="mt-3 divide-y divide-ms-ligne/70">
                            @foreach ($buteurs as $b)
                                <li class="flex items-center gap-3 py-2.5">
                                    <span class="w-5 text-sm font-semibold tabular-nums text-ms-gris">{{ $loop->iteration }}</span>
                                    <x-ms.equipe-logo :equipe="$b->equipe" taille="sm" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold">{{ trim(($b->joueur?->prenom ?? '').' '.($b->joueur?->nom ?? '')) }}</span>
                                        <span class="block truncate text-xs text-ms-gris">{{ $b->equipe?->nom }}</span>
                                    </span>
                                    <span class="ms-score text-xl leading-none">{{ $b->total }}</span>
                                    <span class="sr-only">buts</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>

                <x-ms.annonces emplacement="tournoi" format="colonne" :tournoi="$tournoi" />

                <a href="{{ route('tournois.classements', $tournoi) }}" wire:navigate
                    class="ms-focus flex items-center justify-between rounded-2xl bg-ms-jaune px-5 py-4 font-semibold text-ms-navy transition hover:brightness-95">
                    Voir les classements des poules
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            </aside>
    </div>
</div>
@endif
</div>
