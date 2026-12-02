<x-filament-panels::page>
    @include('filament.pages.partials.choix-tournoi')

    @if ($tournoiId)
        @if ($champion)
            <div class="flex items-center gap-4 rounded-2xl bg-[#000A67] p-5 text-white">
                <x-filament::icon icon="heroicon-o-trophy" class="size-10 text-[#FEF503]" />
                <div><p class="text-sm text-white/75">Champion</p><p class="ms-titre text-3xl text-[#FEF503]">{{ $champion->nom }}</p></div>
            </div>
        @endif

        {{-- Dessin des croisements : exactement ce que verront les participants (page « Comment se joue le tournoi ») --}}
        @php $t = $this->tournoi(); @endphp
        <x-filament::section heading="Schéma des croisements" description="Le dessin public du tableau, d’après les règles du tournoi. Avec les noms des qualifiés quand ils sont connus." collapsible :collapsed="$phases->isNotEmpty() && ! $this->phaseBrouillon()">
            {{-- La page publique elle-même (même dessin, mêmes couleurs), intégrée au back-office --}}
            {{-- Une iframe par tournoi (clé) : changer de tournoi recharge le dessin du bon tournoi --}}
            <div wire:key="schema-{{ $t->id }}-{{ $phases->count() }}-{{ $phases->max('updated_at')?->timestamp }}" wire:ignore>
                <iframe src="{{ route('tournois.schema', $t) }}?apercu=1&v={{ $phases->max('updated_at')?->timestamp }}" title="Schéma des croisements de {{ $t->nom }}" loading="lazy"
                    x-data="{ h: 900 }" x-bind:style="`height: ${h}px`" class="w-full rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10"
                    x-on:message.window="if ($event.data?.msApercu && $event.source === $el.contentWindow) h = Math.min(5000, $event.data.hauteur + 4)"></iframe>
            </div>
            <p class="mt-2 text-xs text-gray-500">Page publique : <a href="{{ route('tournois.schema', $t) }}" target="_blank" class="text-primary-600 underline">Comment se joue le tournoi</a>.@if (! $t->estElimination()) Tableau défini, modèles et appariements : fiche du tournoi, section « Format sportif ».@endif</p>
        </x-filament::section>

        @if ($tpt)
            @php $erreursPlan = collect($planPrevu)->flatMap(fn ($t) => $t['erreurs'] ?? []); @endphp
            @if ($erreursPlan->isNotEmpty())
                <x-filament::section heading="Configuration à corriger">
                    <ul class="list-disc space-y-1 pl-5 text-sm text-danger-600">@foreach ($erreursPlan as $er)<li>{{ $er }}</li>@endforeach</ul>
                    <p class="mt-2 text-xs text-gray-500">Modifiez les étapes dans la fiche du tournoi (section « Règlement de la compétition »).</p>
                </x-filament::section>
            @endif
            <x-filament::section :heading="['challenge' => 'Format Challenge', 'personnalise' => 'Format personnalisé'][$this->tournoi()->mode_elimination] ?? 'Élimination tour par tour'" description="À chaque tour : préparer le tirage (brouillon), vérifier l’aperçu, publier. Les présidents reçoivent leur rencontre par e-mail.">
                <ol class="flex flex-wrap items-center gap-2 text-sm">
                    @foreach ($planPrevu as $i => $tour)
                        <li class="rounded-lg bg-gray-50 px-3 py-1.5 ring-1 ring-gray-950/5 dark:bg-white/5"><span class="font-semibold">{{ \Illuminate\Support\Str::before($tour['nom'], ' (') }}</span> · {{ $tour['equipes'] }} équipes, {{ $tour['matchs'] }} match(s){{ $tour['exemptes'] ? ', 1 exemptée' : '' }}{{ $tour['repeches'] ? ', 1 repêchée' : '' }}{{ ($tour['directes'] ?? 0) ? ', puis '.$tour['directes'].' qualifiées directement' : '' }}{{ ($tour['protegees_entrantes'] ?? 0) ? ', dont '.$tour['protegees_entrantes'].' qualifiées directement' : '' }}</li>
                        @if (! $loop->last)<li aria-hidden="true" class="text-gray-400">→</li>@endif
                    @endforeach
                </ol>
                <p class="mt-2 text-xs text-gray-500">Parcours prévu avec les équipes approuvées (à défaut, le nombre d’équipes prévu){{ $this->tournoi()->estParEtapes() ? '' : ' et la règle « '.(\App\Services\Competition\Regles::IMPAIRS[$this->tournoi()->regle_impair ?: 'exemption_tirage'] ?? '').' »' }}. Schéma public : <a href="{{ route('tournois.schema', $this->tournoi()) }}" target="_blank" class="text-primary-600 underline">Comment se joue le tournoi</a>.</p>
            </x-filament::section>
            @if ($brouillon)
                <x-filament::section :heading="'Brouillon du tirage · tour '.$brouillon->numero_tour" description="Rien n’est encore publié. Vérifiez puis publiez, ou supprimez ce brouillon (« Refaire le brouillon » en haut relance le tirage)."
                    icon="heroicon-o-document-magnifying-glass" icon-color="warning" class="ring-2 ring-warning-400/60">
                    <x-slot name="afterHeader">
                        <div class="flex flex-wrap gap-2">{{ $this->publierTirageAction }} {{ $this->supprimerBrouillonTirageAction }}</div>
                    </x-slot>
                    <p class="text-sm font-semibold">{{ $brouillon->methode }} · {{ $brouillon->resultat['equipes'] }} équipes</p>
                    <ol class="mt-3 grid gap-2 text-sm sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($brouillon->resultat['duels'] as $k => $d)
                            <li class="rounded-lg px-3 py-2 ring-1 ring-gray-950/5 dark:ring-white/10"><span class="text-gray-500">Match {{ $k + 1 }}</span> · <strong>{{ $d['nom_a'] }}</strong> contre <strong>{{ $d['nom_b'] }}</strong>@if ($d['origine'] ?? null)<span class="block text-xs text-gray-500">{{ $d['origine'] }}</span>@endif</li>
                        @endforeach
                    </ol>
                    @foreach ($brouillon->resultat['exemptes'] as $e)
                        <p class="mt-3 rounded-lg bg-warning-50 px-3 py-2 text-sm text-warning-800 dark:bg-warning-500/10 dark:text-warning-300"><strong>{{ $e['nom'] }}</strong> exemptée : {{ $e['raison'] }}</p>
                    @endforeach
                    @foreach ($brouillon->resultat['protegees'] ?? [] as $e)
                        <p class="mt-2 text-sm"><x-filament::badge size="sm" color="info" class="inline-flex">protégée</x-filament::badge> {{ $e['nom'] }}</p>
                    @endforeach
                    @foreach ($brouillon->resultat['repeches'] as $e)
                        <p class="mt-3 rounded-lg bg-info-50 px-3 py-2 text-sm text-info-800 dark:bg-info-500/10 dark:text-info-300"><strong>{{ $e['nom'] }}</strong> repêchée : {{ $e['raison'] }}</p>
                    @endforeach
                </x-filament::section>
            @endif
        @elseif ($elimination)
            <x-filament::section heading="Élimination directe" :description="$plan['equipes'].' équipe(s) approuvée(s) · tableau de '.$plan['taille'].' places · '.$plan['exemptions'].' exemption(s) · '.$plan['matchs'].' match(s) au total'">
                @if ($tirage)
                    <p class="text-sm">Tableau tiré le {{ \Illuminate\Support\Carbon::parse($tirage['fait_le'])->translatedFormat('j F Y à H\hi') }} par {{ $tirage['par'] }} · {{ $tirage['methode'] }}.</p>
                    <ol class="mt-3 grid gap-1 text-sm sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($tirage['ordre'] as $o)
                            <li><span class="tabular-nums text-gray-500">{{ $o['tete'] }}.</span> {{ $o['nom'] }}@if ($o['fixee']) <x-filament::badge size="sm" class="inline-flex">tête de série</x-filament::badge>@endif</li>
                        @endforeach
                    </ol>
                @else
                    <p class="text-sm text-gray-600 dark:text-gray-300">Fixez les éventuelles têtes de série dans la fiche des équipes (champ « Tête de série »), puis cliquez sur « Tirer le tableau ». Les autres équipes sont placées par tirage au sort ; le résultat est publié sur le site.</p>
                @endif
                @foreach ($tirage['annulations'] ?? [] as $a)
                    <p class="mt-2 text-xs text-gray-500">Tirage annulé le {{ \Illuminate\Support\Carbon::parse($a['annule_le'])->translatedFormat('j F Y à H\hi') }} par {{ $a['par'] }} : {{ $a['motif'] }}</p>
                @endforeach
            </x-filament::section>
        @else
        {{-- 1. Qualifiés --}}
        <x-filament::section heading="1. Équipes qualifiées" :description="$qualifies->isEmpty() ? 'Quand les matchs de poule sont joués, cliquez sur « Déterminer les qualifiés ».' : $qualifies->flatten()->count().' équipe(s) qualifiée(s), d’après le classement des poules.'" collapsible :collapsed="$phases->isNotEmpty()">
            @if ($qualifies->isNotEmpty())
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($qualifies as $poule => $lignes)
                        <div class="rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
                            <p class="border-b border-gray-100 px-3 py-2 text-sm font-semibold dark:border-white/5">{{ $poule }}</p>
                            <ul class="space-y-1 px-3 py-2 text-sm">
                                @foreach ($lignes as $q)
                                    <li class="flex items-center gap-2">
                                        <span class="w-6 tabular-nums text-gray-500">{{ $q->rang }}e</span>
                                        <span class="flex-1 truncate">{{ $q->equipe?->nom }}</span>
                                        @if ($q->type === 'admin_choix')<x-filament::badge size="sm" color="warning">choisie</x-filament::badge>
                                        @elseif ($q->type && $q->type !== 'direct')<x-filament::badge size="sm" color="info">{{ \App\Enums\ChoixDerniereEquipe::tryFrom($q->type)?->court() ?? $q->type }}</x-filament::badge>@endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>

        {{-- Barrages pour les places libres --}}
        @if ($barrages->isNotEmpty())
            <x-filament::section heading="Matchs de barrage" description="Le vainqueur de chaque barrage est qualifié. Quand ils sont joués, cliquez sur « Actualiser les qualifiés ».">
                <ul class="space-y-2 text-sm">
                    @foreach ($barrages as $f)
                        <li class="flex flex-wrap items-center gap-2 rounded-xl px-3 py-2 ring-1 ring-gray-950/5 dark:ring-white/10">
                            <span class="flex-1 font-semibold">{{ $f->equipeDomicile?->nom }} <span class="text-gray-500">contre</span> {{ $f->equipeExterieur?->nom }}</span>
                            <span class="tabular-nums">{{ $f->score_domicile ?? '-' }} : {{ $f->score_exterieur ?? '-' }}@if ($f->texteTirsAuBut()) <span class="text-xs text-gray-500">({{ $f->texteTirsAuBut() }})</span>@endif</span>
                            <x-filament::link :href="$urlMatch($f)" size="sm">Feuille de match</x-filament::link>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif

        @endif

        {{-- 2-4. Tours éliminatoires --}}
        @forelse ($phases as $phase)
            @php $sansMatch = $phase->croisements->whereNull('fixture_id')->whereNull('gagnant_id')->count(); @endphp
            @php $estBrouillon = (bool) ($phase->regles['brouillon'] ?? false); @endphp
            <x-filament::section :heading="$phase->nom.($estBrouillon ? ' · brouillon (non publié)' : '')" :description="$estBrouillon ? 'Rien n’est visible sur le site. Vérifiez puis publiez, ou supprimez ce brouillon.' : $phase->croisements->count().' duel(s)'"
                :icon="$estBrouillon ? 'heroicon-o-document-magnifying-glass' : null" icon-color="warning" @class(['ring-2 ring-warning-400/60' => $estBrouillon])>
                <x-slot name="afterHeader">
                    <div class="flex flex-wrap gap-2">
                        @if ($estBrouillon){{ $this->publierTableauAction }} {{ $this->supprimerBrouillonTableauAction }}@endif
                        @if ($sansMatch){{ ($this->creerMatchsAction)(['phase' => $phase->id]) }}@endif
                        @if ($phase->croisements->whereNotNull('fixture_id')->isNotEmpty()){{ ($this->programmerAction)(['phase' => $phase->id]) }}@endif
                    </div>
                </x-slot>
                <ul class="grid gap-3 md:grid-cols-2">
                    @foreach ($phase->croisements as $c)
                        @php
                            $f = $c->fixture;
                            $joue = $f && in_array($f->statut?->value, ['encours', 'termine'], true) && $f->score_domicile !== null;
                            $egalite = $f && $f->statut?->value === 'termine' && $f->score_domicile === $f->score_exterieur;
                        @endphp
                        <li class="rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10" wire:key="c-{{ $c->id }}">
                            <div class="flex items-center justify-between gap-2 border-b border-gray-100 px-3 py-2 text-xs text-gray-500 dark:border-white/5">
                                <span>{{ $t->systeme_croisement === \App\Enums\SystemeCroisement::Personnalise ? \App\Services\TableauPersonnalise::libelleMatch($phase->croisements->count(), $c->position_croisement) : 'Duel '.$c->position_croisement }}@if ($f?->date_planifie) · {{ $f->date_planifie->translatedFormat('D j M, H\hi') }}@endif</span>
                                @if ($f)
                                    <a href="{{ $urlMatch($f) }}" class="font-semibold text-primary-600 hover:underline dark:text-primary-400">{{ $f->statut?->value === 'termine' ? 'Feuille de match' : 'Saisir le score' }}</a>
                                @elseif ($c->gagnant_id)
                                    <span>Exemption : qualifiée d’office</span>
                                @else
                                    <span>Match à créer</span>
                                @endif
                            </div>
                            @foreach ([[$c->equipe1, $f?->score_domicile], [$c->equipe2, $f?->score_exterieur]] as [$eq, $score])
                                <div @class(['flex items-center gap-2 px-3 py-2 text-sm', 'font-bold' => $c->gagnant_id && $c->gagnant_id === $eq?->id, 'text-gray-400' => $c->gagnant_id && $c->gagnant_id !== $eq?->id])>
                                    <span class="flex-1 truncate">{{ $eq?->nom ?? ($c->gagnant_id && ! $f ? 'Exempt' : 'À déterminer') }}</span>
                                    @if ($c->gagnant_id && $c->gagnant_id === $eq?->id)<x-filament::badge size="sm" color="success">qualifiée</x-filament::badge>@endif
                                    @if ($joue)<span class="ms-score w-8 text-right text-xl">{{ $score }}</span>@endif
                                </div>
                            @endforeach
                            @if ($f?->texteTirsAuBut())
                                <p class="border-t border-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-600 dark:border-white/5 dark:text-gray-300">Fin du match · {{ $f->texteTirsAuBut() }}</p>
                            @endif
                            @if ($egalite && ! $c->gagnant_id)
                                <div class="flex items-center justify-between gap-2 border-t border-gray-100 bg-warning-50 px-3 py-2 text-xs text-warning-700 dark:border-white/5 dark:bg-warning-500/10 dark:text-warning-300">
                                    Nul sans tirs au but : saisissez-les dans la feuille de match, ou désignez le vainqueur. {{ ($this->vainqueurAction)(['duel' => $c->id]) }}
                                </div>
                            @elseif ($f && $f->statut?->value === 'termine')
                                <div class="border-t border-gray-100 px-3 py-1.5 text-right dark:border-white/5">{{ ($this->vainqueurAction)(['duel' => $c->id]) }}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if (($decisions[$phase->id] ?? collect())->isNotEmpty())
                    <details class="mt-4 text-sm">
                        <summary class="cursor-pointer font-semibold">Décisions de qualification ({{ $decisions[$phase->id]->count() }})</summary>
                        <ul class="mt-2 space-y-1">
                            @foreach ($decisions[$phase->id]->sortBy(fn ($d) => [array_search($d->decision, ['champion', 'qualifiee', 'exemptee', 'repechee', 'eliminee']), $d->equipe?->nom]) as $d)
                                <li><x-filament::badge size="sm" class="inline-flex" :color="['champion' => 'warning', 'qualifiee' => 'success', 'exemptee' => 'info', 'repechee' => 'info', 'eliminee' => 'gray'][$d->decision] ?? 'gray'">{{ \App\Models\DecisionQualification::LIBELLES[$d->decision] ?? $d->decision }}</x-filament::badge> <strong>{{ $d->equipe?->nom }}</strong> · {{ $d->explication }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </x-filament::section>
        @empty
            @unless ($tpt || $elimination)
                <x-filament::section heading="2. Croisements">
                    <p class="text-sm text-gray-500">Une fois les qualifiés connus, cliquez sur « Générer les croisements » et choisissez la méthode. Les matchs du premier tour sont créés automatiquement.</p>
                </x-filament::section>
            @endunless
        @endforelse

        @if ($classementFinal->isNotEmpty())
            <x-filament::section heading="Classement final" collapsible>
                <ol class="space-y-1 text-sm">
                    @foreach ($classementFinal as $l)
                        <li><span class="inline-block w-8 tabular-nums text-gray-500">{{ $l['rang'] }}.</span><strong>{{ $l['equipe']?->nom }}</strong> · {{ $l['statut'] }}@if ($l['explication']) <span class="text-gray-500">({{ $l['explication'] }})</span>@endif</li>
                    @endforeach
                </ol>
            </x-filament::section>
        @endif

        @if ($journal->isNotEmpty())
            <x-filament::section heading="Journal de la compétition" description="Tirages préparés, publiés, refaits (avec motif), tours clôturés, programmation." collapsible collapsed>
                <ul class="space-y-1.5 text-sm">
                    @foreach ($journal as $j)
                        <li><span class="tabular-nums text-gray-500">{{ $j->created_at->format('d/m H:i') }}</span> · {{ $j->details }} <span class="text-xs text-gray-500">— {{ $j->auteur?->name ?? 'Système' }}</span></li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif
    @else
        <x-filament::section><p class="text-sm text-gray-500">Choisissez un tournoi.</p></x-filament::section>
    @endif
</x-filament-panels::page>
