<div class="p-4 md:p-6 space-y-6">


    <div class="flex items-center justify-between mb-4">

        <!-- 🔙 Bouton retour -->
        <flux:button variant="ghost" icon="arrow-left" href="{{ route('admin.equipe.index') }}">
            Retour à la liste
        </flux:button>

        <!-- 🏷️ Titre -->
        <div class="text-right">
            <flux:heading size="lg" class="font-bold">
                Détail de l'equipe
            </flux:heading>

            <flux:text class="text-sm text-zinc-400">
                Gestion complète de l'equipe
            </flux:text>
        </div>
    </div>
    {{-- HEADER --}}
    <div class="rounded-2xl overflow-hidden shadow border border-zinc-200 dark:border-zinc-700">

        {{-- Bannière simple --}}
        <div class="h-24" style="background-color: #000A67;"></div>

        {{-- Infos principales --}}
        <div class="px-6 pb-6 bg-white dark:bg-zinc-900">
            <div class="flex flex-col md:flex-row md:items-end gap-4 -mt-12">

                {{-- Logo --}}
                @if ($equipe->logo)
                    <img src="{{ asset('storage/' . $equipe->logo) }}"
                        class="w-24 h-24 rounded-2xl object-cover ring-4 ring-white dark:ring-zinc-900 shadow-lg">
                @else
                    <div class="w-24 h-24 rounded-2xl ring-4 ring-white dark:ring-zinc-900 shadow-lg flex items-center justify-center"
                        style="background-color: #FEF503;">
                        <span class="text-3xl font-black" style="color: #000A67;">
                            {{ strtoupper(substr($equipe->nom, 0, 2)) }}
                        </span>
                    </div>
                @endif

                {{-- Nom + badge + bouton --}}
                <div class="flex-1 pb-1">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div>
                            <h1 class="text-xl font-black text-zinc-800 dark:text-white">
                                {{ $equipe->nom }}
                            </h1>
                            <p class="text-sm text-zinc-400">
                                {{ $equipe->ville?->nom ?? '—' }}
                                @if ($equipe->poule)
                                    · Poule {{ $equipe->poule->nom }}
                                @endif
                            </p>
                        </div>

                        <div class="flex items-center gap-3">
                            <flux:badge
                                :color="match($equipe->statut->value ?? '') {
                                                            'approuve' => 'green',
                                                            'en_attente' => 'yellow',
                                                            'rejete' => 'red',
                                                            default => 'zinc'
                                                        }">
                                {{ $equipe->statut_label }}
                            </flux:badge>

                            <flux:button size="sm" icon="pencil" wire:click="ouvrirModalEdit">
                                Modifier
                            </flux:button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Stats --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-6">
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-2xl font-black text-zinc-800 dark:text-white">
                        {{ $equipe->joueurs->count() }}
                    </p>
                    <p class="text-xs text-zinc-400 uppercase tracking-wider mt-1">Joueurs</p>
                </div>
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-2xl font-black text-orange-500">
                        {{ $equipe->buts->count() }}
                    </p>
                    <p class="text-xs text-zinc-400 uppercase tracking-wider mt-1">Buts</p>
                </div>
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-2xl font-black text-yellow-500">
                        {{ $equipe->cartons->where('type', 'jaune')->count() }}
                    </p>
                    <p class="text-xs text-zinc-400 uppercase tracking-wider mt-1">C. Jaunes</p>
                </div>
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-2xl font-black text-red-500">
                        {{ $equipe->cartons->where('type', 'rouge')->count() }}
                    </p>
                    <p class="text-xs text-zinc-400 uppercase tracking-wider mt-1">C. Rouges</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════ --}}
    {{-- CONTENU BAS                     --}}
    {{-- ═══════════════════════════════ --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        {{-- LISTE DES JOUEURS --}}
        <flux:card class="p-4 space-y-4">
            <div class="flex items-center justify-between">
                <flux:heading size="sm" class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                    Joueurs ({{ $equipe->joueurs->count() }})
                </flux:heading>
            </div>

            <div class="space-y-2">
                @forelse ($equipe->joueurs as $joueur)
                    <div
                        class="flex items-center gap-3 p-2 rounded-xl hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors">

                        {{-- Avatar --}}
                        @if ($joueur->photo)
                            <img src="{{ asset('storage/' . $joueur->photo) }}"
                                class="w-9 h-9 rounded-full object-cover ring-2 ring-orange-200">
                        @else
                            <div
                                class="w-9 h-9 rounded-full bg-orange-100 dark:bg-orange-500/20 ring-2 ring-orange-200 flex items-center justify-center">
                                <span class="text-xs font-bold text-orange-500">
                                    {{ strtoupper(substr($joueur->prenom, 0, 1)) }}{{ strtoupper(substr($joueur->nom, 0, 1)) }}
                                </span>
                            </div>
                        @endif

                        {{-- Infos --}}
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-zinc-800 dark:text-white truncate">
                                {{ $joueur->prenom }} {{ $joueur->nom }}
                            </p>
                            <p class="text-xs text-zinc-400">{{ $joueur->poste?->nom ?? '—' }}</p>
                        </div>

                        {{-- Numéro --}}
                        <span
                            class="w-7 h-7 rounded-full bg-zinc-100 dark:bg-zinc-700 flex items-center justify-center text-xs font-bold text-zinc-600 dark:text-zinc-300">
                            {{ $joueur->dorsard ?? '?' }}
                        </span>
                    </div>
                @empty
                    <div class="text-center py-8">
                        <flux:icon name="user-group" class="w-10 h-10 text-zinc-300 mx-auto mb-2" />
                        <flux:text class="text-zinc-400 text-sm">Aucun joueur</flux:text>
                    </div>
                @endforelse
            </div>
        </flux:card>

        {{-- MATCHS --}}
        <flux:card class="p-4 space-y-4">
            <flux:heading size="sm" class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                Matchs
            </flux:heading>

            <div class="space-y-3">
                @forelse ($fixtures as $fixture)
                    <div class="p-3 rounded-xl bg-zinc-50 dark:bg-zinc-800 space-y-2">

                        {{-- Date + statut --}}
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-zinc-400">
                                {{ $fixture->date_planifie?->format('d/m/Y') ?? '—' }}
                            </span>
                            <flux:badge
                                :color="match($fixture->statut->value ?? '') {
                                                                'planifie' => 'zinc',
                                                                'en_cours' => 'blue',
                                                                'termine' => 'green',
                                                                default => 'zinc'
                                                            }"
                                size="sm">
                                {{ $fixture->statut->value ?? '—' }}
                            </flux:badge>
                        </div>

                        {{-- Score --}}
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-zinc-800 dark:text-white truncate flex-1 text-right">
                                {{ $fixture->equipeDomicile?->nom ?? '—' }}
                            </p>
                            <div class="flex items-center gap-2 px-3 py-1 bg-zinc-900 rounded-lg">
                                <span class="text-white font-black text-sm">
                                    {{ $fixture->score_domicile ?? '—' }}
                                </span>
                                <span class="text-zinc-500 text-xs">vs</span>
                                <span class="text-white font-black text-sm">
                                    {{ $fixture->score_exterieur ?? '—' }}
                                </span>
                            </div>
                            <p class="text-sm font-semibold text-zinc-800 dark:text-white truncate flex-1">
                                {{ $fixture->equipeExterieur?->nom ?? '—' }}
                            </p>
                        </div>

                        {{-- Terrain --}}
                        @if ($fixture->terrain)
                            <p class="text-xs text-zinc-400 flex items-center gap-1">
                                <flux:icon name="map-pin" class="w-3 h-3" />
                                {{ $fixture->terrain }}
                            </p>
                        @endif
                    </div>
                @empty
                    <div class="text-center py-8">
                        <flux:icon name="calendar" class="w-10 h-10 text-zinc-300 mx-auto mb-2" />
                        <flux:text class="text-zinc-400 text-sm">Aucun match planifié</flux:text>
                    </div>
                @endforelse
            </div>
        </flux:card>

    </div>
</div>
