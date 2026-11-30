<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex items-center gap-4">
            <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-ms-jaune text-ms-navy" aria-hidden="true"><x-ms.icone-billet class="size-8" /></span>
            <div>
                <h1 class="ms-titre text-4xl">Billetterie</h1>
                <p class="mt-1 max-w-2xl text-ms-gris">Réservez votre place, payez avec Wave et présentez votre billet à l’entrée.</p>
            </div>
        </div>
        @auth
            <a href="{{ route('compte.billets') }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-5 text-sm font-bold ring-1 ring-ms-ligne hover:bg-ms-fond">
                <x-ms.icone-billet class="size-4" /> Mes billets
            </a>
        @endauth
    </div>
    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($offres as $o)
            @include('livewire.billetterie.partials.carte-offre', ['o' => $o])
        @empty
            <div class="ms-carte px-6 py-10 text-center sm:col-span-2 lg:col-span-3">
                <p class="text-ms-gris">Aucun billet en vente pour le moment.</p>
                <a href="{{ route('tournois.matchs', $tournoi) }}" wire:navigate class="ms-lien mt-2 inline-block text-sm">Voir le calendrier des matchs</a>
            </div>
        @endforelse
    </div>
    @if ($autres->isNotEmpty())
        <section class="mt-12" aria-labelledby="t-autres">
            <h2 id="t-autres" class="ms-titre text-2xl">Aussi en vente</h2>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($autres as $o)
                    @include('livewire.billetterie.partials.carte-offre', ['o' => $o])
                @endforeach
            </div>
        </section>
    @endif
</div>
