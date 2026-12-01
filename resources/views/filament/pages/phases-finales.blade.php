<x-filament-panels::page>
    @include('filament.pages.partials.choix-tournoi')

    @if ($tournoiId)
        @if ($champion)
            <div class="flex items-center gap-4 rounded-2xl bg-[#000A67] p-5 text-white">
                <x-filament::icon icon="heroicon-o-trophy" class="size-10 text-[#FEF503]" />
                <div><p class="text-sm text-white/75">Champion</p><p class="ms-titre text-3xl text-[#FEF503]">{{ $champion->nom }}</p></div>
            </div>
        @endif

        @if ($elimination)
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
            <x-filament::section :heading="$phase->nom" :description="$phase->croisements->count().' duel(s)'">
                @if ($sansMatch)
                    <x-slot name="afterHeader">{{ ($this->creerMatchsAction)(['phase' => $phase->id]) }}</x-slot>
                @endif
                <ul class="grid gap-3 md:grid-cols-2">
                    @foreach ($phase->croisements as $c)
                        @php
                            $f = $c->fixture;
                            $joue = $f && in_array($f->statut?->value, ['encours', 'termine'], true) && $f->score_domicile !== null;
                            $egalite = $f && $f->statut?->value === 'termine' && $f->score_domicile === $f->score_exterieur;
                        @endphp
                        <li class="rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10" wire:key="c-{{ $c->id }}">
                            <div class="flex items-center justify-between gap-2 border-b border-gray-100 px-3 py-2 text-xs text-gray-500 dark:border-white/5">
                                <span>Duel {{ $c->position_croisement }}@if ($f?->date_planifie) · {{ $f->date_planifie->translatedFormat('D j M, H\hi') }}@endif</span>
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
            </x-filament::section>
        @empty
            <x-filament::section heading="2. Croisements">
                <p class="text-sm text-gray-500">Une fois les qualifiés connus, cliquez sur « Générer les croisements » et choisissez la méthode. Les matchs du premier tour sont créés automatiquement.</p>
            </x-filament::section>
        @endforelse
    @else
        <x-filament::section><p class="text-sm text-gray-500">Choisissez un tournoi.</p></x-filament::section>
    @endif
</x-filament-panels::page>
