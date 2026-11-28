<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Licences</flux:heading>
            <flux:text class="mt-1 max-w-2xl">Chaque licence a une page publique de vérification avec QR code, que le joueur peut partager ou imprimer.</flux:text>
        </div>
        @if ($tournoi)
            <flux:button variant="primary" icon="identification" wire:click="generer" wire:confirm="Créer les licences manquantes des joueurs des équipes inscrites ?">Créer les licences manquantes</flux:button>
        @endif
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        <flux:select wire:model.live="tournoi" label="Tournoi">
            <flux:select.option value="">Tous les tournois</flux:select.option>
            @foreach ($tournois as $t)<flux:select.option value="{{ $t->id }}">{{ $t->nom }}</flux:select.option>@endforeach
        </flux:select>
        <flux:input wire:model.live.debounce.300ms="recherche" label="Rechercher" placeholder="Nom, équipe ou n° de licence" icon="magnifying-glass" />
    </div>

    <flux:card class="p-0">
        @forelse ($licences as $l)
            <div class="flex flex-wrap items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 dark:border-zinc-800" wire:key="l-{{ $l->id }}">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium">{{ $l->joueur?->prenom }} {{ $l->joueur?->nom }}</p>
                    <flux:text class="text-xs">{{ $l->equipe?->nom }} — <span class="font-mono">{{ $l->numero_licence }}</span>@if ($l->expire_at) — jusqu’au {{ $l->expire_at->format('d/m/Y') }}@endif</flux:text>
                </div>
                <flux:badge size="sm" :color="['active' => 'green', 'suspendu' => 'red', 'expire' => 'zinc'][$l->statut->value]">{{ ['active' => 'Active', 'suspendu' => 'Suspendue', 'expire' => 'Expirée'][$l->statut->value] }}</flux:badge>
                <flux:dropdown>
                    <flux:button size="xs" variant="ghost" icon="ellipsis-horizontal" aria-label="Actions" />
                    <flux:menu>
                        <flux:menu.item icon="arrow-top-right-on-square" :href="route('licences.show', $l->numero_licence)" target="_blank">Voir la carte</flux:menu.item>
                        @foreach (['active' => 'Activer', 'suspendu' => 'Suspendre', 'expire' => 'Marquer expirée'] as $s => $lib)
                            @if ($l->statut->value !== $s)<flux:menu.item wire:click="changerStatut({{ $l->id }}, '{{ $s }}')">{{ $lib }}</flux:menu.item>@endif
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
            </div>
        @empty
            <flux:text class="px-4 py-10 text-center">Aucune licence. Choisissez un tournoi puis « Créer les licences manquantes ».</flux:text>
        @endforelse
    </flux:card>
    {{ $licences->links() }}
</div>
