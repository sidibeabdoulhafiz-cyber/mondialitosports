{{--
    Schéma « Comment se joue le tournoi » : des poules au champion, selon les règles du tournoi.
    partie = 'complet' (parcours, poules, tableau, questions) ou 'tableau' (tableau final vide seulement).
    Sert à la réunion des présidents et au tirage au sort : tout le monde voit le chemin jusqu'à la finale.
--}}
@props(['tournoi', 'partie' => 'complet', 'noms' => [], 'enDirect' => false])
@if ($tournoi?->estElimination())
    {{-- Pas de poules : le parcours tour par tour, dessiné à partir des règles du tournoi --}}
    <x-ms.schema-elimination :tournoi="$tournoi" {{ $attributes }} />
@else
@php
    $s = \App\Support\SchemaTournoi::pour($tournoi, $noms, $enDirect);
    $ord = fn (int $r) => \App\Support\SchemaTournoi::ordinal($r);
    $systeme = $s['systeme'];
    $complet = $partie === 'complet';
@endphp
<div {{ $attributes->merge(['class' => 'space-y-8']) }}>

    @if ($complet)
        {{-- 1. Le parcours en 4 étapes --}}
        <section aria-labelledby="sch-parcours">
            <h2 id="sch-parcours" class="ms-titre text-2xl">Le parcours</h2>
            <ol class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Les poules', count($s['poules']).' poule'.(count($s['poules']) > 1 ? 's' : '').' de '.max(array_column($s['poules'], 'equipes')).' équipes. Chaque équipe affronte une fois les autres équipes de sa poule.'],
                    ['La qualification', 'Les '.$s['parQualifies'].' premier'.($s['parQualifies'] > 1 ? 's' : '').' de chaque poule sont qualifiés'.($s['libres'] ? ', plus '.$s['libres'].' repêché'.($s['libres'] > 1 ? 's' : '').' ('.$systeme->court().')' : '').' : '.$s['places'].' équipes en tout.'],
                    ['Le tableau final', 'Élimination directe, '.mb_strtolower($s['premierTour']).' d’abord. Le perdant sort, le vainqueur avance.'],
                    ['Le champion', $s['nbToursFinale'].' victoire'.($s['nbToursFinale'] > 1 ? 's' : '').' de suite dans le tableau final pour soulever le trophée.'],
                ] as $i => [$titre, $texte])
                    <li class="relative rounded-3xl bg-white p-5 ring-1 ring-ms-ligne">
                        <span class="grid size-9 place-items-center rounded-full {{ $loop->last ? 'bg-ms-jaune text-ms-navy' : 'bg-ms-navy text-white' }} text-sm font-bold">{{ $i + 1 }}</span>
                        <p class="mt-3 font-bold">{{ $titre }}</p>
                        <p class="mt-1 text-sm text-ms-gris">{{ $texte }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- 2. Les poules : qui passe, qui peut être repêché --}}
        <section aria-labelledby="sch-poules">
            <h2 id="sch-poules" class="ms-titre text-2xl">Les poules</h2>
            @if ($s['poulesReelles'])
                <p class="mt-1 text-sm text-ms-gris">{{ ['final' => 'Classements finaux.', 'en_cours' => 'Classements en cours, mis à jour à chaque score.', 'composition' => 'Composition des poules : aucun match joué pour le moment.'][$s['etatPoules']] }}@if (collect($s['poulesReelles'])->flatMap(fn ($p) => $p['lignes'])->contains('qualifie', true)) Les équipes en vert sont qualifiées pour la phase finale.@endif</p>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($s['poulesReelles'] as $p)
                        <div class="overflow-hidden rounded-3xl bg-white shadow-[0_12px_30px_-22px_rgba(0,10,103,.5)] ring-1 ring-ms-ligne">
                            <p class="flex items-center justify-between bg-ms-navy px-4 py-3 text-white"><span class="ms-titre text-lg">{{ $p['nom'] }}</span><span class="text-[11px] font-semibold uppercase tracking-wide text-white/60">Pts</span></p>
                            <ol class="divide-y divide-ms-ligne/70">
                                @foreach ($p['lignes'] as $l)
                                    <li @class(['flex items-center gap-3 px-4 py-2.5 text-sm', 'bg-green-50' => $l['qualifie']])>
                                        <span @class(['grid size-6 shrink-0 place-items-center rounded-full text-xs font-bold', 'bg-green-600 text-white' => $l['qualifie'], 'bg-ms-fond text-ms-gris' => ! $l['qualifie']])>{{ $l['rang'] }}</span>
                                        <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $l['nom'] }}</span>
                                            <span class="text-[11px] text-ms-gris">{{ $l['joue'] }} j · {{ sprintf('%+d', $l['diff']) }}@if ($l['qualifie']) · <span class="font-bold text-green-700">qualifiée</span>@endif</span></span>
                                        <span class="ms-titre w-8 text-right text-xl tabular-nums">{{ $l['points'] }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endforeach
                </div>
            @else
            <p class="mt-1 text-sm text-ms-gris">Victoire = 3 points, nul = 1 point, défaite = 0. À égalité de points : la différence de buts, puis les buts marqués, puis le moins de cartons jaunes.</p>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($s['poules'] as $p)
                    <div class="rounded-3xl bg-white ring-1 ring-ms-ligne">
                        <p class="border-b border-ms-ligne px-4 py-2.5 font-bold">{{ $p['nom'] }}</p>
                        <ul class="space-y-1.5 p-3 text-sm">
                            @for ($r = 1; $r <= $p['equipes']; $r++)
                                @php
                                    [$etat, $classe] = match (true) {
                                        $r <= $s['parQualifies'] => ['Qualifié', 'bg-green-100 text-green-800'],
                                        $s['libres'] > 0 && $r === $s['parQualifies'] + 1 => ['Peut être repêché', 'bg-ms-jaune/60 text-ms-navy'],
                                        default => ['Éliminé', 'bg-[#F3F5FC] text-ms-gris'],
                                    };
                                @endphp
                                <li class="flex items-center gap-2">
                                    <span class="w-10 font-semibold tabular-nums">{{ $ord($r) }}</span>
                                    <span class="flex-1 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $classe }}">{{ $etat }}</span>
                                </li>
                            @endfor
                        </ul>
                    </div>
                @endforeach
            </div>
            @endif
            @if ($s['libres'] && ! $s['poulesReelles'])
                <div class="mt-4 rounded-3xl bg-ms-ciel p-4 text-sm ring-1 ring-ms-bleu/15">
                    <p class="font-bold">{{ $s['libres'] }} place{{ $s['libres'] > 1 ? 's' : '' }} libre{{ $s['libres'] > 1 ? 's' : '' }} : {{ $systeme->court() }}</p>
                    <p class="mt-1">{{ $systeme->explication() }}</p>
                </div>
            @endif
        </section>
    @endif

    {{-- 3. Le tableau final, vide et numéroté --}}
    <section aria-labelledby="sch-tableau">
        <h2 id="sch-tableau" class="ms-titre text-2xl">Le tableau final</h2>
        @if ($s['reel'])
        <p class="mt-1 text-sm text-ms-gris">Les vraies affiches et leurs résultats, tour par tour{{ $s['champion'] ? ', jusqu’au sacre de '.$s['champion'] : '' }}.</p>
        @else
        <p class="mt-1 text-sm text-ms-gris">
            {{ $s['places'] }} équipes, {{ $s['nbMatchsFinale'] }} matchs, {{ $s['places'] > 2 ? 'des '.mb_strtolower($s['premierTour']).' à la finale' : 'une finale' }}. Les noms des équipes s’afficheront ici à la fin des poules.
        </p>
        @endif
        <div @class(['mt-3 rounded-3xl bg-ms-ciel p-4 text-sm ring-1 ring-ms-bleu/15', 'hidden' => $s['reel']])>
            <p class="font-bold">Affrontements : {{ $s['croisement']->court() }}</p>
            <p class="mt-1">{{ $s['croisement']->explication() }}</p>
            @if ($s['libres'] && ! $s['croisement']->aleatoire())
                <p class="mt-1 text-ms-gris">Les repêchés sont placés selon leur classement : « Repêché 1 » est le mieux classé.</p>
            @endif
        </div>
        <p class="mt-3 text-xs font-semibold text-ms-bleu sm:hidden" aria-hidden="true">Faites glisser le tableau vers la gauche pour voir la suite →</p>
        <div class="mt-3 overflow-x-auto pb-2">
            {{-- Arbre : les matchs vont par paires, reliées par un trait au match du tour suivant --}}
            <div class="flex min-w-max gap-8">
                @foreach ($s['tours'] as $tour)
                    @php $premier = $loop->first; $dernier = $loop->last; @endphp
                    <div class="flex w-48 flex-col sm:w-52">
                        <p class="mb-3 text-center text-xs font-bold uppercase tracking-wide text-ms-gris">{{ $tour['nom'] }}</p>
                        <div class="flex flex-1 flex-col justify-around gap-3">
                            @foreach (collect($tour['matchs'])->chunk($dernier ? 1 : 2) as $paire)
                                <div @class(['relative flex flex-1 flex-col justify-around gap-3',
                                    // trait vertical qui réunit les deux matchs de la paire
                                    'after:absolute after:-right-4 after:top-1/4 after:bottom-1/4 after:border-r-2 after:border-ms-ligne' => ! $dernier && $paire->count() === 2])>
                                    @foreach ($paire as $m)
                                        <div @class(['ms-arbre-match relative',
                                            'before:absolute before:-left-4 before:top-1/2 before:w-4 before:border-t-2 before:border-ms-ligne' => ! $premier,
                                            'after:absolute after:-right-4 after:top-1/2 after:w-4 after:border-t-2 after:border-ms-ligne' => true])>
                                <div class="overflow-hidden rounded-2xl bg-white shadow-[0_10px_24px_-20px_rgba(0,10,103,.6)] ring-1 {{ $dernier ? 'ring-2 ring-ms-jaune' : 'ring-ms-ligne' }}">
                                    <p class="flex items-center justify-between gap-2 border-b border-ms-ligne/70 bg-ms-fond px-3 py-1 text-[11px] font-bold text-ms-bleu">
                                        <span>{{ $m['libelle'] }}</span>@if (! empty($m['date']))<span class="font-semibold text-ms-gris">{{ $m['date']->translatedFormat('j M') }}</span>@endif
                                    </p>
                                    @foreach ([['a', $m['a'], $m['repecheA'], $m['codeA'] ?? null, $m['scoreA'] ?? null], ['b', $m['b'], $m['repecheB'], $m['codeB'] ?? null, $m['scoreB'] ?? null]] as [$cote, $equipe, $repeche, $code, $score])
                                        @php $gagnant = ($m['gagnant'] ?? null) === $cote; $perdant = ($m['gagnant'] ?? null) && ! $gagnant; @endphp
                                        <p @class(['flex items-center gap-2 px-3 py-1.5 text-sm', 'border-b border-ms-ligne/70' => ! $loop->last, 'bg-green-50' => $gagnant])>
                                            <span @class(['min-w-0 flex-1 truncate', 'italic text-ms-bleu' => $repeche, 'text-ms-gris' => ! $repeche && (str_starts_with($equipe, 'Vainqueur') || $perdant), 'font-bold text-ms-navy' => $gagnant, 'font-semibold' => ! $repeche && ! $perdant && ! str_starts_with($equipe, 'Vainqueur')]) title="{{ $equipe }}">{{ $equipe }}@if ($code && $code !== $equipe)<span class="block text-[11px] font-normal not-italic text-ms-gris">{{ $code }}</span>@endif</span>
                                            @if ($score !== null)<span @class(['ms-titre w-5 text-right text-base tabular-nums', 'text-ms-navy' => $gagnant, 'text-ms-gris' => ! $gagnant])>{{ $score }}</span>@endif
                                            @if ($gagnant)<svg class="size-4 shrink-0 text-green-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-label="qualifiée"><path d="m5 12 5 5L20 7"/></svg>@endif
                                        </p>
                                    @endforeach
                                    @if (! empty($m['tab']))<p class="border-t border-ms-ligne/70 px-3 py-1 text-[11px] font-semibold text-ms-gris">{{ $m['tab'] }}</p>@endif
                                </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <div class="flex w-36 flex-col sm:w-40">
                    <p class="mb-3 text-center text-xs font-bold uppercase tracking-wide text-ms-gris">Champion</p>
                    <div class="flex flex-1 flex-col justify-center">
                        <div class="relative before:absolute before:-left-4 before:top-1/2 before:w-4 before:border-t-2 before:border-ms-jaune {{ $s['champion'] ? 'ms-or shadow-[0_18px_40px_-18px_rgba(201,151,31,.9)]' : 'bg-ms-navy text-white' }} rounded-2xl p-4 text-center">
                            <svg class="mx-auto size-8 {{ $s['champion'] ? 'text-ms-navy' : 'text-ms-jaune' }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17 3V2H7v1H3v4a4 4 0 0 0 4 4h.4A5 5 0 0 0 11 13.9V17H8v2h8v-2h-3v-3.1a5 5 0 0 0 3.6-2.9h.4a4 4 0 0 0 4-4V3h-4ZM5 7V5h2v4a2 2 0 0 1-2-2Zm14 0a2 2 0 0 1-2 2V5h2v2Z"/></svg>
                            @if ($s['champion'])
                                <p class="mt-1 text-[11px] font-bold uppercase tracking-wide">Champion</p>
                                <p class="ms-titre text-xl leading-tight">{{ $s['champion'] }}</p>
                            @else
                                <p class="mt-2 text-sm">Vainqueur de la finale</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($complet)
        {{-- 4. Les petits pourquoi et comment --}}
        <section aria-labelledby="sch-faq">
            <h2 id="sch-faq" class="ms-titre text-2xl">Questions fréquentes</h2>
            <div class="mt-3 divide-y divide-ms-ligne rounded-3xl bg-white ring-1 ring-ms-ligne">
                @foreach (array_filter([
                    ['Pourquoi le tableau compte-t-il '.$s['places'].' équipes ?', 'Un tableau à élimination directe a besoin de 2, 4, 8, 16 ou 32 équipes pour que chaque match ait un vainqueur qui avance. '.$s['directs'].' équipes sont qualifiées directement'.($s['libres'] ? ' : les '.$s['libres'].' places restantes sont attribuées par '.$systeme->court().'.' : '.')],
                    $s['libres'] ? ['Qui peut être repêché ?', 'Les équipes classées juste après les qualifiés de chaque poule ('.$ord($s['parQualifies'] + 1).'). '.$systeme->explication()] : null,
                    ['Comment sont choisis les adversaires du premier tour ?', 'Système « '.$s['croisement']->court().' » : '.$s['croisement']->explication()],
                    ['Pourquoi deux équipes d’une même poule ne se retrouvent-elles pas au premier tour ?', 'Elles se sont déjà affrontées en poule. Le tableau croise les poules : une équipe joue toujours une équipe d’une autre poule au premier tour.'],
                    ['Que se passe-t-il en cas de match nul dans le tableau final ?', 'Il faut un vainqueur : on tire des tirs au but tout de suite après le match. Le score des tirs au but est enregistré et affiché, par exemple « 1-1 (4 tab 3) », et le vainqueur avance.'],
                    ['Deux équipes ont les mêmes points en poule : qui passe devant ?', 'D’abord la meilleure différence de buts, puis le plus de buts marqués, puis le moins de cartons jaunes. Si tout est égal pour une place qualificative, l’organisation départage.'],
                    ['Quand connaîtra-t-on les vraies affiches ?', 'À la fin des poules'.($s['croisement']->aleatoire() ? ', après le tirage. ' : '. ').'Les noms remplaceront « 1er A », « 2e B »… dans la rubrique Phase finale.'],
                ]) as [$q, $r])
                    <details class="group px-5 py-4">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-semibold">
                            {{ $q }}
                            <svg class="size-5 shrink-0 text-ms-gris transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <p class="mt-2 text-sm text-ms-gris">{{ $r }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endif
