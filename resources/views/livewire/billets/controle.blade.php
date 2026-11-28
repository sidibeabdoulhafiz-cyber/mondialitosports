<div class="ms-page min-h-[80vh] py-6 sm:py-10">
    <div class="mx-auto max-w-md space-y-5 px-4">
        <h1 class="ms-titre text-4xl">Contrôle des billets</h1>

        @if ($resultat !== null)
            <div role="status" class="rounded-3xl px-6 py-8 text-center text-white {{ $resultat ? 'bg-green-600' : 'bg-ms-direct' }}">
                <p class="ms-titre text-5xl">{{ $resultat ? 'Entrée OK' : 'Refusé' }}</p>
                <p class="mt-2 font-semibold">{{ $message }}</p>
            </div>
        @endif

        @if ($ticket)
            <article class="ms-carte p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xl font-bold">{{ $ticket->titulaire }}</p>
                        <p class="text-sm text-ms-gris">{{ $ticket->offre?->libelle }} — {{ $ticket->offre?->tournoi?->nom }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold {{ ['valide' => 'bg-green-100 text-green-800', 'utilise' => 'bg-ms-fond text-ms-gris', 'annule' => 'bg-red-100 text-red-800'][$ticket->statut] }}">{{ $ticket->statutLabel() }}</span>
                </div>
                <p class="mt-3 font-mono text-sm">{{ $ticket->numero }}</p>
                @if ($ticket->statut === 'valide' && $resultat === null)
                    <button type="button" wire:click="valider" wire:loading.attr="disabled" class="ms-focus mt-5 w-full rounded-full bg-green-600 px-6 py-4 text-lg font-bold text-white hover:bg-green-700">Valider l’entrée</button>
                @endif
            </article>
        @endif

        @if ($ticket || $resultat !== null)
            <button type="button" wire:click="suivant" class="ms-focus w-full rounded-full px-6 py-3 font-semibold ring-1 ring-ms-ligne hover:bg-white">Billet suivant</button>
        @endif

        <form wire:submit="chercher" class="ms-carte space-y-3 p-5">
            <label class="block">
                <span class="text-sm font-semibold">Numéro du billet</span>
                <input type="text" wire:model="numero" autocomplete="off" autocapitalize="characters" class="ms-focus mt-1 block w-full rounded-xl border border-ms-ligne bg-white px-4 py-3 font-mono uppercase" placeholder="B-7K3P9Q">
            </label>
            <button type="submit" class="ms-focus w-full rounded-full bg-ms-navy px-6 py-3 font-semibold text-white hover:bg-ms-bleu">Rechercher</button>
            <p class="text-xs text-ms-gris">Plus rapide : scannez le QR code du billet avec l’appareil photo du téléphone, la page du billet s’ouvre ici.</p>
        </form>
    </div>
</div>
