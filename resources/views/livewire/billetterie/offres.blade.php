<div class="ms-page">
    <header class="bg-ms-navy text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
            <h1 class="ms-titre text-4xl sm:text-5xl">Billetterie</h1>
            <p class="mt-3 max-w-2xl text-white/80">
                Réservez votre place, payez en ligne (Wave, Orange Money, MTN, Moov ou carte) et recevez un billet nominatif avec QR code, à présenter à l’entrée.
            </p>
        </div>
    </header>

    <div class="mx-auto max-w-6xl space-y-10 px-4 py-10 sm:px-6 sm:py-14">
        @forelse ($groupes as $tournoi => $offres)
            <section aria-label="{{ $tournoi }}">
                <h2 class="ms-titre text-2xl sm:text-3xl">{{ $tournoi }}</h2>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($offres as $o)
                        @include('livewire.billetterie.partials.carte-offre', ['o' => $o])
                    @endforeach
                </div>
            </section>
        @empty
            <div class="ms-carte px-6 py-14 text-center">
                <p class="font-semibold">Aucun billet en vente pour le moment.</p>
                <p class="mt-1 text-sm text-ms-gris">Les prochaines ventes sont annoncées dans nos actualités et sur notre page Facebook.</p>
                <a href="{{ route('actualites') }}" wire:navigate class="ms-lien mt-4 inline-block text-sm">Voir les actualités</a>
            </div>
        @endforelse
    </div>
</div>
