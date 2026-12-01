{{--
    Pour les supporters : pourquoi chaque équipe est qualifiée, exemptée, repêchée ou éliminée, tour par tour,
    et l'historique des tirages (y compris ceux refaits, avec leur motif). Rien à demander à l'organisateur.
--}}
@props(['tournoi'])
@php
    $tours = \App\Models\Phase::where('tournoi_id', $tournoi->id)->where(fn ($q) => $q->whereNotNull('numero_tour')->orWhere('type', 'troisieme_place'))->get()
        ->sortByDesc(fn ($p) => $p->numero_tour ?? (\App\Models\Phase::where('tournoi_id', $tournoi->id)->max('numero_tour') - 0.5))->values();
    $decisions = \App\Models\DecisionQualification::with('equipe')->where('tournoi_id', $tournoi->id)->get()->groupBy('phase_id');
    $tirages = \App\Models\Tirage::where('tournoi_id', $tournoi->id)->whereIn('statut', ['publie', 'remplace'])->orderBy('numero_tour')->orderBy('id')->get();
    $couleurs = ['champion' => 'bg-ms-jaune text-ms-navy', 'qualifiee' => 'bg-green-100 text-green-800', 'protegee' => 'bg-sky-600 text-white',
        'troisieme' => 'bg-orange-100 text-orange-900', 'quatrieme' => 'bg-ms-fond text-ms-gris', 'exemptee' => 'bg-amber-100 text-amber-900', 'repechee' => 'bg-sky-100 text-sky-900', 'eliminee' => 'bg-ms-fond text-ms-gris'];
@endphp
@if ($tours->isNotEmpty())
    <section {{ $attributes->merge(['class' => 'space-y-4']) }} aria-labelledby="titre-decisions">
        <h2 id="titre-decisions" class="ms-titre text-2xl">Qualifications, exemptions et éliminations</h2>
        @foreach ($tours as $tour)
            @php $liste = ($decisions[$tour->id] ?? collect())->sortBy(fn ($d) => [array_search($d->decision, ['champion', 'troisieme', 'quatrieme', 'protegee', 'qualifiee', 'exemptee', 'repechee', 'eliminee']), $d->equipe?->nom]); @endphp
            <details class="ms-carte p-4" @if ($loop->first) open @endif>
                <summary class="cursor-pointer font-bold">{{ $tour->nom }}
                    <span class="font-normal text-ms-gris">· {{ $liste->isEmpty() ? 'en cours' : $liste->whereIn('decision', ['qualifiee', 'protegee', 'exemptee', 'repechee', 'champion'])->count().' qualifiée(s)' }}</span>
                </summary>
                @if ($tour->regles['criteres'] ?? null)
                    <p class="mt-2 text-xs text-ms-gris">Critères appliqués : {{ \App\Services\Competition\Regles::texte($tour->regles['criteres']) }} ({{ $tour->regles['source'] ?? '' }})</p>
                @endif
                @if ($sel = $tour->regles['selection'] ?? null)
                    <div class="mt-3 overflow-x-auto">
                        <p class="text-sm font-semibold">Les {{ $sel['nombre'] }} meilleurs vainqueurs sont qualifiés directement · critères : {{ \App\Services\Competition\Regles::texte($sel['criteres']) }}{{ ($sel['performances'] ?? 'etape') === 'cumul' ? ' (tous les matchs joués)' : ' (cette étape)' }}</p>
                        <table class="mt-2 w-full min-w-[480px] text-left text-xs">
                            <thead class="text-ms-gris"><tr><th class="py-1 pr-2">Rang</th><th class="pr-2">Équipe</th><th class="pr-2 text-right">Buts</th><th class="pr-2 text-right">Diff.</th><th class="pr-2 text-right">Encaissés</th><th class="pr-2 text-right">Fair-play</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($sel['classement'] as $l)
                                    <tr class="border-t border-ms-ligne {{ $l['directe'] ? 'font-semibold' : '' }}">
                                        <td class="py-1 pr-2 tabular-nums">{{ $l['rang'] }}</td><td class="pr-2">{{ $l['nom'] }}</td>
                                        <td class="pr-2 text-right tabular-nums">{{ $l['buts_marques'] }}</td><td class="pr-2 text-right tabular-nums">{{ sprintf('%+d', $l['difference_buts']) }}</td>
                                        <td class="pr-2 text-right tabular-nums">{{ $l['buts_encaisses'] }}</td><td class="pr-2 text-right tabular-nums">{{ $l['fair_play'] }}</td>
                                        <td>@if ($l['directe'])<span class="rounded-full bg-sky-600 px-2 py-0.5 text-[10px] font-bold text-white">Directe</span>@else<span class="text-ms-gris">Barrages</span>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                <ul class="mt-3 space-y-1.5 text-sm">
                    @forelse ($liste as $d)
                        <li class="flex flex-wrap items-baseline gap-x-2">
                            <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $couleurs[$d->decision] ?? '' }}">{{ \App\Models\DecisionQualification::LIBELLES[$d->decision] ?? $d->decision }}</span>
                            <strong>{{ $d->equipe?->nom }}</strong>
                            <span class="text-ms-gris">{{ $d->explication }}</span>
                        </li>
                    @empty
                        <li class="text-ms-gris">Les décisions s’affichent à la fin du tour.</li>
                    @endforelse
                </ul>
            </details>
        @endforeach
        @if ($tirages->isNotEmpty())
            <div class="ms-carte p-4 text-sm">
                <p class="font-bold">Tirages au sort</p>
                <ul class="mt-2 space-y-1">
                    @foreach ($tirages as $tr)
                        <li>Tour {{ $tr->numero_tour }} : {{ $tr->statut === 'remplace' ? 'tirage du '.$tr->publie_at?->translatedFormat('j F à H\hi').' annulé et refait. Motif : '.$tr->motif : 'publié le '.$tr->publie_at?->translatedFormat('j F à H\hi').' · '.$tr->methode }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
@endif
