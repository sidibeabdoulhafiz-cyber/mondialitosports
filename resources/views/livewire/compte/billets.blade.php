<div>
    <x-espace.entete titre="Mes billets" sous-titre="Un QR code par personne. Présentez-le à l’entrée : il ne sert qu’une fois.">
        <a href="{{ route('billetterie') }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center rounded-full bg-ms-bleu px-5 text-sm font-bold text-white hover:bg-ms-navy">Acheter des billets</a>
    </x-espace.entete>

    <x-espace.outils placeholder="Rechercher un billet, un nom, un numéro…" :nb-masques="count($masques)" />

    {{-- Filtre par état --}}
    <div class="ms-defile -mx-4 mb-4 flex gap-2 overflow-x-auto px-4" role="group" aria-label="Filtrer par état">
        @foreach (['tous' => 'Tous', 'valide' => 'Valides', 'utilise' => 'Utilisés', 'annule' => 'Annulés'] as $cle => $libelle)
            <button type="button" wire:click="$set('etat', '{{ $cle }}')" @if ($etat === $cle) aria-pressed="true" @endif
                class="ms-focus inline-flex min-h-10 shrink-0 items-center gap-2 rounded-full px-4 text-sm font-semibold transition {{ $etat === $cle ? 'bg-ms-navy text-white' : 'bg-white text-ms-navy ring-1 ring-ms-ligne hover:bg-ms-ciel' }}">
                {{ $libelle }}
                @if ($cle !== 'tous' && ($compteurs[$cle] ?? 0))<span class="rounded-full px-1.5 text-xs {{ $etat === $cle ? 'bg-white/20' : 'bg-[#F3F5FC]' }}">{{ $compteurs[$cle] }}</span>@endif
            </button>
        @endforeach
    </div>

    <div class="space-y-3" wire:loading.class="opacity-60" wire:target="recherche, etat, voirMasques">
        @forelse ($billets as $b)
            @php $masque = in_array($b->id, $masques, true); $f = $b->offre?->fixture; @endphp
            <article wire:key="b-{{ $b->id }}" class="flex flex-col gap-3 rounded-3xl bg-white p-4 ring-1 ring-ms-ligne sm:flex-row sm:items-center {{ $masque ? 'opacity-60' : '' }}">
                <a href="{{ route('billets.show', $b) }}" wire:navigate class="ms-focus flex min-w-0 flex-1 items-center gap-4 rounded-2xl">
                    <span class="grid size-14 shrink-0 place-items-center rounded-2xl {{ $b->statut === 'valide' ? 'bg-ms-navy text-ms-jaune' : 'bg-[#F3F5FC] text-ms-gris' }}" aria-hidden="true">
                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM14 18h2v2"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate font-bold">{{ $b->offre?->libelle }}</span>
                        <span class="block truncate text-sm text-ms-gris">{{ $b->titulaire }} · <span class="font-mono">{{ $b->numero }}</span></span>
                        <span class="block truncate text-xs text-ms-gris">
                            {{ $b->offre?->tournoi?->nom }}@if ($f?->date_planifie) · {{ $f->date_planifie->translatedFormat('D j M, H\hi') }}@endif
                        </span>
                    </span>
                </a>
                <div class="flex items-center justify-between gap-2 sm:justify-end">
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ ['valide' => 'bg-green-100 text-green-800', 'utilise' => 'bg-[#F3F5FC] text-ms-gris', 'annule' => 'bg-red-100 text-red-800'][$b->statut] ?? '' }}">{{ $b->statutLabel() }}</span>
                    <x-espace.bouton-masquer :id="$b->id" :masque="$masque" />
                </div>
            </article>
        @empty
            @if ($recherche !== '' || $etat !== 'tous')
                <x-espace.vide titre="Aucun billet ne correspond">Essayez un autre mot ou un autre filtre.</x-espace.vide>
            @else
                <x-espace.vide titre="Pas encore de billet" :lien="route('billetterie')" libelle-lien="Voir la billetterie">Vos billets apparaissent ici dès que le paiement est validé.</x-espace.vide>
            @endif
        @endforelse
    </div>

    <div class="mt-6">{{ $billets->links(data: ['scrollTo' => '#contenu']) }}</div>
</div>
