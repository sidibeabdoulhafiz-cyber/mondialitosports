<div>
    <div class="mb-5">
        <flux:heading size="lg" class="font-bold ">Tableau éliminatoire</flux:heading>
        <flux:text class="text-zinc-500 dark:text-zinc-400">
            Les croisements apparaîtront ici une fois générés.
        </flux:text>
    </div>

    <flux:card class="p-5 space-y-4">
        <div class="flex flex-col justify-between md:flex-row">
            <flux:button variant="ghost" icon="arrow-left" wire:navigate href="{{ route('admin.phases.index') }}">
                Retour aux matchs
            </flux:button>
            <div>
                <flux:select wire:model.live="tournoiId" label="Tournoi">
                    <option value="">-- Sélectionner --</option>
                    @foreach ($tournois as $tournoi)
                        <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                    @endforeach
                </flux:select>
            </div>
            <flux:button variant="ghost" icon="printer" wire:navigate href="{{ route('admin.matchs.index') }}">
                Imprimer la feuille
            </flux:button>
        </div>


        <div class="overflow-x-auto">
            <div class="flex items-center justify-between gap-2 min-w-[700px] py-4">

                {{-- HUITIÈMES --}}
                <div class="flex flex-col gap-3">
                    <p class="text-[10px] uppercase tracking-widest text-zinc-400 text-center mb-1">Huitièmes</p>
                    @forelse ($croisements as $croisement)
                        <div class="space-y-1">
                            <div
                                class="w-44 h-8 px-3 flex items-center bg-zinc-100 dark:bg-zinc-800 rounded-lg text-sm">
                                {{ $croisement->equipe1?->nom ?? '?' }}
                            </div>
                            <div
                                class="w-44 h-8 px-3 flex items-center bg-zinc-100 dark:bg-zinc-800 rounded-lg text-sm">
                                {{ $croisement->equipe2?->nom ?? '?' }}
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-400">Aucun croisement généré.</p>
                    @endforelse
                </div>

                <div class="flex-1 border-t-2 border-dashed border-zinc-200 dark:border-zinc-700"></div>

                {{-- QUARTS --}}
                <div class="flex flex-col gap-8">
                    <p class="text-[10px] uppercase tracking-widest text-zinc-400 text-center mb-1">Quarts</p>
                    @for ($i = 0; $i < 2; $i++)
                        <div class="space-y-1">
                            <div class="w-32 h-8 bg-zinc-200 dark:bg-zinc-700 rounded-lg animate-pulse"></div>
                            <div class="w-32 h-8 bg-zinc-200 dark:bg-zinc-700 rounded-lg animate-pulse"></div>
                        </div>
                    @endfor
                </div>

                <div class="flex-1 border-t-2 border-dashed border-zinc-200 dark:border-zinc-700"></div>

                {{-- DEMIES --}}
                <div class="flex flex-col gap-12">
                    <p class="text-[10px] uppercase tracking-widest text-zinc-400 text-center mb-1">Demies</p>
                    <div class="space-y-1">
                        <div class="w-28 h-8 bg-zinc-300 dark:bg-zinc-600 rounded-lg animate-pulse"></div>
                        <div class="w-28 h-8 bg-zinc-300 dark:bg-zinc-600 rounded-lg animate-pulse"></div>
                    </div>
                </div>

                <div class="flex-1 border-t-2 border-dashed border-zinc-200 dark:border-zinc-700"></div>

                {{-- FINALE --}}
                <div class="flex flex-col items-center gap-2">
                    <p class="text-[10px] uppercase tracking-widest text-yellow-500 font-bold text-center mb-1">Finale
                    </p>
                    <div class="w-10 h-10 rounded-full flex items-center justify-center"
                        style="background-color: rgba(254,245,3,0.15); border: 2px dashed #FEF503;">
                        <span class="text-xl">🏆</span>
                    </div>
                </div>

            </div>
        </div>

        @if ($croisements->isEmpty())
            <div class="text-center py-2">
                <p class="text-sm text-zinc-400">
                    Cliquez sur <span class="font-semibold">"Générer les croisements"</span> pour démarrer.
                </p>
            </div>
        @endif

    </flux:card>
</div>
