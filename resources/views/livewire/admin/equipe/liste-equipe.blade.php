@php
    $filtres = ['' => 'Toutes', 'en_attente' => 'À valider', 'approuve' => 'Inscrites', 'rejete' => 'Refusées'];
@endphp
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="xl">Équipes</flux:heading>
            <flux:text class="mt-1">Les inscriptions en ligne arrivent ici « à valider » ; vérifiez le paiement avant d’inscrire.</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="ouvreModalCreation">Inscrire une équipe</flux:button>
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        <flux:select wire:model.live="tournoi_id" label="Tournoi">
            @foreach ($tournois as $t)
                <option value="{{ $t->id }}">{{ $t->nom }}</option>
            @endforeach
        </flux:select>
        <flux:input wire:model.live.debounce.300ms="recherche" label="Rechercher" icon="magnifying-glass" placeholder="Nom de l’équipe" />
    </div>

    <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrer par statut">
        @foreach ($filtres as $cle => $libelle)
            @php $n = $cle === '' ? $compteurs->sum() : ($compteurs[$cle] ?? 0); @endphp
            <flux:button size="sm" :variant="$statut === $cle ? 'primary' : 'outline'" wire:click="filtrer('{{ $cle }}')">
                {{ $libelle }} <span class="ml-1 tabular-nums opacity-70">{{ $n }}</span>
            </flux:button>
        @endforeach
    </div>

    <flux:card class="p-0">
        @forelse ($equipes as $e)
            @php $p = $e->paiements->sortByDesc('id')->first(); $st = $e->statut->value; @endphp
            <div class="flex flex-wrap items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800/50" wire:key="eq-{{ $e->id }}">
                <x-ms.equipe-logo :equipe="$e" taille="sm" />
                <button type="button" wire:click="voir({{ $e->id }})" class="min-w-0 flex-1 text-left">
                    <p class="truncate text-sm font-semibold hover:underline">{{ $e->nom }}</p>
                    <p class="truncate text-xs text-zinc-500">
                        {{ $e->userPresident?->name ?? 'Sans président' }} · {{ $e->ville?->nom ?? '—' }} · {{ $e->joueurs_count }} joueur{{ $e->joueurs_count > 1 ? 's' : '' }}@if ($e->poule) · {{ $e->poule->nom }}@endif
                    </p>
                </button>
                @if ($p)
                    <flux:badge size="sm" :color="['valide' => 'green', 'en_verification' => 'blue', 'refuse' => 'amber'][$p->statut->value] ?? 'zinc'">Paiement : {{ mb_strtolower($p->statut->label()) }}</flux:badge>
                @endif
                @if ($st === 'en_attente')
                    <flux:button size="sm" variant="primary" wire:click="changerStatut({{ $e->id }}, 'approuve')"
                        :wire:confirm="$p && $p->statut->value !== 'valide' ? 'Le paiement n’est pas validé. Inscrire quand même cette équipe ?' : null">Inscrire</flux:button>
                @else
                    <flux:badge size="sm" :color="$st === 'approuve' ? 'green' : 'red'">{{ $st === 'approuve' ? 'Inscrite' : 'Refusée' }}</flux:badge>
                @endif
                <flux:dropdown align="end">
                    <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Autres actions" />
                    <flux:menu>
                        <flux:menu.item icon="eye" wire:click="voir({{ $e->id }})">Fiche et joueurs</flux:menu.item>
                        <flux:menu.item icon="pencil" wire:click="edit({{ $e->id }})">Modifier</flux:menu.item>
                        <flux:menu.separator />
                        @if ($st !== 'approuve')<flux:menu.item icon="check-badge" wire:click="changerStatut({{ $e->id }}, 'approuve')">Inscrire</flux:menu.item>@endif
                        @if ($st !== 'en_attente')<flux:menu.item icon="clock" wire:click="changerStatut({{ $e->id }}, 'en_attente')">Remettre en attente</flux:menu.item>@endif
                        @if ($st !== 'rejete')<flux:menu.item icon="x-circle" wire:click="changerStatut({{ $e->id }}, 'rejete')" wire:confirm="Refuser l’inscription de {{ $e->nom }} ?">Refuser</flux:menu.item>@endif
                        <flux:menu.separator />
                        <flux:menu.item icon="trash" variant="danger" wire:click="supprimer({{ $e->id }})" wire:confirm="Supprimer {{ $e->nom }} et ses joueurs ?">Supprimer</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>
            </div>
        @empty
            <div class="px-4 py-14 text-center">
                <flux:icon name="user-group" class="mx-auto mb-3 size-10 text-zinc-300" />
                <flux:heading>Aucune équipe dans cette liste</flux:heading>
                <flux:text class="mt-1">Les équipes s’inscrivent en ligne quand le tournoi a ses inscriptions ouvertes, ou vous pouvez les inscrire ici.</flux:text>
            </div>
        @endforelse
    </flux:card>

    @if ($equipes->hasPages())
        {{ $equipes->links() }}
    @endif

    <livewire:admin.equipes.create-equipe />
</div>
