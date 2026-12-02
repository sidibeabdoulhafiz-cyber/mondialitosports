<x-filament-panels::page>
    <div class="flex flex-wrap items-end gap-3">
        <label class="block w-full max-w-md">
            <span class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">Tournoi passé</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="tournoiId">
                    <option value="">Choisir un tournoi passé…</option>
                    @foreach ($this->listeTournois() as $id => $nom)
                        <option value="{{ $id }}">{{ $nom }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        @if ($t)
            <x-filament::link :href="\App\Filament\Resources\Tournois\TournoiResource::getUrl('edit', ['record' => $t])" icon="heroicon-o-pencil-square">Fiche du tournoi (logo, photos, description)</x-filament::link>
            @if ($t->statut?->value !== 'brouillon')
                <x-filament::link :href="route('tournois.show', $t)" target="_blank" icon="heroicon-o-arrow-top-right-on-square">Voir sur le site</x-filament::link>
            @endif
        @endif
    </div>

    @if (! $t)
        <x-filament::section>
            <p class="text-sm text-gray-600 dark:text-gray-300">Pour un tournoi déjà joué avant la plateforme : cliquez sur « Nouveau tournoi passé », puis saisissez ses matchs (saisie rapide : collez tous les résultats d’un coup). Le tournoi reste invisible jusqu’à « Publier ce tournoi ». Aucune alerte ni aucun e-mail n’est envoyé.</p>
        </x-filament::section>
    @else
        <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
            @foreach ($stats as $libelle => $valeur)
                <div class="rounded-xl bg-white p-4 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                    <p class="text-xs text-gray-500">{{ $libelle }}</p>
                    <p class="ms-titre mt-1 text-2xl">{{ $valeur }}</p>
                </div>
            @endforeach
            <div class="rounded-xl p-4 ring-1 {{ $t->statut?->value === 'brouillon' ? 'bg-warning-50 ring-warning-200 dark:bg-warning-500/10' : 'bg-success-50 ring-success-200 dark:bg-success-500/10' }}">
                <p class="text-xs text-gray-500">État</p>
                <p class="mt-1 font-bold">{{ $t->statut?->value === 'brouillon' ? 'Non publié' : 'Publié' }}</p>
                @if ($t->champion)<p class="text-xs">Champion : <strong>{{ $t->champion->nom }}</strong></p>@endif
            </div>
        </div>

        @forelse ($phases as $bloc)
            <x-filament::section :heading="$bloc['phase']->nom" collapsible>
                <div class="space-y-4">
                    @foreach ($bloc['groupes'] as $titre => $matchs)
                        <div>
                            @if ($bloc['groupes']->count() > 1 || $titre !== $bloc['phase']->nom)<p class="mb-2 text-sm font-semibold">{{ $titre }}</p>@endif
                            <ul class="divide-y divide-gray-100 rounded-xl ring-1 ring-gray-950/5 dark:divide-white/5 dark:ring-white/10">
                                @foreach ($matchs as $f)
                                    <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-3 py-2 text-sm" wire:key="m-{{ $f->id }}">
                                        <span class="w-24 shrink-0 text-xs text-gray-500">{{ $f->date_planifie?->format('d/m/Y H:i') ?? 'sans date' }}</span>
                                        <span class="min-w-0 flex-1"><strong>{{ $f->equipeDomicile?->nom }}</strong>
                                            <span class="ms-score mx-1 tabular-nums">{{ $f->score_domicile }} - {{ $f->score_exterieur }}</span>
                                            <strong>{{ $f->equipeExterieur?->nom }}</strong>
                                            @if ($f->texteTirsAuBut())<span class="text-xs text-gray-500">({{ $f->texteTirsAuBut() }})</span>@endif</span>
                                        <span class="text-xs {{ $f->buts_count === (int) $f->score_domicile + (int) $f->score_exterieur ? 'text-gray-500' : 'text-warning-600' }}">{{ $f->buts_count }} buteur(s) saisi(s)</span>
                                        <span class="flex gap-3">{{ ($this->evenementsAction)(['match' => $f->id]) }} {{ ($this->modifierMatchAction)(['match' => $f->id]) }} {{ ($this->supprimerMatchAction)(['match' => $f->id]) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @empty
            <x-filament::section>
                <p class="text-sm text-gray-500">Aucun match pour le moment : « Saisie rapide des matchs » ou « Ajouter un match ».</p>
            </x-filament::section>
        @endforelse
    @endif
</x-filament-panels::page>
