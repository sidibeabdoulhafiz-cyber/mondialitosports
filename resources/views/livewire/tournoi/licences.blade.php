<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="ms-titre text-5xl">Licences</h1>
            <p class="mt-2 max-w-2xl text-ms-gris">Vérifiez qu’un joueur est licencié pour ce tournoi. Chaque carte a un QR code de vérification.</p>
        </div>
        <label class="w-full sm:w-72">
            <span class="sr-only">Rechercher</span>
            <input type="search" wire:model.live.debounce.300ms="recherche" placeholder="Joueur, équipe ou n° de licence" class="ms-focus block min-h-11 w-full rounded-full border border-ms-ligne bg-white px-4">
        </label>
    </div>
    <div class="mt-6 grid gap-4 md:grid-cols-2">
        @forelse ($licences as $equipe => $lignes)
            <section class="ms-carte overflow-hidden" wire:key="eq-{{ md5($equipe) }}">
                <h2 class="bg-ms-navy px-5 py-3 font-semibold text-white">{{ $equipe }}</h2>
                <ul class="divide-y divide-ms-ligne">
                    @foreach ($lignes as $l)
                        @php $valide = $l->statut->value === 'active' && (! $l->expire_at || $l->expire_at->isFuture()); @endphp
                        <li><a href="{{ route('licences.show', $l->numero_licence) }}" wire:navigate class="ms-focus flex min-h-12 items-center justify-between gap-3 px-5 py-2 hover:bg-ms-fond">
                            <span class="min-w-0"><span class="block truncate font-medium">{{ $l->joueur?->prenom }} {{ $l->joueur?->nom }}</span><span class="font-mono text-xs text-ms-gris">{{ $l->numero_licence }}</span></span>
                            <span class="shrink-0 text-xs font-semibold {{ $valide ? 'text-green-700' : 'text-ms-direct' }}">{{ $valide ? 'Valide' : 'Non valide' }}</span>
                        </a></li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="ms-carte px-6 py-10 text-center text-ms-gris md:col-span-2">Aucune licence trouvée.</p>
        @endforelse
    </div>
</div>
