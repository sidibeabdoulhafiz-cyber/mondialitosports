<x-filament-panels::page>
@php
    $champ = 'block rounded-lg border-0 bg-white px-2 py-1.5 text-sm text-gray-950 ring-1 ring-gray-950/10 focus:ring-2 focus:ring-primary-600 dark:bg-white/5 dark:text-white dark:ring-white/20';
    $score = $champ.' w-12 text-center font-bold tabular-nums';
@endphp

@if ($vue === 'import')
    @include('filament.pages.partials.import-fiche')
@elseif (! $t)
    {{-- Toutes les éditions --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($editions as $e)
            <button type="button" wire:click="ouvrir({{ $e->id }})" wire:key="ed-{{ $e->id }}"
                class="group flex items-start gap-4 rounded-2xl bg-white p-5 text-left ring-1 ring-gray-950/5 transition hover:-translate-y-0.5 hover:shadow-lg hover:ring-primary-500/40 dark:bg-white/5 dark:ring-white/10">
                <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-[#000A67] text-[#FEF503]">
                    <span class="ms-titre text-xl">{{ $e->numero_edition ? $e->numero_edition.'e' : '—' }}</span>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-bold text-gray-950 dark:text-white">{{ $e->nom }}</span>
                    <span class="block text-sm text-gray-500">{{ $e->date_debut?->translatedFormat('F Y') }} · {{ $e->equipes_count }} équipes · {{ $e->fixtures_count }} matchs</span>
                    <span class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                        @if ($e->champion)<x-filament::badge color="warning" icon="heroicon-m-trophy">{{ $e->champion->nom }}</x-filament::badge>@endif
                        <x-filament::badge :color="$e->statut?->value === 'brouillon' ? 'gray' : 'success'">{{ $e->statut?->value === 'brouillon' ? 'Non publiée' : 'Publiée' }}</x-filament::badge>
                    </span>
                </span>
                <x-filament::icon icon="heroicon-o-chevron-right" class="mt-4 size-5 text-gray-400 group-hover:text-primary-600" />
            </button>
        @endforeach
        <button type="button" wire:click="mountAction('nouveau')"
            class="flex min-h-28 flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-gray-300 p-5 text-sm font-semibold text-gray-600 transition hover:border-primary-500 hover:text-primary-600 dark:border-white/20 dark:text-gray-300">
            <x-filament::icon icon="heroicon-o-plus-circle" class="size-8" />
            Ajouter une édition
        </button>
    </div>
@else
    {{-- En-tête de l'édition --}}
    <div class="flex flex-wrap items-center gap-4 rounded-2xl bg-[#000A67] p-5 text-white">
        <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-[#FEF503] text-[#000A67]"><span class="ms-titre text-xl">{{ $t->numero_edition ? $t->numero_edition.'e' : '—' }}</span></span>
        <div class="min-w-0 flex-1">
            <p class="ms-titre truncate text-2xl">{{ $t->nom }}</p>
            <p class="text-sm text-white/70">{{ $t->date_debut?->translatedFormat('j F Y') }} – {{ $t->date_fin?->translatedFormat('j F Y') }}@if ($t->champion) · Champion : <strong class="text-[#FEF503]">{{ $t->champion->nom }}</strong>@endif</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-filament::button tag="a" :href="\App\Filament\Resources\Tournois\TournoiResource::getUrl('edit', ['record' => $t])" color="gray" size="sm" icon="heroicon-o-pencil-square">Fiche (logo, photos)</x-filament::button>
            @if ($t->statut?->value !== 'brouillon')
                <x-filament::button tag="a" :href="route('tournois.show', $t)" target="_blank" color="gray" size="sm" icon="heroicon-o-arrow-top-right-on-square">Voir sur le site</x-filament::button>
            @endif
            {{ $this->publierAction }}
        </div>
    </div>

    {{-- Étapes --}}
    <nav class="grid grid-cols-2 gap-2 md:grid-cols-4" aria-label="Étapes">
        @foreach (['poules' => ['1. Poules et équipes', 'heroicon-o-user-group'], 'matchs' => ['2. Matchs de poule', 'heroicon-o-calendar-days'], 'finale' => ['3. Phase finale', 'heroicon-o-trophy'], 'publier' => ['4. Publier', 'heroicon-o-globe-alt']] as $cle => [$libelle, $icone])
            <button type="button" wire:click="$set('etape', '{{ $cle }}')"
                @class(['flex items-center gap-3 rounded-xl p-3 text-left ring-1 transition', 'bg-primary-600 text-white ring-primary-600' => $etape === $cle, 'bg-white ring-gray-950/5 hover:ring-primary-500/50 dark:bg-white/5 dark:ring-white/10' => $etape !== $cle])>
                <x-filament::icon :icon="$icone" class="size-6 shrink-0" />
                <span class="min-w-0"><span class="block text-sm font-bold">{{ $libelle }}</span><span @class(['block truncate text-xs', 'text-white/80' => $etape === $cle, 'text-gray-500' => $etape !== $cle])>{{ $avancement[$cle] }}</span></span>
            </button>
        @endforeach
    </nav>

    @if ($etape === 'poules')
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm text-gray-500">Gagner du temps :</span>
            <x-filament::button size="sm" color="primary" icon="heroicon-o-document-arrow-up" wire:click="ouvrirImport">Importer une fiche</x-filament::button>
            <x-filament::button size="sm" color="gray" icon="heroicon-o-document-arrow-down" tag="a" :href="route('admin.fiche.export', $t->id)">Exporter la fiche (.txt)</x-filament::button>
            {{ $this->importerAfficheAction }} {{ $this->saisieRapideAction }}
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($poules as $p)
                <div class="flex flex-col rounded-2xl bg-white ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10" wire:key="poule-{{ $p->id }}">
                    <div class="flex items-center justify-between gap-2 rounded-t-2xl bg-[#000A67] px-4 py-3 text-white">
                        <p class="ms-titre text-lg">{{ $p->nom }}</p>
                        <button type="button" wire:click="supprimerPoule({{ $p->id }})" wire:confirm="Supprimer {{ $p->nom }} ?" class="rounded-lg p-1 text-white/70 hover:bg-white/10 hover:text-white" title="Supprimer la poule">
                            <x-filament::icon icon="heroicon-o-trash" class="size-4" />
                        </button>
                    </div>
                    <div class="flex-1">
                        @if ($p->equipes->isEmpty())
                            <p class="px-4 py-3 text-sm text-gray-500">Aucune équipe.</p>
                        @else
                            @include('filament.pages.partials.classement-poule', ['lignes' => $classements[$p->id], 'qualifiees' => $qualifiees, 'retirer' => true])
                        @endif
                    </div>
                    <form wire:submit="ajouterEquipe({{ $p->id }})" class="flex gap-2 border-t border-gray-100 p-3 dark:border-white/5">
                        <input type="text" wire:model="nouvelleEquipe.{{ $p->id }}" placeholder="Ajouter une équipe…" title="Plusieurs équipes : séparez-les par des virgules" class="{{ $champ }} w-full min-w-0">
                        <x-filament::icon-button type="submit" icon="heroicon-m-plus" label="Ajouter l’équipe" color="primary" />
                    </form>
                </div>
            @endforeach
            <form wire:submit="ajouterPoule" class="flex min-h-40 flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed border-gray-300 p-4 dark:border-white/20">
                <x-filament::icon icon="heroicon-o-plus-circle" class="size-8 text-gray-400" />
                <input type="text" wire:model="nouvellePoule" placeholder="Lettre (A, B…) — facultatif" class="{{ $champ }} w-full max-w-48 text-center">
                <x-filament::button type="submit" size="sm">Ajouter une poule</x-filament::button>
            </form>
        </div>
        @if ($sansPoule->isNotEmpty())
            <p class="text-sm text-gray-500">Équipes sans poule (phase finale seulement) : {{ $sansPoule->pluck('nom')->implode(', ') }}</p>
        @endif
        <div class="flex justify-end"><x-filament::button wire:click="$set('etape', 'matchs')" icon="heroicon-m-arrow-right" icon-position="after">Étape suivante : matchs de poule</x-filament::button></div>

    @elseif ($etape === 'matchs')
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-gray-500">Toutes les affiches de chaque poule sont proposées. Tapez les scores (laissez vide si inconnu), la date si vous l’avez, puis <x-filament::icon icon="heroicon-m-check" class="inline size-4" />. Le classement se met à jour aussitôt.</p>
            <span class="flex gap-2">{{ $this->importerAfficheAction }} {{ $this->saisieRapideAction }}</span>
        </div>
        @forelse ($poules as $p)
            <x-filament::section :heading="$p->nom" :description="$affiches[$p->id]->filter(fn ($l) => $l['match']?->statut?->value === 'termine')->count().' / '.$affiches[$p->id]->count().' scores saisis'" collapsible wire:key="sec-{{ $p->id }}">
                <div class="grid gap-4 2xl:grid-cols-[1fr_300px]">
                    <div class="min-w-0">@include('filament.pages.partials.lignes-matchs', ['lignes' => $affiches[$p->id]])</div>
                    <div class="h-fit overflow-hidden rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
                        <p class="bg-gray-50 px-3 py-2 text-xs font-bold uppercase tracking-wide text-gray-600 dark:bg-white/5 dark:text-gray-300">Classement (en direct)</p>
                        @include('filament.pages.partials.classement-poule', ['lignes' => $classements[$p->id], 'qualifiees' => $qualifiees])
                    </div>
                </div>
            </x-filament::section>
        @empty
            <x-filament::section><p class="text-sm text-gray-500">Créez d’abord les poules et leurs équipes (étape 1).</p></x-filament::section>
        @endforelse
        <div class="flex justify-end"><x-filament::button wire:click="$set('etape', 'finale')" icon="heroicon-m-arrow-right" icon-position="after">Étape suivante : phase finale</x-filament::button></div>

    @elseif ($etape === 'finale')
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-gray-500">Une colonne par tour, dans l’ordre du tableau. Tapez les scores (et les tirs au but en cas d’égalité) puis ✓. Score inconnu : cochez le rond du vainqueur. Le vainqueur de la finale est le champion ; les équipes du premier tour deviennent « qualifiées » dans les poules.</p>
            <span class="flex gap-2">{{ $this->importerAfficheAction }} {{ $this->saisieRapideAction }}</span>
        </div>
        @include('filament.pages.partials.tableau-final')
        <div class="flex justify-end"><x-filament::button wire:click="$set('etape', 'publier')" icon="heroicon-m-arrow-right" icon-position="after">Étape suivante : publier</x-filament::button></div>

    @else
        @php $manque = $aAttribuer->sum('manque'); @endphp
        <x-filament::section heading="Avant de publier">
            <ul class="space-y-2 text-sm">
                @foreach ([['Poules et équipes', $avancement['poules'], $avancement['poules'] === 'à faire'], ['Matchs de poule', $avancement['matchs'], $avancement['matchs'] === 'à faire'], ['Phase finale', $avancement['finale'], $avancement['finale'] === 'à faire'], ['Buteurs', $manque ? $manque.' but(s) sans buteur dans '.$aAttribuer->count().' match(s)' : 'chaque but a son buteur', (bool) $manque]] as [$l, $v, $aFaire])
                    <li class="flex items-center gap-2"><x-filament::icon :icon="$aFaire ? 'heroicon-o-exclamation-circle' : 'heroicon-o-check-circle'" @class(['size-5', 'text-warning-500' => $aFaire, 'text-success-600' => ! $aFaire]) /> <strong>{{ $l }}</strong> : {{ $v }}</li>
                @endforeach
            </ul>
            @if ($butsInconnus)
                <p class="mt-3 flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300"><x-filament::icon icon="heroicon-o-user-circle" class="size-5 text-gray-400" /> {{ $butsInconnus }} but(s) portés par le « joueur inconnu » de leur équipe : affichés « Buteur inconnu » sur le site. À régulariser quand les noms sont connus (facultatif).</p>
            @endif
            <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">Les scores inconnus peuvent rester vides : le match s’affichera sans score. Les buts sans buteur : vous choisissez au moment de publier (joueur inconnu, publier tel quel, ou attendre). Publier rend l’édition visible (poules, classements, tableau final, buteurs, statistiques), sans alerte ni e-mail.</p>
            <div class="mt-4">{{ $this->publierAction }}</div>
        </x-filament::section>

        @if ($manque)
            <x-filament::section icon="heroicon-o-user-plus" icon-color="warning" heading="Buteurs à attribuer" :description="$manque.' but(s) sans buteur. Cliquez sur « Buteurs » : le joueur est retrouvé dans son équipe ou ajouté.'">
                <div class="mb-4 flex flex-wrap items-center gap-3 rounded-xl bg-warning-50 p-3 text-sm dark:bg-warning-500/10">
                    <p class="min-w-0 flex-1 text-warning-800 dark:text-warning-300"><strong>Buteurs introuvables ?</strong> Attribuez-les au « joueur inconnu » de chaque équipe : les classements sont complets tout de suite, le site affiche « Buteur inconnu », et vous régularisez plus tard.</p>
                    {{ $this->completerInconnusAction }}
                </div>
                <ul class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($aAttribuer as $l)
                        @php $f = $l['match']; @endphp
                        <li class="flex flex-wrap items-center gap-3 py-2.5" wire:key="aa-{{ $f->id }}">
                            <span class="w-28 shrink-0 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $f->poule?->nom ?? $f->phase?->nom }}</span>
                            <span class="min-w-0 flex-1 text-sm">
                                <span class="font-semibold">{{ $f->equipeDomicile?->nom }}</span>
                                <span class="mx-1 rounded bg-gray-100 px-1.5 font-bold tabular-nums dark:bg-white/10">{{ $f->score_domicile }} - {{ $f->score_exterieur }}</span>
                                <span class="font-semibold">{{ $f->equipeExterieur?->nom }}</span>
                                <span class="block text-xs text-gray-500">{{ \App\Filament\Pages\TournoisPasses::dateCourte($f->date_planifie) }}</span>
                            </span>
                            <span class="text-xs text-warning-700 dark:text-warning-400">{{ $l['manque'] }} sans buteur</span>
                            {{ ($this->evenementsAction)(['match' => $f->id]) }}
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif
    @endif
@endif
</x-filament-panels::page>
