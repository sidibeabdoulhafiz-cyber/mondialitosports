@php
    $nbAVenir = $aVenir->flatten()->count();
    $nbResultats = $resultats->flatten()->count();
@endphp
<div class="mx-auto max-w-3xl px-4 py-6 sm:px-6 sm:py-10">
    <h1 class="ms-titre text-4xl sm:text-5xl">Matchs</h1>

    {{-- Accès rapide aux deux parties --}}
    <nav class="mt-4 grid grid-cols-2 gap-2 text-sm font-semibold" aria-label="Aller à">
        <a href="#a-venir" class="ms-focus flex items-center justify-between rounded-xl bg-ms-bleu px-4 py-3 text-white">À venir <span class="ms-score text-2xl leading-none">{{ $nbAVenir }}</span></a>
        <a href="#resultats" class="ms-focus flex items-center justify-between rounded-xl bg-ms-navy px-4 py-3 text-white">Résultats <span class="ms-score text-2xl leading-none text-ms-jaune">{{ $nbResultats }}</span></a>
    </nav>

    {{-- Filtre par poule ou phase --}}
    @if ($phases->isNotEmpty())
        <div class="ms-defile -mx-4 mt-4 flex gap-2 overflow-x-auto px-4 pb-1" role="group" aria-label="Poule ou phase">
            @php
                $puces = [['', 'Tout le tournoi']];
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
                    class="ms-focus shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 transition-colors {{ $groupe === $cle ? 'bg-ms-navy text-white ring-ms-navy' : 'bg-white text-ms-gris ring-ms-ligne hover:text-ms-navy' }}">
                    {{ $libelle }}
                </button>
            @endforeach
        </div>
    @endif

    <div class="mt-6 space-y-6" wire:loading.class="opacity-60" wire:target="choisirGroupe">
        {{-- 1. EN DIRECT --}}
        @if ($direct->isNotEmpty())
            <section class="overflow-hidden rounded-3xl ring-2 ring-ms-jaune" aria-labelledby="t-direct">
                <header class="flex items-center gap-2 bg-ms-jaune px-5 py-3 text-ms-navy">
                    <span class="ms-direct-point size-2 rounded-full bg-ms-direct" aria-hidden="true"></span>
                    <h2 id="t-direct" class="ms-titre text-2xl">En direct</h2>
                </header>
                <div class="grid gap-3 bg-[#FFFDE0] p-3 sm:p-4">
                    @foreach ($direct as $m)
                        <x-ms.carte-match :match="$m" wire:key="d-{{ $m->id }}" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 2. À VENIR --}}
        <section id="a-venir" class="scroll-mt-16 overflow-hidden rounded-3xl ring-1 ring-ms-bleu/25" aria-labelledby="t-avenir">
            <header class="flex items-center justify-between gap-3 bg-ms-bleu px-5 py-3 text-white">
                <h2 id="t-avenir" class="ms-titre text-2xl">À venir</h2>
                <span class="text-sm text-white/80">{{ $nbAVenir }} match{{ $nbAVenir > 1 ? 's' : '' }}</span>
            </header>
            <div class="space-y-5 bg-ms-ciel/50 p-3 sm:p-4">
                @forelse ($aVenir as $jour => $matchs)
                    <x-ms.jour-matchs :jour="$jour" :matchs="$matchs" />
                @empty
                    <p class="py-6 text-center text-sm text-ms-gris">Aucun match programmé pour le moment.</p>
                @endforelse
            </div>
        </section>

        {{-- 3. RÉSULTATS --}}
        <section id="resultats" class="scroll-mt-16 overflow-hidden rounded-3xl ring-1 ring-ms-navy/20" aria-labelledby="t-resultats">
            <header class="flex items-center justify-between gap-3 bg-ms-navy px-5 py-3 text-white">
                <h2 id="t-resultats" class="ms-titre text-2xl">Résultats</h2>
                <span class="text-sm text-white/80">{{ $nbResultats }} match{{ $nbResultats > 1 ? 's' : '' }} joué{{ $nbResultats > 1 ? 's' : '' }}</span>
            </header>
            <div class="space-y-5 bg-white p-3 sm:p-4">
                @forelse ($resultats as $jour => $matchs)
                    <x-ms.jour-matchs :jour="$jour" :matchs="$matchs" />
                @empty
                    <p class="py-6 text-center text-sm text-ms-gris">Les résultats apparaîtront ici après les premiers matchs.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
