<div class="ms-page min-h-[80vh] py-6 sm:py-10">
    <div class="mx-auto max-w-md space-y-5 px-4">
        <x-ms.retour :secours="route('compte')" libelle="Mon espace" />
        <h1 class="ms-titre text-3xl">Contrôle des billets et licences</h1>

        {{-- Scanner : la caméra du téléphone lit les QR codes des billets et des licences --}}
        <section x-data="scanneurQr" x-on:controle-suivant.window="relancer()" class="overflow-hidden rounded-3xl bg-ms-navy text-white" aria-label="Scanner un QR code" wire:ignore>
            <div class="relative aspect-square w-full bg-black/40" x-show="actif" x-cloak>
                <video x-ref="video" class="size-full object-cover" playsinline muted autoplay></video>
                <div class="pointer-events-none absolute inset-[15%] rounded-3xl ring-4 ring-ms-jaune/90" aria-hidden="true"></div>
                <p class="absolute inset-x-0 bottom-3 text-center text-sm font-semibold drop-shadow">Placez le QR code dans le cadre</p>
            </div>
            <div class="space-y-3 p-5">
                <button type="button" x-show="!actif" x-on:click="demarrer()" class="ms-focus flex min-h-14 w-full items-center justify-center gap-2 rounded-full bg-ms-jaune px-6 text-lg font-bold text-ms-navy hover:brightness-95">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3"/><path d="M8 12h8"/></svg>
                    Scanner avec la caméra
                </button>
                <button type="button" x-show="actif" x-cloak x-on:click="arreter()" class="ms-focus min-h-11 w-full rounded-full px-6 text-sm font-semibold ring-1 ring-white/30 hover:bg-white/10">Arrêter la caméra</button>
                <p x-show="erreur" x-cloak x-text="erreur" class="rounded-xl bg-white/10 p-3 text-sm" role="alert"></p>
            </div>
        </section>

        @if ($resultat !== null)
            <div role="status" class="rounded-3xl px-6 py-8 text-center text-white {{ $resultat ? 'bg-green-600' : 'bg-ms-direct' }}">
                <p class="ms-titre text-4xl">{{ $resultat ? 'Entrée OK' : 'Refusé' }}</p>
                <p class="mt-2 font-semibold">{{ $message }}</p>
            </div>
        @endif

        @if ($ticket)
            <article class="ms-carte p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xl font-bold">{{ $ticket->titulaire }}</p>
                        <p class="text-sm text-ms-gris">{{ $ticket->offre?->libelle }} · {{ $ticket->offre?->tournoi?->nom }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold {{ ['valide' => 'bg-green-100 text-green-800', 'utilise' => 'bg-ms-fond text-ms-gris', 'annule' => 'bg-red-100 text-red-800'][$ticket->statut] }}">{{ $ticket->statutLabel() }}</span>
                </div>
                <p class="mt-3 font-mono text-sm">{{ $ticket->numero }}</p>
                @if ($ticket->statut === 'valide' && $resultat === null)
                    <button type="button" wire:click="valider" wire:loading.attr="disabled" class="ms-focus mt-5 w-full rounded-full bg-green-600 px-6 py-4 text-lg font-bold text-white hover:bg-green-700">Valider l’entrée</button>
                @endif
            </article>
        @endif

        @if ($licence)
            @php $valideLicence = $licence->statut->value === 'active' && (! $licence->expire_at || $licence->expire_at->isFuture()); @endphp
            <article class="ms-carte p-5">
                <div class="flex items-center gap-4">
                    @if ($licence->photoAffichee())
                        <img src="{{ asset('storage/'.$licence->photoAffichee()) }}" alt="" class="size-20 shrink-0 rounded-2xl object-cover">
                    @endif
                    <div class="min-w-0">
                        <p class="text-xl font-bold">{{ $licence->joueur?->prenom }} {{ $licence->joueur?->nom }}</p>
                        <p class="text-sm text-ms-gris">{{ $licence->equipe?->nom }} · {{ $licence->tournoi?->nom }}</p>
                        <p class="mt-1 font-mono text-sm">{{ $licence->numero_licence }}</p>
                    </div>
                </div>
                <p role="status" class="mt-4 rounded-2xl px-4 py-4 text-center text-lg font-bold text-white {{ $valideLicence ? 'bg-green-600' : 'bg-ms-direct' }}">
                    {{ $valideLicence ? 'Licence valide' : ($licence->statut->value === 'suspendu' ? 'Licence suspendue' : 'Licence expirée') }}
                </p>
            </article>
        @endif

        @if ($ticket || $licence || $resultat !== null)
            <button type="button" wire:click="suivant" class="ms-focus w-full rounded-full px-6 py-3 font-semibold ring-1 ring-ms-ligne hover:bg-white">Billet suivant</button>
        @endif

        <form wire:submit="chercher" class="ms-carte space-y-3 p-5">
            <label class="block">
                <span class="text-sm font-semibold">Numéro du billet ou de la licence</span>
                <input type="text" wire:model="numero" autocomplete="off" autocapitalize="characters" class="ms-focus mt-1 block w-full rounded-xl border border-ms-ligne bg-white px-4 py-3 font-mono text-base uppercase" placeholder="B-7K3P9Q ou MS-2026-7K3P9">
            </label>
            <button type="submit" class="ms-focus w-full rounded-full bg-ms-navy px-6 py-3 font-semibold text-white hover:bg-ms-bleu">Rechercher</button>
            <p class="text-xs text-ms-gris">Si la caméra ne lit pas le QR code, tapez le numéro inscrit sous le code.</p>
        </form>
    </div>
</div>
