<div class="space-y-6">
    <div class="space-y-6">

        {{-- ── TITRE ──────────────────────────────────────────────────── --}}
        <div>
            <flux:heading size="xl" class="font-bold">Dashboard</flux:heading>
            <flux:text class="text-zinc-500 dark:text-zinc-400">
                Bienvenue, {{ auth()->user()->name }} 👋
            </flux:text>
        </div>

        {{-- ── 4 CARTES STATS ─────────────────────────────────────────── --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            {{-- Tournois actifs --}}
            <div
                class="rounded-xl border border-zinc-200 dark:border-zinc-700
                    bg-white dark:bg-zinc-900 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <flux:text class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                        Tournois actifs
                    </flux:text>
                    <div
                        class="w-9 h-9 bg-orange-100 dark:bg-orange-500/20 rounded-lg
                            flex items-center justify-center">
                        <flux:icon name="trophy" class="w-5 h-5 text-orange-500" />
                    </div>
                </div>
                <flux:heading size="xl" class="font-bold text-2xl">
                    {{ $totalTournoisActifs }}
                </flux:heading>
                <flux:text class="text-xs text-zinc-400">
                    Tournois en cours ou ouverts
                </flux:text>
            </div>

            {{-- Équipes --}}
            <div
                class="rounded-xl border border-zinc-200 dark:border-zinc-700
                    bg-white dark:bg-zinc-900 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <flux:text class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                        Équipes
                    </flux:text>
                    <div
                        class="w-9 h-9 bg-blue-100 dark:bg-blue-500/20 rounded-lg
                            flex items-center justify-center">
                        <flux:icon name="users" class="w-5 h-5 text-blue-500" />
                    </div>
                </div>
                <flux:heading size="xl" class="font-bold text-2xl">
                    {{ $totalEquipes }}
                </flux:heading>
                <flux:text class="text-xs text-zinc-400">
                    Équipes approuvées
                </flux:text>
            </div>

            {{-- Matchs --}}
            <div
                class="rounded-xl border border-zinc-200 dark:border-zinc-700
                    bg-white dark:bg-zinc-900 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <flux:text class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                        Matchs
                    </flux:text>
                    <div
                        class="w-9 h-9 bg-green-100 dark:bg-green-500/20 rounded-lg
                            flex items-center justify-center">
                        <flux:icon name="calendar" class="w-5 h-5 text-green-500" />
                    </div>
                </div>
                <flux:heading size="xl" class="font-bold text-2xl">
                    {{ $totalMatchs }}
                </flux:heading>
                <flux:text class="text-xs text-zinc-400">
                    Total des matchs planifiés
                </flux:text>
            </div>

            {{-- Paiements --}}
            <div
                class="rounded-xl border border-zinc-200 dark:border-zinc-700
                    bg-white dark:bg-zinc-900 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <flux:text class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                        Revenus
                    </flux:text>
                    <div
                        class="w-9 h-9 bg-purple-100 dark:bg-purple-500/20 rounded-lg
                            flex items-center justify-center">
                        <flux:icon name="credit-card" class="w-5 h-5 text-purple-500" />
                    </div>
                </div>
                <flux:heading size="xl" class="font-bold text-2xl">
                    {{ number_format($totalPaiements, 0, ',', ' ') }}
                </flux:heading>
                <flux:text class="text-xs text-zinc-400">
                    FCFA confirmés
                </flux:text>
            </div>

        </div>

        {{-- ── WIDGETS BAS ─────────────────────────────────────────────── --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- Équipes en attente --}}
            <div
                class="rounded-xl border border-zinc-200 dark:border-zinc-700
                    bg-white dark:bg-zinc-900">

                <div
                    class="p-5 border-b border-zinc-200 dark:border-zinc-700
                        flex items-center justify-between">
                    <flux:heading size="sm" class="font-bold">
                        Équipes en attente
                    </flux:heading>
                    @if ($equipesEnAttente->count() > 0)
                        <flux:badge color="orange">
                            {{ $equipesEnAttente->count() }}
                        </flux:badge>
                    @endif
                </div>

                @if ($equipesEnAttente->isEmpty())
                    <div class="p-12 text-center space-y-3">
                        <div
                            class="w-12 h-12 bg-green-100 dark:bg-green-500/20 rounded-full
                                flex items-center justify-center mx-auto">
                            <flux:icon name="check" class="w-6 h-6 text-green-500" />
                        </div>
                        <flux:text class="text-zinc-400">
                            Aucune équipe en attente
                        </flux:text>
                    </div>
                @else
                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($equipesEnAttente as $equipe)
                            <div
                                class="p-4 flex items-center justify-between
                                hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors">

                                <div class="flex items-center gap-3">
                                    {{-- Avatar équipe --}}
                                    <div
                                        class="w-9 h-9 bg-orange-100 dark:bg-orange-500/20 rounded-lg
                                        flex items-center justify-center flex-shrink-0">
                                        <span class="text-orange-600 font-bold text-sm">
                                            {{ substr($equipe->nom, 0, 1) }}
                                        </span>
                                    </div>
                                    <div>
                                        <flux:text class="font-semibold text-sm text-zinc-800 dark:text-white">
                                            {{ $equipe->nom }}
                                        </flux:text>
                                        <flux:text class="text-xs text-zinc-400">
                                            {{ $equipe->tournoi->nom }}
                                            · {{ $equipe->userPresident?->name ?? 'Président non défini' }}

                                        </flux:text>
                                    </div>
                                </div>

                                {{-- Actions --}}
                                <div class="flex items-center gap-2">
                                    <flux:button size="sm" variant="filled"
                                        class="bg-green-500 hover:bg-green-600 text-white"
                                        wire:click="demandeApprobation({{ $equipe->id }}, 'approuve')">
                                        Approuver
                                    </flux:button>
                                    <flux:button size="sm" variant="filled"
                                        class="bg-green-500 hover:bg-green-600 text-white"
                                        wire:click="demandeApprobation({{ $equipe->id }}, 'rejete')">
                                        Rejeter
                                    </flux:button>
                                   
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Dernières actualités --}}
            <div
                class="rounded-xl border border-zinc-200 dark:border-zinc-700
                    bg-white dark:bg-zinc-900">

                <div
                    class="p-5 border-b border-zinc-200 dark:border-zinc-700
                        flex items-center justify-between">
                    <flux:heading size="sm" class="font-bold">
                        Dernières actualités
                    </flux:heading>
                    <flux:button size="sm" variant="ghost" href="#" wire:navigate>
                        Voir tout
                    </flux:button>
                </div>

                @if ($dernieresActualites->isEmpty())
                    <div class="p-12 text-center">
                        <flux:text class="text-zinc-400">
                            Aucune actualité publiée
                        </flux:text>
                    </div>
                @else
                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($dernieresActualites as $actu)
                            <div
                                class="p-4 flex items-start gap-3
                                hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors">

                                {{-- Image --}}
                                <div
                                    class="w-12 h-12 rounded-lg bg-zinc-100 dark:bg-zinc-800
                                    flex-shrink-0 overflow-hidden">
                                    @if ($actu->image)
                                        <img src="{{ asset('storage/' . $actu->image) }}"
                                            class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center">
                                            <flux:icon name="newspaper" class="w-5 h-5 text-zinc-400" />
                                        </div>
                                    @endif
                                </div>

                                <div class="flex-1 min-w-0">
                                    <flux:text
                                        class="font-semibold text-sm text-zinc-800
                                             dark:text-white truncate">
                                        {{ $actu->titre }}
                                    </flux:text>
                                    <flux:text class="text-xs text-zinc-400 mt-0.5">
                                        {{ $actu->user->name }}
                                        · {{ $actu->published_at?->diffForHumans() ?? '—' }}
                                    </flux:text>
                                    @if ($actu->categorie)
                                        <flux:badge size="sm" class="mt-1">
                                            {{ $actu->categorie }}
                                        </flux:badge>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>
    </div>
    <livewire:admin.equipe.liste-equipes />

</div>
