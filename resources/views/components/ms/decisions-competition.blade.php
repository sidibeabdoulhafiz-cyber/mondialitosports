{{--
    Pour les supporters : pourquoi chaque équipe est qualifiée, exemptée, repêchée ou éliminée, tour par tour,
    et l'historique des tirages (y compris ceux refaits, avec leur motif). Rien à demander à l'organisateur.
--}}
@props(['tournoi'])
@php
    $tours = \App\Models\Phase::where('tournoi_id', $tournoi->id)->whereNotNull('numero_tour')->orderByDesc('numero_tour')->get();
    $decisions = \App\Models\DecisionQualification::with('equipe')->where('tournoi_id', $tournoi->id)->get()->groupBy('phase_id');
    $tirages = \App\Models\Tirage::where('tournoi_id', $tournoi->id)->whereIn('statut', ['publie', 'remplace'])->orderBy('numero_tour')->orderBy('id')->get();
    $couleurs = ['champion' => 'bg-ms-jaune text-ms-navy', 'qualifiee' => 'bg-green-100 text-green-800', 'exemptee' => 'bg-amber-100 text-amber-900', 'repechee' => 'bg-sky-100 text-sky-900', 'eliminee' => 'bg-ms-fond text-ms-gris'];
@endphp
@if ($tours->isNotEmpty())
    <section {{ $attributes->merge(['class' => 'space-y-4']) }} aria-labelledby="titre-decisions">
        <h2 id="titre-decisions" class="ms-titre text-2xl">Qualifications, exemptions et éliminations</h2>
        @foreach ($tours as $tour)
            @php $liste = ($decisions[$tour->id] ?? collect())->sortBy(fn ($d) => [array_search($d->decision, ['champion', 'qualifiee', 'exemptee', 'repechee', 'eliminee']), $d->equipe?->nom]); @endphp
            <details class="ms-carte p-4" @if ($loop->first) open @endif>
                <summary class="cursor-pointer font-bold">{{ $tour->nom }}
                    <span class="font-normal text-ms-gris">· {{ $liste->isEmpty() ? 'en cours' : $liste->whereIn('decision', ['qualifiee', 'exemptee', 'repechee', 'champion'])->count().' qualifiée(s)' }}</span>
                </summary>
                @if ($tour->regles['criteres'] ?? null)
                    <p class="mt-2 text-xs text-ms-gris">Critères appliqués : {{ \App\Services\Competition\Regles::texte($tour->regles['criteres']) }} ({{ $tour->regles['source'] ?? '' }})</p>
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
