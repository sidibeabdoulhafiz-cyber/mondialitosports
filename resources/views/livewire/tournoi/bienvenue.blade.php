<div>{{-- Racine unique exigée par Livewire --}}
@if ($tournoi && $tournoi->photo_couverture)
    {{-- Image de couverture du tournoi (réglée dans l'administration) --}}
    <div class="relative h-44 overflow-hidden bg-ms-navy sm:h-64">
        <img src="{{ asset('storage/'.$tournoi->photo_couverture) }}" alt="" class="size-full object-cover" fetchpriority="high" decoding="async">
        <div class="absolute inset-0 bg-gradient-to-t from-ms-navy/70 to-transparent" aria-hidden="true"></div>
    </div>
@endif
<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
    @if (! $tournoi)
        <div class="ms-carte px-6 py-16 text-center">
            <h1 class="ms-titre text-3xl">Aucun tournoi en cours</h1>
            <p class="mt-2 text-ms-gris">Le prochain tournoi Mondialito sera annoncé ici et dans nos actualités.</p>
            <a href="{{ route('actualites') }}" wire:navigate class="ms-lien mt-4 inline-block">Voir les actualités</a>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-[1fr_340px] lg:gap-8">
            {{-- Colonne principale --}}
            <div class="min-w-0 space-y-8">
                @if ($tournoi->statut?->value === 'ouvert')
                    <a href="{{ route('tournois.inscription', $tournoi) }}" wire:navigate
                        class="ms-focus flex items-center justify-between gap-4 rounded-2xl bg-ms-jaune p-5 text-ms-navy transition hover:brightness-95">
                        <span>
                            <span class="ms-titre block text-2xl">Inscriptions ouvertes</span>
                            <span class="text-sm font-medium">
                                @if ((int) $tournoi->montant_inscription > 0) Frais : {{ number_format((int) $tournoi->montant_inscription, 0, ',', ' ') }} F CFA, payables par Wave. @endif
                                Inscrivez votre équipe en ligne.
                            </span>
                        </span>
                        <svg class="size-6 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                    </a>
                @endif
                @if ($tournoi->reglement_pdf)
                    <a href="{{ asset('storage/'.$tournoi->reglement_pdf) }}" download="Reglement-{{ \Illuminate\Support\Str::slug($tournoi->nom) }}.pdf" target="_blank" rel="noopener" class="ms-lien -mt-4 inline-block text-sm">Télécharger le règlement du tournoi (PDF)</a>
                @endif
                @if ($vedette)
                    <section aria-labelledby="titre-vedette">
                        <h1 id="titre-vedette" class="ms-titre mb-3 text-2xl sm:text-3xl">
                            {{ $enDirect ? 'En direct' : ($vedette->statut?->value === 'termine' ? 'Dernier résultat' : 'Prochain match') }}
                        </h1>
                        <x-ms.tableau-affichage :match="$vedette" />
                    </section>
                @endif

                <section aria-labelledby="titre-prochains">
                    <div class="mb-3 flex items-baseline justify-between gap-4">
                        <h2 id="titre-prochains" class="ms-titre text-2xl">À venir</h2>
                        <a href="{{ route('tournois.matchs', [$tournoi, 'vue' => 'a_venir']) }}" wire:navigate class="ms-lien text-sm">Tout le calendrier</a>
                    </div>
                    @forelse ($prochainsMatchs->reject(fn ($m) => $m->is($vedette)) as $m)
                        <x-ms.carte-match :match="$m" class="mb-3" />
                    @empty
                        <p class="ms-carte px-4 py-6 text-center text-ms-gris">Pas d’autre match programmé pour l’instant.</p>
                    @endforelse
                </section>

                <section aria-labelledby="titre-resultats">
                    <div class="mb-3 flex items-baseline justify-between gap-4">
                        <h2 id="titre-resultats" class="ms-titre text-2xl">Derniers résultats</h2>
                        <a href="{{ route('tournois.matchs', [$tournoi, 'vue' => 'resultats']) }}" wire:navigate class="ms-lien text-sm">Tous les résultats</a>
                    </div>
                    @forelse ($derniersResultats->reject(fn ($m) => $m->is($vedette)) as $m)
                        <x-ms.carte-match :match="$m" class="mb-3" />
                    @empty
                        <p class="ms-carte px-4 py-6 text-center text-ms-gris">Les résultats s’afficheront ici dès le premier coup de sifflet final.</p>
                    @endforelse
                </section>
            </div>

            {{-- Colonne latérale : le tournoi en bref, buteurs --}}
            <aside class="space-y-6">
                <section class="ms-carte p-5" aria-labelledby="titre-tournoi">
                    <h2 id="titre-tournoi" class="ms-titre text-xl">{{ $tournoi->nom }}</h2>
                    @if ($tournoi->description)
                        <p class="mt-2 text-sm leading-relaxed text-ms-gris">{{ $tournoi->description }}</p>
                    @endif
                    <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-ms-fond py-3">
                            <dt class="text-xs text-ms-gris">Équipes</dt>
                            <dd class="ms-score text-2xl leading-tight">{{ $tournoi->equipes_count }}</dd>
                        </div>
                        <div class="rounded-xl bg-ms-fond py-3">
                            <dt class="text-xs text-ms-gris">Matchs</dt>
                            <dd class="ms-score text-2xl leading-tight">{{ $tournoi->fixtures_count }}</dd>
                        </div>
                        <div class="rounded-xl bg-ms-fond py-3">
                            <dt class="text-xs text-ms-gris">Lieu</dt>
                            <dd class="mt-1.5 truncate px-1 text-sm font-semibold">{{ $tournoi->ville?->nom ?? 'Toumodi' }}</dd>
                        </div>
                    </dl>
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <x-partage :url="route('tournois.show', $tournoi)" :titre="$tournoi->nom" texte="Suivez le tournoi en direct : matchs, résultats et classements" libelle="Partager le tournoi" />
                        <a href="{{ route('tournois.phase-finale', $tournoi) }}" wire:navigate class="ms-lien text-sm">Phase finale</a>
                    </div>
                </section>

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

                <x-ms.annonces emplacement="tournoi" format="colonne" />

                <a href="{{ route('tournois.classements', $tournoi) }}" wire:navigate
                    class="ms-focus flex items-center justify-between rounded-2xl bg-ms-jaune px-5 py-4 font-semibold text-ms-navy transition hover:brightness-95">
                    Voir les classements des poules
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            </aside>
        </div>
    @endif
</div>
</div>
