<div>
    <x-espace.entete titre="Mes paiements" sous-titre="Les achats à régler apparaissent en premier." />

    @error('annulation')<p class="mb-4 rounded-2xl bg-red-50 px-4 py-3 text-sm font-medium text-red-800 ring-1 ring-red-200" role="alert">{{ $message }}</p>@enderror

    <x-espace.outils placeholder="Référence, montant, objet…" :nb-masques="count($masques)" />

    <div class="ms-defile -mx-4 mb-4 flex gap-2 overflow-x-auto px-4" role="group" aria-label="Filtrer par état">
        @foreach (['tous' => 'Tous', 'a_regler' => 'À régler', 'verification' => 'En vérification', 'valide' => 'Validés', 'annule' => 'Annulés'] as $cle => $libelle)
            <button type="button" wire:click="$set('etat', '{{ $cle }}')" @if ($etat === $cle) aria-pressed="true" @endif
                class="ms-focus inline-flex min-h-10 shrink-0 items-center rounded-full px-4 text-sm font-semibold transition {{ $etat === $cle ? 'bg-ms-navy text-white' : 'bg-white text-ms-navy ring-1 ring-ms-ligne hover:bg-ms-ciel' }}">{{ $libelle }}</button>
        @endforeach
    </div>

    <div class="space-y-3" wire:loading.class="opacity-60" wire:target="recherche, etat, voirMasques">
        @forelse ($paiements as $p)
            <x-espace.paiement :p="$p" :masque="in_array($p->id, $masques, true)" wire:key="p-{{ $p->id }}" />
        @empty
            @if ($recherche !== '' || $etat !== 'tous')
                <x-espace.vide titre="Aucun paiement ne correspond">Essayez un autre mot ou un autre filtre.</x-espace.vide>
            @else
                <x-espace.vide titre="Aucun paiement pour le moment">Vos achats de billets, licences, votes et inscriptions s’afficheront ici.</x-espace.vide>
            @endif
        @endforelse
    </div>

    <div class="mt-6">{{ $paiements->links(data: ['scrollTo' => '#contenu']) }}</div>
</div>
