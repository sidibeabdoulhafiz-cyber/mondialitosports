{{-- Bilan par participation : $bilan (StatistiquesCarriere::bilanEquipes), $avecEquipe (afficher le nom de l'équipe) --}}
<ul class="space-y-3 sm:hidden">
    @foreach ($bilan as $l)
        <li class="rounded-2xl bg-ms-fond p-4" wire:key="bm-{{ $l['equipe']->id }}">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <a href="{{ route('tournois.show', $l['tournoi']) }}" wire:navigate class="ms-lien block font-bold leading-snug">{{ $l['tournoi']->nom }}</a>
                    <p class="mt-0.5 text-sm text-ms-gris">
                        @if ($l['tournoi']->date_debut){{ $l['tournoi']->date_debut->translatedFormat('F Y') }}@endif
                        @if ($avecEquipe ?? false) · @if ($l['equipe']->club)<a href="{{ route('carrieres.club', $l['equipe']->club) }}" wire:navigate class="ms-lien">{{ $l['equipe']->nom }}</a>@else{{ $l['equipe']->nom }}@endif @endif
                    </p>
                </div>
                @if ($l['resultat'])<span class="shrink-0 rounded-full {{ $l['resultat'] === 'Champion' ? 'bg-ms-jaune' : 'bg-white' }} px-2.5 py-0.5 text-xs font-bold text-ms-navy">{{ $l['resultat'] }}</span>@endif
            </div>
            <dl class="mt-3 grid grid-cols-5 gap-1.5 text-center">
                @foreach ([['J', $l['joues']], ['G', $l['gagnes']], ['N', $l['nuls']], ['P', $l['perdus']], ['Buts', $l['bp'].'-'.$l['bc']]] as [$lib, $val])
                    <div class="rounded-xl bg-white py-2 ring-1 ring-ms-ligne">
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-ms-gris">{{ $lib }}</dt>
                        <dd class="ms-titre text-lg tabular-nums">{{ $val }}</dd>
                    </div>
                @endforeach
            </dl>
        </li>
    @endforeach
</ul>
<div class="hidden overflow-x-auto sm:block">
    <table class="w-full min-w-[560px] text-left text-sm">
        <caption class="sr-only">Bilan par tournoi</caption>
        <thead class="text-xs uppercase tracking-wide text-ms-gris">
            <tr>
                <th scope="col" class="py-2 pr-3">Tournoi</th>
                @if ($avecEquipe ?? false)<th scope="col" class="pr-3">Équipe</th>@endif
                <th scope="col" class="pr-2 text-right" title="Matchs joués">J</th>
                <th scope="col" class="pr-2 text-right" title="Gagnés">G</th>
                <th scope="col" class="pr-2 text-right" title="Nuls">N</th>
                <th scope="col" class="pr-2 text-right" title="Perdus">P</th>
                <th scope="col" class="pr-2 text-right" title="Buts pour – buts contre">Buts</th>
                <th scope="col">Résultat</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($bilan as $l)
                <tr class="border-t border-ms-ligne" wire:key="b-{{ $l['equipe']->id }}">
                    <td class="py-2.5 pr-3"><a href="{{ route('tournois.show', $l['tournoi']) }}" wire:navigate class="ms-lien font-semibold">{{ $l['tournoi']->nom }}</a>
                        @if ($l['tournoi']->date_debut)<span class="block text-xs text-ms-gris">{{ $l['tournoi']->date_debut->translatedFormat('F Y') }}</span>@endif</td>
                    @if ($avecEquipe ?? false)
                        <td class="pr-3">@if ($l['equipe']->club)<a href="{{ route('carrieres.club', $l['equipe']->club) }}" wire:navigate class="ms-lien">{{ $l['equipe']->nom }}</a>@else{{ $l['equipe']->nom }}@endif</td>
                    @endif
                    <td class="pr-2 text-right tabular-nums">{{ $l['joues'] }}</td>
                    <td class="pr-2 text-right tabular-nums">{{ $l['gagnes'] }}</td>
                    <td class="pr-2 text-right tabular-nums">{{ $l['nuls'] }}</td>
                    <td class="pr-2 text-right tabular-nums">{{ $l['perdus'] }}</td>
                    <td class="pr-2 text-right tabular-nums">{{ $l['bp'] }} – {{ $l['bc'] }}</td>
                    <td>@if ($l['resultat'])<span class="rounded-full {{ $l['resultat'] === 'Champion' ? 'bg-ms-jaune text-ms-navy' : 'bg-ms-fond text-ms-navy' }} px-2.5 py-0.5 text-xs font-bold">{{ $l['resultat'] }}</span>@else<span class="text-ms-gris">—</span>@endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="mt-2 text-xs text-ms-gris">J joués, G gagnés, N nuls, P perdus. Un match gagné aux tirs au but compte comme une victoire. Seuls les matchs terminés comptent.</p>
