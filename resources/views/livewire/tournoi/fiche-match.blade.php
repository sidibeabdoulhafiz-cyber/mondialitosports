@php
    $s = $m->statut?->value;
    $equipes = [$m->equipe_domicile_id => $m->equipeDomicile, $m->equipe_exterieur_id => $m->equipeExterieur];
@endphp
<div class="mx-auto max-w-3xl px-4 py-6 sm:px-6 sm:py-10" @if ($s === 'encours') wire:poll.30s.visible @endif>
    <a href="{{ route('tournois.matchs', $tournoi) }}" wire:navigate class="ms-lien inline-flex min-h-11 items-center text-sm">Tous les matchs</a>

    <x-ms.date-changee :info="$m->changementDate()" class="mt-2" />
    <x-ms.infos-liees :match="$m" class="mt-2" />
    <x-ms.tableau-affichage :match="$m" class="mt-2" />

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-ms-gris">
            @if ($m->date_planifie){{ ucfirst($m->date_planifie->translatedFormat('l j F Y à H\hi')) }}@else Date à confirmer @endif
            @if (! $m->poule_id) · {{ $m->libelleTour() }}@endif
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <x-partage :url="route('tournois.match', [$tournoi, $m->id])" :titre="$titre" texte="Le match sur Mondialito Sports" libelle="Partager" />
            <a href="{{ route('visuels.match', [$m->id, 'affiche', 'telecharger' => 1, 'v' => substr(app(\App\Services\VisuelPartage::class)->empreinteMatch($m), 0, 8)]) }}" class="ms-focus inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-4 text-sm font-semibold text-ms-navy ring-1 ring-ms-ligne hover:bg-ms-fond">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/></svg>
                Télécharger le visuel
            </a>
            @if ($s === 'termine')
                <a href="{{ route('visuels.match.resume', [$m->id, 'v' => substr(app(\App\Services\VisuelPartage::class)->empreinteMatch($m), 0, 8)]) }}" target="_blank" rel="noopener" class="ms-focus inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-4 text-sm font-semibold text-ms-navy ring-1 ring-ms-ligne hover:bg-ms-fond">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2M6 14h12v7H6z"/></svg>
                    Résumé à imprimer (PDF)
                </a>
            @endif
        </div>
    </div>

    @if (in_array($s, ['encours', 'termine'], true))
        <section class="ms-carte mt-6 overflow-hidden" aria-labelledby="t-faits">
            <h2 id="t-faits" class="bg-ms-navy px-5 py-3 font-semibold text-white">Faits du match</h2>
            <div class="grid grid-cols-2 divide-x divide-ms-ligne">
                @foreach ($equipes as $idEquipe => $eq)
                    <div class="p-4">
                        <p class="truncate text-sm font-bold">{{ $eq?->nom ?? 'À définir' }}</p>
                        <ul class="mt-2 space-y-1.5 text-sm">
                            @foreach (\App\Services\FeuilleMatchService::butsPour($m, $idEquipe) as $b)
                                <li class="flex gap-2"><svg class="mt-0.5 size-4 shrink-0 text-ms-navy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-label="But"><circle cx="12" cy="12" r="9"/><path d="m12 7 4 3-1.5 4.5h-5L8 10z" fill="currentColor"/></svg><span>{{ $b->joueur ? $b->joueur->nomPublic() : 'Buteur' }}@if ($b->minute !== null) <span class="text-ms-gris">{{ $b->minute }}’</span>@endif @if (($b->type?->value ?? $b->type) === 'penalty')<span class="text-ms-gris">(pén.)</span>@elseif (($b->type?->value ?? $b->type) === 'csc')<span class="text-ms-gris">(c.s.c.)</span>@endif</span></li>
                            @endforeach
                            @foreach ($m->cartons->where('equipe_id', $idEquipe) as $c)
                                @php $t = $c->type?->value ?? $c->type; @endphp
                                <li class="flex items-center gap-2">
                                    <span class="inline-block h-3.5 w-2.5 rounded-sm {{ $t === 'jaune' ? 'bg-yellow-400' : 'bg-red-600' }}" aria-label="Carton {{ $t === 'jaune' ? 'jaune' : 'rouge' }}"></span>
                                    <span>{{ $c->joueur ? $c->joueur->nomPublic('Joueur inconnu') : 'Joueur' }}@if ($c->minute !== null) <span class="text-ms-gris">{{ $c->minute }}’</span>@endif</span>
                                </li>
                            @endforeach
                            @if (\App\Services\FeuilleMatchService::butsPour($m, $idEquipe)->isEmpty() && $m->cartons->where('equipe_id', $idEquipe)->isEmpty())
                                <li class="text-ms-gris">-</li>
                            @endif
                        </ul>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
