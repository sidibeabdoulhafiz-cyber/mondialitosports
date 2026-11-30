@php
    $nbAVenir = $aVenir->flatten()->count();
    $nbResultats = $resultats->flatten()->count();
    $listes = ['a_venir' => $aVenir, 'resultats' => $resultats];
@endphp
<div class="mx-auto max-w-3xl px-4 py-6 sm:px-6 sm:py-10" @if ($direct->isNotEmpty()) wire:poll.30s.visible @endif>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <h1 class="ms-titre text-3xl sm:text-4xl">Matchs</h1>
        @if (\App\Models\Fixture::publics()->where('tournoi_id', $tournoi->id)->whereNotNull('poule_id')->exists())
            {{-- Calendrier des poules à garder ou partager --}}
            <div class="flex items-center gap-2 text-sm">
                <span class="hidden font-semibold text-ms-gris sm:inline">Calendrier des poules</span>
                <a href="{{ route('tournois.calendrier.pdf', [$tournoi, 'telecharger' => 1]) }}" class="ms-focus inline-flex min-h-10 items-center gap-1.5 rounded-full bg-ms-navy px-3.5 font-semibold text-white hover:bg-ms-bleu">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/></svg>
                    <span class="sm:hidden">Calendrier</span> PDF
                </a>
                <a href="{{ route('tournois.calendrier.image', [$tournoi, 'telecharger' => 1]) }}" class="ms-focus inline-flex min-h-10 items-center rounded-full bg-white px-3.5 font-semibold text-ms-navy ring-1 ring-ms-ligne hover:bg-ms-fond">Image</a>
            </div>
        @endif
    </div>

    {{-- En direct : toujours en haut, impossible à manquer --}}
    @if ($direct->isNotEmpty())
        <section class="mt-4" aria-labelledby="t-direct">
            <h2 id="t-direct" class="mb-2 flex items-center gap-2 text-sm font-bold text-ms-direct">
                <span class="ms-direct-point size-2 rounded-full bg-ms-direct" aria-hidden="true"></span> En direct
            </h2>
            <div class="grid gap-3">
                @foreach ($direct as $m)
                    <x-ms.carte-match :match="$m" wire:key="d-{{ $m->id }}" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Deux onglets : à venir / résultats --}}
    @unless ($aucunMatch)
    <div class="sticky top-[52px] z-20 -mx-4 mt-6 bg-ms-fond/95 px-4 py-2 backdrop-blur sm:mx-0 sm:px-0">
        <div class="grid grid-cols-2 gap-1 rounded-full bg-white p-1 ring-1 ring-ms-ligne" role="tablist" aria-label="Matchs">
            @foreach (['a_venir' => ['À venir', $nbAVenir], 'resultats' => ['Résultats', $nbResultats]] as $cle => [$libelle, $n])
                <button type="button" role="tab" wire:click="voir('{{ $cle }}')" aria-selected="{{ $onglet === $cle ? 'true' : 'false' }}"
                    class="ms-focus flex min-h-11 items-center justify-center gap-2 rounded-full text-sm font-semibold transition-colors {{ $onglet === $cle ? 'bg-ms-navy text-white' : 'text-ms-gris hover:text-ms-navy' }}">
                    {{ $libelle }} <span class="rounded-full px-2 text-xs tabular-nums {{ $onglet === $cle ? 'bg-ms-jaune text-ms-navy' : 'bg-ms-fond' }}">{{ $n }}</span>
                </button>
            @endforeach
        </div>

        {{-- Filtre par poule ou phase --}}
        @if ($phases->isNotEmpty())
            @php
                $puces = [['', 'Tout']];
                foreach ($phases as $ph) {
                    if ($ph->poules->isNotEmpty()) {
                        foreach ($ph->poules as $po) { $puces[] = ['g'.$po->id, $po->nom]; }
                    } else {
                        $puces[] = ['p'.$ph->id, $ph->nom];
                    }
                }
            @endphp
            <div class="ms-defile mt-2 flex gap-2 overflow-x-auto pb-1" role="group" aria-label="Poule ou phase">
                @foreach ($puces as [$cle, $libelle])
                    <button type="button" wire:click="choisirGroupe('{{ $cle }}')" aria-pressed="{{ $groupe === $cle ? 'true' : 'false' }}"
                        class="ms-focus min-h-9 shrink-0 rounded-full px-3.5 text-sm font-medium ring-1 transition-colors {{ $groupe === $cle ? 'bg-ms-bleu text-white ring-ms-bleu' : 'bg-white text-ms-gris ring-ms-ligne hover:text-ms-navy' }}">
                        {{ $libelle }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>
    @endunless

    @if ($aucunMatch)
        <div class="mt-4 rounded-3xl bg-ms-navy p-5 text-white">
            <p class="font-bold">Le calendrier n’est pas encore publié.</p>
            <p class="mt-1 text-sm text-white/80">Voici comment se jouera {{ $tournoi->nom }}, des poules jusqu’à la finale.</p>
        </div>
        <x-ms.schema-tournoi :tournoi="$tournoi" class="mt-6" />
    @else
    <details class="mt-4 rounded-3xl bg-white ring-1 ring-ms-ligne">
        <summary class="cursor-pointer px-5 py-4 font-bold">Comment se joue le tournoi</summary>
        <div class="border-t border-ms-ligne p-4 sm:p-5"><x-ms.schema-tournoi :tournoi="$tournoi" /></div>
    </details>

    <div class="mt-4 space-y-6" role="tabpanel" wire:loading.class="opacity-60" wire:target="choisirGroupe,voir">
        @forelse ($listes[$onglet] as $jour => $matchs)
            <x-ms.jour-matchs :jour="$jour" :matchs="$matchs" />
        @empty
            <p class="ms-carte px-6 py-10 text-center text-sm text-ms-gris">
                {{ $onglet === 'a_venir' ? 'Aucun match programmé pour le moment.' : 'Les résultats apparaîtront ici après les premiers matchs.' }}
            </p>
        @endforelse
    </div>
    @endif
</div>
