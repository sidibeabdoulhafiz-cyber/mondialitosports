@props(['paiement', 'action' => 'annuler', 'compact' => false])
{{-- « Annuler cet achat » : demande une confirmation sur place, puis appelle l'action Livewire. --}}
<div x-data="{ confirmer: false }" {{ $attributes->class('print:hidden') }}>
    <button type="button" x-show="!confirmer" x-on:click="confirmer = true"
        class="ms-focus {{ $compact ? 'min-h-10 px-3 text-sm' : 'min-h-11 w-full px-5' }} rounded-full font-semibold text-ms-direct ring-1 ring-ms-direct/30 hover:bg-red-50">
        Annuler {{ $compact ? '' : 'cet achat' }}
    </button>
    <div x-show="confirmer" x-cloak class="rounded-2xl bg-red-50 p-4 text-sm text-red-900 ring-1 ring-red-200" role="alertdialog" aria-label="Confirmer l’annulation">
        <p class="font-semibold">Annuler « {{ $paiement->libelle() }} » ?</p>
        <p class="mt-1">@if ($paiement->objet === 'inscription') L’équipe sera retirée du tournoi. @elseif ($paiement->objet === 'ticket') Les places réservées seront libérées. @endif Ne le faites pas si vous avez déjà payé avec Wave.</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" wire:click="{{ $action }}" wire:loading.attr="disabled" class="ms-focus min-h-10 rounded-full bg-ms-direct px-4 font-bold text-white hover:brightness-95 disabled:opacity-60">Oui, annuler</button>
            <button type="button" x-on:click="confirmer = false" class="ms-focus min-h-10 rounded-full bg-white px-4 font-semibold text-ms-navy ring-1 ring-ms-ligne">Non, garder</button>
        </div>
    </div>
</div>
