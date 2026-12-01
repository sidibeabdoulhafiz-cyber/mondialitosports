{{--
    Schéma « Comment se joue le tournoi » pour un tournoi à élimination directe, dessiné à partir des seules règles
    et paramètres du tournoi : il existe avant le moindre match (réunion des présidents, jour du tirage au sort).
    Tour par tour (24 → 12 → 6 → 3 → finale) ou tableau classique (puissance de 2, têtes de série, exemptions).
--}}
@props(['tournoi'])
@php
    use App\Services\Competition\Criteres;
    use App\Services\Competition\Moteur;
    use App\Services\Competition\Regles;
    $t = $tournoi;
    $ed = app(\App\Services\EliminationDirecteService::class);
    $approuvees = $ed->equipes($t)->count();
    $n = max(2, min(64, $approuvees >= 2 && filled($t->tirage_tableau['duels'] ?? null) ? $approuvees : max($approuvees, (int) $t->max_equipe)));
    $tpt = $t->estParTours();
    $etapes = $t->estParEtapes();
    $criteres = Regles::generales($t);
    $regleNul = Regles::NULS[$t->regle_nul ?: 'tirs_au_but'] ?? 'Tirs au but';

    // Les tours prévus, chacun avec ses cases de match
    $tours = [];
    if ($tpt) {
        $avant = 0;   // numéro du dernier match de l'étape précédente
        foreach (Moteur::plan($t, $n) as $i => $tour) {
            $cases = [];
            $prec = $tours[$i - 1] ?? null;
            $debutPrec = $avant - ($prec ? count($prec['cases']) : 0);
            $paires = ($tour['appariement'] ?? '') === 'tableau' ? \App\Services\Competition\Etapes::paires($tour['paires'] ?? '') : [];
            for ($m = 1; $m <= $tour['matchs']; $m++) {
                if ($paires) {
                    [$x, $y] = $paires[$m - 1] ?? [0, 0];
                    $cases[] = ['Vainqueur M'.($debutPrec + $x), 'Vainqueur M'.($debutPrec + $y)];
                } elseif (($tour['protegees_entrantes'] ?? 0) >= $m) {
                    $cases[] = ['Qualifiée directement', 'Qualifiée'];
                } elseif ($tour['type'] === 'finale' && $prec && $prec['exemptes']) {
                    $cases[] = ['Vainqueur du barrage', 'Exemptée'];
                } elseif ($i === 0) {
                    $cases[] = ['Tirage', 'Tirage'];
                } else {
                    $cases[] = ['Qualifiée', 'Qualifiée'];
                }
            }
            $tours[] = $tour + ['cases' => $cases];
            $avant += count($cases);
        }
    } else {
        $plan = $ed->plan($n);
        $pos = $ed->positions($plan['taille']);
        $taille = $plan['taille'];
        $numero = 0;
        $premier = [];
        foreach (array_chunk($pos, 2) as [$a, $b]) {
            $premier[] = ['TS '.$a, $b > $n ? 'Exempt (qualifiée d’office)' : 'TS '.$b];
        }
        $matchsAvant = 0;
        for ($places = $taille; $places >= 2; $places = intdiv($places, 2)) {
            $numero++;
            [$type, $nom] = Moteur::nomTour($places, 0, $numero);
            $nb = intdiv($places, 2);
            $cases = $numero === 1 ? $premier : array_map(fn ($k) => ['Vainqueur M'.($matchsAvant - 2 * $nb + 2 * $k - 1), 'Vainqueur M'.($matchsAvant - 2 * $nb + 2 * $k)], range(1, $nb));
            $exemptes = $numero === 1 ? $plan['exemptions'] : 0;
            $tours[] = ['numero' => $numero, 'nom' => $nom, 'type' => $type, 'equipes' => $places, 'matchs' => $nb - $exemptes, 'exemptes' => $exemptes, 'repeches' => 0,
                'note' => $exemptes ? $exemptes.' tête(s) de série exemptée(s) : il manque '.$exemptes.' équipe(s) pour remplir le tableau de '.$taille.'.' : null, 'cases' => $cases];
            $matchsAvant += $nb;
        }
    }
    $total = array_sum(array_column($tours, 'matchs'));
    $debut = 0;
    foreach ($tours as $k => $tour) {
        $tours[$k]['debut'] = $debut;   // numérotation continue des matchs : M1, M2…
        $debut += count($tour['cases']);
    }
    $maxCases = 5;
@endphp
<section {{ $attributes->merge(['class' => 'space-y-6']) }} aria-labelledby="titre-schema-ko">
    <div>
        <h2 id="titre-schema-ko" class="ms-titre text-3xl">Comment se joue le tournoi</h2>
        <p class="mt-1 text-ms-gris">
            {{ $n }} équipes{{ $approuvees < 2 || ! filled($t->tirage_tableau['duels'] ?? null) ? ' (prévues)' : '' }} · élimination directe, sans poules ·
            {{ $etapes ? (['challenge' => 'Format Challenge', 'personnalise' => 'Format personnalisé'][$t->mode_elimination] ?? '').' · ' : '' }}{{ count($tours) }} {{ $etapes ? 'étapes' : 'tours' }} · {{ $total + ($etapes && $t->petite_finale ? 1 : 0) }} matchs au total
        </p>
    </div>

    {{-- Les règles, avant le premier match --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="ms-carte p-4">
            <p class="text-xs font-bold uppercase tracking-wide text-ms-gris">Tirage au sort</p>
            <p class="mt-1 text-sm font-semibold">{{ $etapes ? 'Tirage au sort par le serveur à chaque étape, sauf les étapes en tableau fixe ; chaque tirage est publié.' : ($tpt ? 'À chaque tour, les confrontations sont tirées au sort par le serveur, puis publiées.' : 'Têtes de série fixées par l’organisation, les autres équipes tirées au sort, une seule fois.') }}</p>
        </div>
        <div class="ms-carte p-4">
            @if ($etapes)
                @php $directe = collect($tours)->first(fn ($x) => ($x['directes'] ?? 0) > 0); @endphp
                <p class="text-xs font-bold uppercase tracking-wide text-ms-gris">Qualification directe</p>
                <p class="mt-1 text-sm font-semibold">{{ $directe ? 'Les '.$directe['directes'].' meilleurs vainqueurs de « '.$directe['nom'].' » passent l’étape suivante et sont protégés : ils ne se rencontrent pas.' : 'Aucune : toutes les équipes jouent chaque étape.' }}</p>
            @else
                <p class="text-xs font-bold uppercase tracking-wide text-ms-gris">Nombre impair d’équipes</p>
                <p class="mt-1 text-sm font-semibold">{{ $tpt ? (Regles::IMPAIRS[$t->regle_impair ?: 'exemption_tirage'] ?? '') : 'Les meilleures têtes de série sont exemptées du premier tour.' }}</p>
            @endif
        </div>
        <div class="ms-carte p-4">
            <p class="text-xs font-bold uppercase tracking-wide text-ms-gris">Match nul</p>
            <p class="mt-1 text-sm font-semibold">{{ $regleNul }}</p>
        </div>
        <div class="ms-carte p-4">
            @php
                $etapeDirecte = $etapes ? collect((array) $t->etapes)->map(fn ($e) => \App\Services\Competition\Etapes::normaliser($e))->first(fn ($e) => $e['qualification_directe']) : null;
                $listeCriteres = $etapeDirecte ? \App\Services\Competition\Etapes::criteresDirectes($etapeDirecte) : $criteres;
            @endphp
            <p class="text-xs font-bold uppercase tracking-wide text-ms-gris">{{ $etapeDirecte ? 'Sélection des meilleurs, dans l’ordre' : 'Départage'.($tpt ? ' (exemption, repêchage, classement)' : '') }}</p>
            <ol class="mt-1 space-y-0.5 text-sm font-semibold">
                @foreach ($listeCriteres as $i => $c)<li>{{ $i + 1 }}. {{ Criteres::libelle($c) }}</li>@endforeach
            </ol>
        </div>
    </div>

    {{-- Le parcours, tour par tour : en colonnes sur ordinateur, à la suite sur téléphone --}}
    <div class="ms-defile -mx-4 overflow-x-auto px-4 pb-2 print:overflow-visible">
        <ol class="flex flex-col gap-3 lg:flex-row lg:items-stretch">
            @foreach ($tours as $i => $tour)
                <li class="flex flex-col gap-2 lg:flex-row lg:items-center">
                    <div class="ms-carte flex w-full flex-col overflow-hidden lg:w-44 print:break-inside-avoid {{ $tour['type'] === 'finale' ? 'ring-2 ring-ms-jaune' : '' }}">
                        <div class="{{ $tour['type'] === 'finale' ? 'bg-ms-jaune text-ms-navy' : 'bg-ms-navy text-white' }} px-4 py-3">
                            <p class="font-bold">{{ \Illuminate\Support\Str::before($tour['nom'], ' (') }}</p>
                            <p class="text-xs opacity-80">{{ $tour['equipes'] }} équipes · {{ $tour['matchs'] }} match{{ $tour['matchs'] > 1 ? 's' : '' }}</p>
                        </div>
                        <ul class="flex-1 space-y-1.5 p-3 text-xs">
                            @foreach (array_slice($tour['cases'], 0, $maxCases) as $k => [$a, $b])
                                @if (str_starts_with($b, 'Exempt ('))
                                    <li class="rounded-lg bg-amber-50 px-2.5 py-1.5 text-amber-900 ring-1 ring-amber-200"><span class="font-semibold">{{ $a }}</span> · {{ $b }}</li>
                                @elseif ($a === 'Qualifiée directement')
                                    <li class="rounded-lg bg-sky-50 px-2.5 py-1.5 text-sky-900 ring-1 ring-sky-200"><span class="text-sky-700">M{{ ($tours[$i]['debut'] ?? 0) + $k + 1 }}</span> · <span class="font-semibold">Qualifiée directe</span> – Vainqueur</li>
                                @else
                                    <li class="rounded-lg bg-ms-fond px-2.5 py-1.5"><span class="text-ms-gris">M{{ ($tours[$i]['debut'] ?? 0) + $k + 1 }}</span> · {{ $a }} <span class="text-ms-gris">–</span> {{ $b }}</li>
                                @endif
                            @endforeach
                            @if (count($tour['cases']) > $maxCases)
                                <li class="px-2.5 py-1 text-ms-gris">… et {{ count($tour['cases']) - $maxCases }} autre{{ count($tour['cases']) - $maxCases > 1 ? 's' : '' }}</li>
                            @endif
                            @if ($tpt && $tour['exemptes'])
                                <li class="rounded-lg bg-amber-50 px-2.5 py-1.5 text-amber-900 ring-1 ring-amber-200"><span class="font-semibold">1 équipe exemptée</span> · va directement en {{ ($tours[$i + 1]['type'] ?? '') === 'finale' ? 'finale' : 'tour suivant' }}</li>
                            @endif
                            @if ($tour['repeches'])
                                <li class="rounded-lg bg-sky-50 px-2.5 py-1.5 text-sky-900 ring-1 ring-sky-200"><span class="font-semibold">1 équipe repêchée</span> · meilleur perdant</li>
                            @endif
                        </ul>
                        @if ($tour['note'])
                            <p class="border-t border-ms-ligne px-3 py-2 text-xs text-ms-gris">{{ $tour['note'] }}</p>
                        @endif
                    </div>
                    <span class="self-center text-2xl font-bold text-ms-bleu" aria-hidden="true"><span class="lg:hidden">↓</span><span class="hidden lg:inline">→</span></span>
                </li>
            @endforeach
            @if ($etapes && $t->petite_finale)
                <li class="flex items-center">
                    <div class="ms-carte w-full p-3 text-xs lg:w-40"><p class="font-bold">Match pour la 3e place</p><p class="text-ms-gris">Les deux perdants des demi-finales</p></div>
                    <span class="mx-2 hidden text-2xl font-bold text-ms-bleu lg:inline" aria-hidden="true">·</span>
                </li>
            @endif
            <li class="flex items-center">
                <div class="flex w-full items-center gap-3 rounded-2xl bg-ms-navy p-4 text-white lg:w-auto lg:flex-col lg:gap-2 lg:p-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-ms-jaune text-ms-navy" aria-hidden="true">
                        <svg class="size-6" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3V2H7v1H3v4a4 4 0 0 0 4 4h.4A5 5 0 0 0 11 13.9V17H8v2h8v-2h-3v-3.1a5 5 0 0 0 3.6-2.9h.4a4 4 0 0 0 4-4V3h-4ZM5 7V5h2v4a2 2 0 0 1-2-2Zm14 0a2 2 0 0 1-2 2V5h2v2Z"/></svg>
                    </span>
                    <span class="font-bold">Champion</span>
                </div>
            </li>
        </ol>
    </div>

    <p class="text-sm text-ms-gris">
        Chaque match a un vainqueur ; le perdant est éliminé. {{ $tpt ? 'Les cases indiquent la règle : les noms des équipes apparaissent après chaque tirage publié.' : 'Les numéros de tête de série deviennent des noms d’équipes au moment du tirage.' }}
        @if ($approuvees >= 2 && ! filled($t->tirage_tableau['duels'] ?? null) && $approuvees !== (int) $t->max_equipe)
            Schéma calculé pour {{ $n }} équipes inscrites.
        @endif
    </p>
</section>
