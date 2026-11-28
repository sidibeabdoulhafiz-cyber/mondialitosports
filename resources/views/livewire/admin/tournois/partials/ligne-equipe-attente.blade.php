@php $p = $e->paiements->sortByDesc('id')->first(); @endphp
<div class="flex flex-wrap items-center gap-3 border-b border-zinc-100 px-4 py-2.5 last:border-0 dark:border-zinc-800" wire:key="att-{{ $e->id }}">
    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-semibold">{{ $e->nom }}</p>
        <p class="truncate text-xs text-zinc-500">{{ $e->userPresident?->name ?? '—' }} · inscrite {{ $e->created_at?->diffForHumans() }}
            @if ($p) · paiement {{ mb_strtolower($p->statut->label()) }}@endif</p>
    </div>
    <flux:button size="xs" variant="primary" wire:click="decider({{ $e->id }}, 'approuve')"
        :wire:confirm="$p && $p->statut->value !== 'valide' ? 'Le paiement n’est pas validé. Inscrire quand même cette équipe ?' : null">Inscrire</flux:button>
    <flux:button size="xs" variant="ghost" wire:click="decider({{ $e->id }}, 'rejete')" wire:confirm="Refuser l’inscription de {{ $e->nom }} ?">Refuser</flux:button>
</div>
