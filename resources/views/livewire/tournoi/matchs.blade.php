<div class="mx-auto max-w-3xl px-4 py-6 sm:px-6 sm:py-10">
    <h1 class="ms-titre text-4xl sm:text-5xl">Matchs et résultats</h1>

    {{-- Filtres --}}
    <div class="mt-4 space-y-3">
        <div class="inline-flex rounded-full bg-white p-1 ring-1 ring-ms-ligne" role="group" aria-label="Afficher">
            @foreach (['tous' => 'Tous', 'a_venir' => 'À venir', 'termine' => 'Résultats'] as $cle => $libelle)
                <button type="button" wire:click="filtrer('{{ $cle }}')" aria-pressed="{{ $filtre === $cle ? 'true' : 'false' }}"
                    class="ms-focus rounded-full px-4 py-1.5 text-sm font-semibold transition-colors {{ $filtre === $cle ? 'bg-ms-navy text-white' : 'text-ms-gris hover:text-ms-navy' }}">
                    {{ $libelle }}
                </button>
            @endforeach
        </div>

        @if ($phases->isNotEmpty())
            <div class="ms-defile -mx-4 flex gap-2 overflow-x-auto px-4 pb-1" role="group" aria-label="Phase ou poule">
                @php
                    $puces = [['', 'Toutes les phases']];
                    foreach ($phases as $ph) {
                        if ($ph->poules->isNotEmpty()) {
                            foreach ($ph->poules as $po) { $puces[] = ['g'.$po->id, $po->nom]; }
                        } else {
                            $puces[] = ['p'.$ph->id, $ph->nom];
                        }
                    }
                @endphp
                @foreach ($puces as [$cle, $libelle])
                    <button type="button" wire:click="choisirGroupe('{{ $cle }}')" aria-pressed="{{ $groupe === $cle ? 'true' : 'false' }}"
                        class="ms-focus shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 transition-colors {{ $groupe === $cle ? 'bg-ms-ciel text-ms-navy ring-ms-bleu/40' : 'bg-white text-ms-gris ring-ms-ligne hover:text-ms-navy' }}">
                        {{ $libelle }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Liste par jour --}}
    <div class="mt-6 space-y-8" wire:loading.class="opacity-60" wire:target="filtrer, choisirGroupe">
        @forelse ($parJour as $jour => $matchs)
            <section aria-label="{{ $jour === 'sans-date' ? 'Date à confirmer' : \Illuminate\Support\Carbon::parse($jour)->translatedFormat('l j F') }}">
                <h2 class="mb-3 flex items-center gap-3 text-sm font-semibold text-ms-gris">
                    @if ($jour === 'sans-date')
                        Date à confirmer
                    @else
                        @php $d = \Illuminate\Support\Carbon::parse($jour); @endphp
                        <span class="text-ms-navy">{{ $d->isToday() ? 'Aujourd’hui' : ($d->isTomorrow() ? 'Demain' : ($d->isYesterday() ? 'Hier' : ucfirst($d->translatedFormat('l')))) }}</span>
                        <span>{{ $d->translatedFormat('j F') }}</span>
                    @endif
                    <span class="h-px flex-1 bg-ms-ligne" aria-hidden="true"></span>
                </h2>
                <div class="grid gap-3">
                    @foreach ($matchs as $m)
                        <x-ms.carte-match :match="$m" wire:key="m-{{ $m->id }}" />
                    @endforeach
                </div>
            </section>
        @empty
            <div class="ms-carte px-6 py-12 text-center">
                <p class="font-semibold">Aucun match pour ce choix.</p>
                <button type="button" wire:click="toutAfficher" class="ms-lien mt-2 text-sm">Afficher tous les matchs</button>
            </div>
        @endforelse
    </div>
</div>
