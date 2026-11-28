@php
    $f = config('mondialito.fondateur');
    $initiales = collect(explode(' ', (string) $f['nom']))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('');
@endphp
<div class="ms-page">
    {{-- En-tête --}}
    <header class="relative overflow-hidden bg-ms-navy text-white">
        <img src="{{ asset('images/logo-blanc.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -right-20 top-1/2 w-[520px] max-w-none -translate-y-1/2 opacity-[0.07]">
        <div class="relative mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-20">
            <h1 class="ms-titre text-5xl sm:text-7xl">À propos</h1>
            <p class="mt-4 max-w-2xl text-lg text-white/80 sm:text-xl">
                Une vision née en Côte d’Ivoire, une mission qui place le sport au service de la jeunesse ivoirienne.
            </p>
        </div>
    </header>

    {{-- Notre histoire --}}
    <section class="bg-white py-16 sm:py-24" aria-labelledby="t-histoire">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-[0.9fr_1.1fr] lg:gap-16">
            <div>
                <p class="text-sm font-semibold text-ms-bleu">Notre histoire</p>
                <h2 id="t-histoire" class="ms-titre mt-2 text-5xl sm:text-6xl">Une idée, un terrain, une ambition.</h2>
            </div>
            <div class="space-y-5 text-lg leading-relaxed text-ms-navy/85">
                <p>Mondialito Sports est né d’un constat simple : le sport local en Côte d’Ivoire manquait de structure, de transparence et de visibilité. Les compétitions s’organisaient dans le désordre, sans classements fiables, sans suivi des performances.</p>
                <p>L’idée fondatrice est de changer cela : créer une organisation capable d’encadrer les compétitions sportives de manière professionnelle, de valoriser les talents locaux et de donner au sport ivoirien la place qu’il mérite.</p>
                <p>De cette vision est née une <strong>association-média sportive</strong> orientée vers la digitalisation, la couverture terrain et l’organisation de compétitions structurées en Côte d’Ivoire.</p>
            </div>
        </div>
    </section>

    {{-- Mission --}}
    <section class="py-16 sm:py-24" aria-labelledby="t-mission">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold text-ms-bleu">Notre mission</p>
                <h2 id="t-mission" class="ms-titre mt-2 text-5xl sm:text-6xl">Valoriser le sport ivoirien. Créer des opportunités.</h2>
                <p class="mt-4 text-ms-gris">Mondialito Sports est un écosystème au service du sport et de la jeunesse de Côte d’Ivoire.</p>
            </div>
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['Promouvoir', 'Le sport ivoirien', 'Couverture terrain, photos, actualités : Mondialito met la lumière sur les talents locaux.'],
                    ['Organiser', 'Des compétitions structurées', 'Tirages transparents, classements automatiques, gestion rigoureuse. Une organisation sans favoritisme.'],
                    ['Former', 'Les jeunes talents', 'Encadrement des sportifs, perfectionnement des pratiques, développement de clubs structurés.'],
                    ['Digitaliser', 'Le sport local', 'Inscriptions en ligne, classements en temps réel, historique des compétitions : le sport à l’ère numérique.'],
                    ['Créer', 'Des opportunités réelles', 'Visibilité, progression, emploi : le sport comme tremplin pour la jeunesse ivoirienne.'],
                    ['Archiver', 'Les performances', 'Licences, palmarès, historique des résultats : chaque performance mérite d’être tracée et reconnue.'],
                ] as [$verbe, $objet, $texte])
                    <article class="rounded-3xl bg-white p-6 ring-1 ring-ms-ligne">
                        <h3><span class="ms-titre block text-4xl text-ms-bleu">{{ $verbe }}</span><span class="mt-1 block font-bold">{{ $objet }}</span></h3>
                        <p class="mt-3 text-sm leading-relaxed text-ms-gris">{{ $texte }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Le fondateur --}}
    <section class="bg-ms-navy py-16 text-white sm:py-24" aria-labelledby="t-fondateur">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 sm:px-6 lg:grid-cols-[380px_1fr] lg:gap-16">
            <figure class="mx-auto w-full max-w-sm">
                <div class="relative aspect-[4/5] overflow-hidden rounded-[2rem] bg-ms-bleu">
                    @if ($f['photo'])
                        <img src="{{ asset('storage/'.$f['photo']) }}" alt="{{ $f['nom'] }}" class="size-full object-cover" loading="lazy">
                    @else
                        <div class="absolute -left-10 top-0 h-full w-24 -skew-x-12 bg-ms-navy/40" aria-hidden="true"></div>
                        <div class="absolute left-16 top-0 h-full w-5 -skew-x-12 bg-ms-jaune" aria-hidden="true"></div>
                        <span class="ms-titre absolute inset-0 grid place-items-center text-[9rem] text-white/95" aria-hidden="true">{{ $initiales }}</span>
                    @endif
                </div>
                <figcaption class="mt-4 text-center">
                    <span class="block text-xl font-bold">{{ $f['nom'] }}</span>
                    <span class="block text-sm text-white/70">{{ $f['role'] }}</span>
                </figcaption>
            </figure>

            <div>
                <p class="text-sm font-semibold text-ms-jaune">Le fondateur</p>
                <h2 id="t-fondateur" class="ms-titre mt-2 text-5xl sm:text-6xl">Un homme, une vision digitale</h2>
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach (['Informaticien', 'Photographe', 'Entrepreneur', 'Passionné de sport'] as $tag)
                        <span class="rounded-full bg-white/10 px-3 py-1 text-sm">{{ $tag }}</span>
                    @endforeach
                </div>
                <div class="mt-6 space-y-4 text-lg leading-relaxed text-white/85">
                    <p><strong class="text-white">{{ $f['nom'] }}</strong> est informaticien, photographe et entrepreneur passionné de sport. Il incarne l’union entre la technologie et le sport, deux domaines qu’il a toujours cherché à faire travailler ensemble.</p>
                    <p>Sa vision : utiliser le numérique comme levier pour professionnaliser le sport ivoirien, structurer les compétitions, former les clubs et ouvrir des portes aux talents qui manquent encore de visibilité.</p>
                </div>
                <blockquote class="mt-8 border-l-4 border-ms-jaune pl-5">
                    <p class="text-xl font-medium leading-snug sm:text-2xl">« Le sport est le langage universel qui unit les peuples. Notre mission : donner à chaque jeune ivoirien les moyens de s’exprimer à travers lui. »</p>
                    <footer class="mt-2 text-sm text-white/70">— {{ $f['nom'] }}</footer>
                </blockquote>
            </div>
        </div>
    </section>

    {{-- Valeurs et disciplines --}}
    <section class="bg-white py-16 sm:py-24" aria-labelledby="t-valeurs">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 id="t-valeurs" class="ms-titre text-5xl sm:text-6xl">Nos valeurs</h2>
            <dl class="mt-8 grid gap-x-10 gap-y-8 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Transparence', 'Classements et tirages automatisés, sans intervention humaine.'],
                    ['Inclusivité', 'Le sport accessible à tous les jeunes, quelle que soit leur origine.'],
                    ['Innovation', 'Digitalisation complète des compétitions et du suivi sportif.'],
                    ['Engagement', 'Le sport comme moteur de développement personnel et collectif.'],
                ] as [$valeur, $texte])
                    <div class="border-t-4 border-ms-jaune pt-4">
                        <dt class="text-lg font-bold">{{ $valeur }}</dt>
                        <dd class="mt-1 text-sm leading-relaxed text-ms-gris">{{ $texte }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-14 rounded-3xl bg-ms-fond p-6 sm:p-8">
                <h3 class="font-bold">Disciplines et formats couverts</h3>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach (['Football', 'Basketball', 'Maracana', 'Tchinchin', 'Maramonde', 'Veteran League', 'KO Mondialito'] as $sport)
                        <span class="rounded-full bg-white px-4 py-2 text-sm font-semibold ring-1 ring-ms-ligne">{{ $sport }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Rejoindre l'aventure --}}
    <section class="py-16 sm:py-24" aria-labelledby="t-rejoindre">
        <div class="mx-auto max-w-4xl px-4 text-center sm:px-6">
            <h2 id="t-rejoindre" class="ms-titre text-5xl sm:text-6xl">Une place pour vous dans l’aventure</h2>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-ms-gris">
                Président d’équipe, joueur, sponsor ou simple passionné : Mondialito Sports est ouvert à toutes celles et ceux qui croient au potentiel du sport ivoirien.
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('contact') }}" wire:navigate class="ms-focus inline-flex rounded-full bg-ms-bleu px-6 py-3 font-semibold text-white hover:bg-ms-navy">Nous contacter</a>
                <a href="{{ route('actualites') }}" wire:navigate class="ms-focus inline-flex rounded-full px-6 py-3 font-semibold ring-1 ring-ms-ligne hover:bg-white">Suivre nos actualités</a>
            </div>
        </div>
    </section>
</div>
