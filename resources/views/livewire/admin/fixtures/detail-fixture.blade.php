<div class="p-6 space-y-6">

    {{-- BOUTON RETOUR --}}
    <div class="flex flex-col justify-between md:flex-row">
        <flux:button variant="ghost" icon="arrow-left" wire:navigate href="{{ route('admin.matchs.index') }}">
            Retour aux matchs
        </flux:button>
        <flux:button variant="ghost" icon="printer" wire:navigate href="{{ route('admin.matchs.index') }}">
            Imprimer la feuille
        </flux:button>
    </div>

    {{-- HEADER --}}
    <div class="rounded-2xl overflow-hidden shadow border border-zinc-200 dark:border-zinc-700">
        <div class="h-24" style="background-color: #000A67;"></div>
        <div class="px-6 pb-6 bg-white dark:bg-zinc-900">

            {{-- Numéro + statut + bouton --}}
            <div class="flex items-end justify-between -mt-5">
                <span
                    class="inline-flex items-center justify-center w-16 h-16 rounded-full font-black text-xl ring-4 ring-white dark:ring-zinc-900"
                    style="background-color: #000A67; color: #FEF503;">
                    {{ $fixture->num_match ?? '?' }}
                </span>
                <div class="flex items-center gap-3 pb-1">
                    <flux:badge
                        :color="match($fixture->statut->value ?? '') {
                                                'planifie' => 'zinc',
                                                'encours'  => 'blue',
                                                'termine'  => 'green',
                                                'annule'   => 'red',
                                                default    => 'zinc'
                                            }">
                        {{ match ($fixture->statut->value ?? '') {
                            'planifie' => 'Planifié',
                            'encours' => 'En cours',
                            'termine' => 'Terminé',
                            'annule' => 'Annulé',
                            default => '—',
                        } }}
                    </flux:badge>
                    <flux:button size="sm" icon="pencil" wire:click="ouvrirModalEdit({{ $fixture->id }})">
                        Modifier
                    </flux:button>
                </div>
            </div>

            {{-- SCORE PRINCIPAL --}}
            <div class="mt-6 flex flex-col md:flex-row items-center justify-center gap-6">

                {{-- Équipe domicile --}}
                <div class="flex-1 text-center md:text-right">
                    @if ($fixture->equipeDomicile?->logo)
                        <img src="{{ asset('storage/' . $fixture->equipeDomicile->logo) }}"
                            class="w-16 h-16 rounded-xl object-cover mx-auto md:ml-auto md:mr-0 mb-2">
                    @else
                        <div class="w-16 h-16 rounded-xl mx-auto md:ml-auto md:mr-0 mb-2 flex items-center justify-center"
                            style="background-color: #FEF503;">
                            <span class="font-black text-lg" style="color: #000A67;">
                                {{ strtoupper(substr($fixture->equipeDomicile?->nom ?? '?', 0, 2)) }}
                            </span>
                        </div>
                    @endif
                    <p class="font-black text-lg text-zinc-800 dark:text-white">
                        {{ $fixture->equipeDomicile?->nom ?? 'À déterminer' }}
                    </p>
                    <p class="text-xs text-zinc-400">Domicile</p>
                </div>

                {{-- Score --}}
                <div class="flex items-center gap-3 px-6 py-3 rounded-2xl" style="background-color: #000A67;">
                    <span class="text-4xl font-black text-white">
                        {{ $fixture->score_domicile ?? '—' }}
                    </span>
                    <span class="text-xl font-black" style="color: #FEF503;">:</span>
                    <span class="text-4xl font-black text-white">
                        {{ $fixture->score_exterieur ?? '—' }}
                    </span>
                </div>

                {{-- Équipe extérieur --}}
                <div class="flex-1 text-center md:text-left">
                    @if ($fixture->equipeExterieur?->logo)
                        <img src="{{ asset('storage/' . $fixture->equipeExterieur->logo) }}"
                            class="w-16 h-16 rounded-xl object-cover mx-auto md:mr-auto md:ml-0 mb-2">
                    @else
                        <div class="w-16 h-16 rounded-xl mx-auto md:mr-auto md:ml-0 mb-2 flex items-center justify-center"
                            style="background-color: #FEF503;">
                            <span class="font-black text-lg" style="color: #000A67;">
                                {{ strtoupper(substr($fixture->equipeExterieur?->nom ?? '?', 0, 2)) }}
                            </span>
                        </div>
                    @endif
                    <p class="font-black text-lg text-zinc-800 dark:text-white">
                        {{ $fixture->equipeExterieur?->nom ?? 'À déterminer' }}
                    </p>
                    <p class="text-xs text-zinc-400">Extérieur</p>
                </div>
            </div>

            {{-- Infos rapides --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-6">
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-sm font-bold text-zinc-800 dark:text-white">
                        {{ $fixture->date_planifie?->format('d/m/Y') ?? '—' }}
                    </p>
                    <p class="text-xs text-zinc-400 mt-1">Date</p>
                </div>
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-sm font-bold text-zinc-800 dark:text-white">
                        {{ $fixture->date_planifie?->format('H:i') ?? '—' }}
                    </p>
                    <p class="text-xs text-zinc-400 mt-1">Heure</p>
                </div>
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-sm font-bold text-zinc-800 dark:text-white truncate">
                        {{ $fixture->terrain ?? '—' }}
                    </p>
                    <p class="text-xs text-zinc-400 mt-1">Terrain</p>
                </div>
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-sm font-bold text-zinc-800 dark:text-white">
                        {{ $fixture->phase?->nom ?? '—' }}
                    </p>
                    <p class="text-xs text-zinc-400 mt-1">Phase</p>
                </div>
            </div>
        </div>
    </div>

    {{-- CONTENU BAS --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        {{-- BUTS --}}
        <flux:card class="p-4 space-y-3">
            <flux:heading size="sm" class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                Buts ({{ $fixture->buts->count() }})
            </flux:heading>
            @forelse($fixture->buts as $but)
                <div class="flex items-center gap-3 p-2 rounded-xl bg-zinc-50 dark:bg-zinc-800">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center"
                        style="background-color: #000A67;">
                        <flux:icon name="trophy" class="w-4 h-4 text-white" />
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-zinc-800 dark:text-white">
                            {{ $but->joueur?->prenom }} {{ $but->joueur?->nom }}
                        </p>
                        <p class="text-xs text-zinc-400">
                            {{ $but->joueur?->equipe?->nom ?? '—' }}
                        </p>
                    </div>
                    <span class="text-xs font-bold px-2 py-1 rounded-full"
                        style="background-color: #FEF503; color: #000A67;">
                        {{ $but->minute ?? '?' }}'
                    </span>
                </div>
            @empty
                <div class="text-center py-6">
                    <flux:icon name="trophy" class="w-10 h-10 text-zinc-300 mx-auto mb-2" />
                    <flux:text class="text-zinc-400 text-sm">Aucun but enregistré</flux:text>
                </div>
            @endforelse
        </flux:card>

        {{-- CARTONS --}}
        <flux:card class="p-4 space-y-3">
            <flux:heading size="sm" class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                Cartons
            </flux:heading>
            @forelse($fixture->cartons as $carton)
                <div class="flex items-center gap-3 p-2 rounded-xl bg-zinc-50 dark:bg-zinc-800">
                    <div class="w-6 h-8 rounded-sm {{ $carton->type === 'rouge' ? 'bg-red-500' : 'bg-yellow-400' }}">
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-zinc-800 dark:text-white">
                            {{ $carton->joueur?->prenom }} {{ $carton->joueur?->nom }}
                        </p>
                        <p class="text-xs text-zinc-400">
                            {{ $carton->joueur?->equipe?->nom ?? '—' }}
                        </p>
                    </div>
                    <span class="text-xs text-zinc-400">{{ $carton->minute ?? '?' }}'</span>
                </div>
            @empty
                <div class="text-center py-6">
                    <flux:icon name="rectangle-stack" class="w-10 h-10 text-zinc-300 mx-auto mb-2" />
                    <flux:text class="text-zinc-400 text-sm">Aucun carton</flux:text>
                </div>
            @endforelse
        </flux:card>

        {{-- ARBITRE --}}
        <flux:card class="p-4 space-y-3">
            <flux:heading size="sm" class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                Arbitre
            </flux:heading>
            @if ($fixture->arbitre)
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center"
                        style="background-color: #FEF503;">
                        <span class="font-black text-sm" style="color: #000A67;">
                            {{ strtoupper(substr($fixture->arbitre->prenom, 0, 1)) }}{{ strtoupper(substr($fixture->arbitre->nom, 0, 1)) }}
                        </span>
                    </div>
                    <div>
                        <p class="font-semibold text-sm text-zinc-800 dark:text-white">
                            {{ $fixture->arbitre->prenom }} {{ $fixture->arbitre->nom }}
                        </p>
                        <p class="text-xs text-zinc-400">{{ $fixture->arbitre->telephone ?? '—' }}</p>
                    </div>
                </div>
            @else
                <div class="text-center py-6">
                    <flux:icon name="user" class="w-10 h-10 text-zinc-300 mx-auto mb-2" />
                    <flux:text class="text-zinc-400 text-sm">Aucun arbitre assigné</flux:text>
                </div>
            @endif
        </flux:card>

        {{-- INFOS TOURNOI --}}
        <flux:card class="p-4 space-y-3">
            <flux:heading size="sm" class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                Tournoi
            </flux:heading>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-zinc-400">Nom</span>
                    <span class="font-medium text-zinc-700 dark:text-zinc-200">
                        {{ $fixture->tournoi?->nom ?? '—' }}
                    </span>
                </div>
                <flux:separator />
                <div class="flex justify-between">
                    <span class="text-zinc-400">Phase</span>
                    <span class="font-medium text-zinc-700 dark:text-zinc-200">
                        {{ $fixture->phase?->nom ?? '—' }}
                    </span>
                </div>
                <flux:separator />
                <div class="flex justify-between">
                    <span class="text-zinc-400">Date réelle</span>
                    <span class="font-medium text-zinc-700 dark:text-zinc-200">
                        {{ $fixture->date_reelle?->format('d/m/Y H:i') ?? '—' }}
                    </span>
                </div>
            </div>
        </flux:card>

    </div>

    <div style="display: none;">
        @livewire('admin.fixtures.create-fixture')
    </div>
</div>
