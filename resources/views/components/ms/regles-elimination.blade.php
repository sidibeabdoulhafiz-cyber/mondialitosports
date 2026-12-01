{{--
    Tournoi à élimination directe (mission §6) : format, règles publiées avant le début, puis résultat du tirage
    (têtes de série, exemptions, qui l'a fait et quand).
--}}
@props(['tournoi'])
@php
    $svc = app(\App\Services\EliminationDirecteService::class);
    $nb = $svc->equipes($tournoi)->count();
    $plan = $svc->plan(max($nb, (int) $tournoi->max_equipe, 2));
    $tirage = filled($tournoi->tirage_tableau['duels'] ?? null) ? $tournoi->tirage_tableau : null;
    $exemptes = $tirage ? collect($tirage['ordre'])->take($tirage['exemptions'])->pluck('nom') : collect();
@endphp
<section {{ $attributes->merge(['class' => 'ms-carte space-y-4 p-5 sm:p-6']) }} aria-labelledby="titre-format-ko">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 id="titre-format-ko" class="ms-titre text-2xl">Élimination directe</h2>
        <p class="text-sm font-semibold text-ms-bleu">Tableau de {{ $tirage['taille'] ?? $plan['taille'] }} · {{ $plan['tours'] }} tours · pas de poules</p>
    </div>
    <div class="space-y-1 text-sm leading-relaxed">
        @foreach (preg_split('/\R/', $svc->regles($tournoi)) as $ligne)
            @if (trim($ligne) !== '')<p>{{ $ligne }}</p>@endif
        @endforeach
    </div>
    @if ($tirage)
        <div class="rounded-2xl bg-ms-fond p-4 text-sm">
            <p class="font-semibold">Tirage du tableau : {{ \Illuminate\Support\Carbon::parse($tirage['fait_le'])->translatedFormat('j F Y à H\hi') }}</p>
            <p class="text-ms-gris">{{ $tirage['methode'] }}.@if ($exemptes->isNotEmpty()) Exemptées du premier tour : {{ $exemptes->implode(', ') }}.@endif</p>
            <ol class="mt-3 grid grid-cols-1 gap-x-6 gap-y-1 sm:grid-cols-2">
                @foreach ($tirage['ordre'] as $o)
                    <li><span class="inline-block w-6 tabular-nums text-ms-gris">{{ $o['tete'] }}.</span>{{ $o['nom'] }}@if ($o['fixee']) <span class="text-xs font-semibold text-ms-bleu">tête de série</span>@endif</li>
                @endforeach
            </ol>
        </div>
    @else
        <p class="text-sm text-ms-gris">Le tableau sera tiré au sort et publié ici avant le premier match.</p>
    @endif
</section>
