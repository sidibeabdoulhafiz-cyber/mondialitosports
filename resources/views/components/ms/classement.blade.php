{{--
    Classement d'une poule. Sur téléphone : # · Équipe · J · Diff · Pts (lisible sans défilement).
    À partir de la tablette : victoires, nuls, défaites, buts pour/contre.
    Les équipes qualifiées sont repérées par un trait jaune à gauche.
--}}
@props(['poule', 'lignes', 'qualifies' => 2])
<section {{ $attributes->merge(['class' => 'ms-carte overflow-hidden']) }} aria-labelledby="poule-{{ $poule->id }}">
    <h3 id="poule-{{ $poule->id }}" class="ms-titre px-4 pt-4 pb-2 text-2xl">{{ $poule->nom }}</h3>
    <table class="w-full text-sm">
        <thead class="text-xs text-ms-gris">
            <tr class="border-b border-ms-ligne">
                <th scope="col" class="w-9 py-2 pl-4 text-left font-medium">#</th>
                <th scope="col" class="py-2 text-left font-medium">Équipe</th>
                <th scope="col" class="w-9 py-2 text-center font-medium" title="Matchs joués"><abbr title="Matchs joués" class="no-underline">J</abbr></th>
                <th scope="col" class="hidden w-9 py-2 text-center font-medium sm:table-cell"><abbr title="Victoires" class="no-underline">G</abbr></th>
                <th scope="col" class="hidden w-9 py-2 text-center font-medium sm:table-cell"><abbr title="Nuls" class="no-underline">N</abbr></th>
                <th scope="col" class="hidden w-9 py-2 text-center font-medium sm:table-cell"><abbr title="Défaites" class="no-underline">P</abbr></th>
                <th scope="col" class="hidden w-14 py-2 text-center font-medium md:table-cell"><abbr title="Buts marqués : encaissés" class="no-underline">Buts</abbr></th>
                <th scope="col" class="w-11 py-2 text-center font-medium"><abbr title="Différence de buts" class="no-underline">Diff</abbr></th>
                <th scope="col" class="w-12 py-2 pr-4 text-right font-semibold text-ms-navy">Pts</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lignes as $i => $l)
                @php $q = $i < $qualifies; @endphp
                <tr class="border-b border-ms-ligne/60 last:border-0 {{ $q ? 'bg-ms-ciel/40' : '' }}">
                    <td class="relative py-2.5 pl-4 font-semibold tabular-nums">
                        @if ($q)<span class="absolute inset-y-1.5 left-0 w-1 rounded-r bg-ms-jaune ring-1 ring-ms-navy/10" aria-hidden="true"></span>@endif
                        {{ $i + 1 }}
                    </td>
                    <td class="py-2.5">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <x-ms.equipe-logo :equipe="$l->equipe" taille="sm" />
                            <span class="truncate font-medium">{{ $l->equipe?->nom }}</span>
                            @if ($q)<span class="sr-only">(qualifiée)</span>@endif
                        </div>
                    </td>
                    <td class="py-2.5 text-center tabular-nums text-ms-gris">{{ $l->joue }}</td>
                    <td class="hidden py-2.5 text-center tabular-nums text-ms-gris sm:table-cell">{{ $l->gagne }}</td>
                    <td class="hidden py-2.5 text-center tabular-nums text-ms-gris sm:table-cell">{{ $l->nul }}</td>
                    <td class="hidden py-2.5 text-center tabular-nums text-ms-gris sm:table-cell">{{ $l->defaite }}</td>
                    <td class="hidden py-2.5 text-center tabular-nums text-ms-gris md:table-cell">{{ $l->but_marque }}:{{ $l->but_encaisse }}</td>
                    <td class="py-2.5 text-center tabular-nums text-ms-gris">{{ $l->difference_but > 0 ? '+' : '' }}{{ $l->difference_but }}</td>
                    <td class="ms-score py-2.5 pr-4 text-right text-xl leading-none">{{ $l->points }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="px-4 py-6 text-center text-ms-gris">Le classement apparaîtra après le premier match.</td></tr>
            @endforelse
        </tbody>
    </table>
</section>
