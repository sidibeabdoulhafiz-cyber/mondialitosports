@php
    $filtres = ['' => 'Tous', 'en_cours' => 'En cours', 'ouvert' => 'Inscriptions ouvertes', 'brouillon' => 'Brouillons', 'termine' => 'Terminés'];
    $couleurs = ['brouillon' => 'zinc', 'ouvert' => 'green', 'en_cours' => 'blue', 'termine' => 'zinc'];
    $libelles = ['brouillon' => 'Brouillon', 'ouvert' => 'Inscriptions ouvertes', 'en_cours' => 'En cours', 'termine' => 'Terminé'];
@endphp
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="xl">Tournois</flux:heading>
            <flux:text class="mt-1">Ouvrez un tournoi pour suivre ses étapes : inscriptions, poules, matchs, phase finale.</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="ouvrirModal()">Créer un tournoi</flux:button>
    </div>

    <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrer par statut">
        @foreach ($filtres as $cle => $libelle)
            @php $n = $cle === '' ? $compteurs->sum() : ($compteurs[$cle] ?? 0); @endphp
            @if ($cle === '' || $n > 0)
                <flux:button size="sm" :variant="$statut === $cle ? 'primary' : 'outline'" wire:click="filtrer('{{ $cle }}')">
                    {{ $libelle }} <span class="ml-1 tabular-nums opacity-70">{{ $n }}</span>
                </flux:button>
            @endif
        @endforeach
    </div>

    <div class="grid gap-3">
        @forelse ($tournois as $t)
            @php
                $s = $t->statut->value;
                $pct = $t->matchs ? round($t->joues * 100 / $t->matchs) : 0;
            @endphp
            <flux:card class="p-0 {{ $courant === $t->id ? 'ring-2 ring-[#0C00FF]/40' : '' }}" wire:key="t-{{ $t->id }}">
                <div class="flex flex-col gap-4 p-4 lg:flex-row lg:items-center">
                    {{-- Identité --}}
                    <a href="{{ route('admin.tournois.detail', $t) }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3">
                        @if ($t->logo)
                            <img src="{{ asset('storage/'.$t->logo) }}" alt="" class="size-12 shrink-0 rounded-xl object-cover">
                        @else
                            <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-[#000A67] text-[#FEF503]"><flux:icon name="trophy" class="size-6" /></span>
                        @endif
                        <span class="min-w-0">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="truncate font-semibold text-zinc-900 dark:text-white">{{ $t->nom }}</span>
                                <flux:badge size="sm" :color="$couleurs[$s] ?? 'zinc'">{{ $libelles[$s] ?? $s }}</flux:badge>
                                @if ($t->mis_en_avant)<flux:badge size="sm" color="yellow" icon="star">Tournoi actif du site</flux:badge>@endif
                            </span>
                            <span class="mt-0.5 block truncate text-sm text-zinc-500">
                                {{ $t->date_debut?->translatedFormat('j M') }} → {{ $t->date_fin?->translatedFormat('j M Y') }}
                                · {{ $t->ville?->nom ?? '—' }}
                                · {{ $t->est_mondialito ? 'Appartient à Mondialito Sports' : 'Appartient à '.($t->organisateur ?: '—') }}
                            </span>
                        </span>
                    </a>

                    {{-- Avancement --}}
                    <dl class="grid grid-cols-3 gap-2 text-center text-sm lg:w-80">
                        <div class="rounded-lg bg-zinc-50 px-2 py-1.5 dark:bg-zinc-800">
                            <dt class="text-xs text-zinc-500">Équipes</dt>
                            <dd class="font-semibold tabular-nums {{ $t->approuvees > $t->max_equipe ? 'text-amber-600' : '' }}">{{ $t->approuvees }} / {{ $t->max_equipe }}</dd>
                        </div>
                        <div class="rounded-lg px-2 py-1.5 {{ $t->en_attente ? 'bg-blue-50 text-blue-800 dark:bg-blue-500/10 dark:text-blue-200' : 'bg-zinc-50 dark:bg-zinc-800' }}">
                            <dt class="text-xs {{ $t->en_attente ? '' : 'text-zinc-500' }}">À valider</dt>
                            <dd class="font-semibold tabular-nums">{{ $t->en_attente }}</dd>
                        </div>
                        <div class="rounded-lg bg-zinc-50 px-2 py-1.5 dark:bg-zinc-800">
                            <dt class="text-xs text-zinc-500">Matchs joués</dt>
                            <dd class="font-semibold tabular-nums">{{ $t->joues }} / {{ $t->matchs }}</dd>
                            @if ($t->matchs)<div class="mx-auto mt-1 h-1 w-16 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700"><div class="h-full bg-[#0C00FF]" style="width: {{ $pct }}%"></div></div>@endif
                        </div>
                    </dl>

                    {{-- Actions --}}
                    <div class="flex shrink-0 items-center gap-1">
                        <flux:button size="sm" variant="primary" :href="route('admin.tournois.detail', $t)" wire:navigate>Gérer</flux:button>
                        <flux:button size="sm" variant="ghost" icon="pencil" wire:click="edit({{ $t->id }})">Modifier</flux:button>
                        <flux:dropdown align="end">
                            <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Autres actions" />
                            <flux:menu>
                                @if ($s === 'brouillon')<flux:menu.item icon="lock-open" wire:click="changerStatut({{ $t->id }}, 'ouvert')">Ouvrir les inscriptions (publier)</flux:menu.item>@endif
                                @if (in_array($s, ['brouillon', 'ouvert'], true))<flux:menu.item icon="play" wire:click="changerStatut({{ $t->id }}, 'en_cours')">Démarrer le tournoi</flux:menu.item>@endif
                                @if ($s === 'en_cours')<flux:menu.item icon="flag" wire:click="changerStatut({{ $t->id }}, 'termine')" wire:confirm="Terminer {{ $t->nom }} ?">Terminer le tournoi</flux:menu.item>@endif
                                @if ($s !== 'brouillon' && ! $t->mis_en_avant)<flux:menu.item icon="star" wire:click="mettreEnAvant({{ $t->id }})">Mettre en avant sur le site</flux:menu.item>@endif
                                @if ($s !== 'brouillon')<flux:menu.item icon="arrow-top-right-on-square" :href="route('tournois.show', $t)" target="_blank">Voir sur le site</flux:menu.item>@endif
                                @if ($s === 'termine')<flux:menu.item icon="arrow-uturn-left" wire:click="changerStatut({{ $t->id }}, 'en_cours')">Rouvrir (remettre en cours)</flux:menu.item>@endif
                                <flux:menu.separator />
                                <flux:menu.item icon="trash" variant="danger" wire:click="supprimer({{ $t->id }})" wire:confirm="Supprimer {{ $t->nom }} ? Possible seulement s’il n’a ni équipe ni match.">Supprimer</flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    </div>
                </div>
            </flux:card>
        @empty
            <flux:card class="py-14 text-center">
                <flux:icon name="trophy" class="mx-auto mb-3 size-10 text-zinc-300" />
                <flux:heading>Aucun tournoi dans cette liste</flux:heading>
                <flux:text class="mt-1">Créez un tournoi : il reste en brouillon (invisible sur le site) jusqu’à l’ouverture des inscriptions.</flux:text>
            </flux:card>
        @endforelse
    </div>

    @if ($tournois->hasPages())
        {{ $tournois->links() }}
    @endif

    <livewire:admin.tournois.create-tournoi />
</div>
