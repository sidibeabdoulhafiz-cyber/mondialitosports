<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
    <h1 class="ms-titre text-4xl">Billetterie</h1>
    <p class="mt-2 max-w-2xl text-ms-gris">Réservez votre place, payez avec Wave et présentez votre billet à QR code à l’entrée.</p>
    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($offres as $o)
            @include('livewire.billetterie.partials.carte-offre', ['o' => $o])
        @empty
            <p class="ms-carte px-6 py-10 text-center text-ms-gris sm:col-span-2 lg:col-span-3">Aucun billet en vente pour le moment.</p>
        @endforelse
    </div>
</div>
