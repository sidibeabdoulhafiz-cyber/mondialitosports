@php
    $f = config('mondialito.fondateur');
    $initiales = collect(explode(' ', (string) $f['nom']))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('');
@endphp
<div class="ms-page">
    {{-- En-tête --}}
    <header class="relative overflow-hidden bg-ms-navy text-white">
        <img src="{{ asset('images/logo-blanc.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -right-20 top-1/2 w-[520px] max-w-none -translate-y-1/2 opacity-[0.07]">
        <div class="relative mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-20">
            <h1 class="ms-titre text-5xl sm:text-7xl">Le média qui fait vivre le sport</h1>
            <p class="mt-4 max-w-2xl text-lg text-white/80 sm:text-xl">
                Mondialito Sports informe, couvre et valorise le sport en Côte d’Ivoire, en Afrique et à l’international.
            </p>
        </div>
    </header>

    {{-- Qui sommes-nous --}}
    <section class="bg-white py-16 sm:py-24" aria-labelledby="t-presentation">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-[0.9fr_1.1fr] lg:gap-16">
            <div>
                <p class="text-sm font-semibold text-ms-bleu">Qui sommes-nous</p>
                <h2 id="t-presentation" class="ms-titre mt-2 text-5xl sm:text-6xl">Donner de la visibilité à tout ce qui fait vivre le sport.</h2>
            </div>
            <div class="space-y-5 text-lg leading-relaxed text-ms-navy/85">
                <p>Mondialito Sports est un <strong>média sportif</strong> dédié à l’information, à la promotion et à la valorisation du sport en Côte d’Ivoire, en Afrique et à l’international.</p>
                <p>À travers ses plateformes, il informe le public sur l’actualité sportive, couvre les compétitions, met en lumière les performances des sportifs et donne la parole aux acteurs qui font vivre le sport.</p>
                <p>Sa particularité : ne pas se limiter aux grandes compétitions internationales. Championnats nationaux, tournois locaux, disciplines moins médiatisées, sport féminin : Mondialito Sports s’intéresse à tous ceux qui contribuent au développement du sport.</p>
            </div>
        </div>
    </section>

    {{-- Mission, vision, piliers éditoriaux --}}
    <section class="py-16 sm:py-24" aria-labelledby="t-mission">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid gap-4 md:grid-cols-2">
                <article class="rounded-3xl bg-ms-navy p-7 text-white">
                    <h2 id="t-mission" class="ms-titre text-4xl text-ms-jaune">Notre mission</h2>
                    <p class="mt-3 text-lg leading-relaxed text-white/85">Informer le public sur l’actualité sportive, promouvoir les disciplines, valoriser les talents et contribuer à la visibilité du mouvement sportif ivoirien et africain.</p>
                </article>
                <article class="rounded-3xl bg-white p-7 ring-1 ring-ms-ligne">
                    <h2 class="ms-titre text-4xl text-ms-bleu">Notre vision</h2>
                    <p class="mt-3 text-lg leading-relaxed text-ms-navy/85">Devenir un média sportif de référence en Côte d’Ivoire puis en Afrique, reconnu pour la qualité de son information, la diversité de sa couverture et sa contribution à la promotion du sport.</p>
                </article>
            </div>

            <h2 class="ms-titre mt-16 text-4xl sm:text-5xl">Nos six piliers éditoriaux</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['Informer', 'Actualités, résultats, annonces et informations sportives.'],
                    ['Analyser', 'Décryptages, commentaires, statistiques et opinions clairement identifiées.'],
                    ['Couvrir', 'Reportages, événements, compétitions et conférences de presse.'],
                    ['Valoriser', 'Portraits, interviews, parcours et performances des sportifs.'],
                    ['Promouvoir', 'Mise en lumière des disciplines, clubs, associations et compétitions.'],
                    ['Divertir', 'Formats vidéo, contenus interactifs, jeux et séquences sportives.'],
                ] as [$verbe, $texte])
                    <article class="rounded-3xl bg-white p-6 ring-1 ring-ms-ligne">
                        <h3 class="ms-titre text-4xl text-ms-bleu">{{ $verbe }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ms-gris">{{ $texte }}</p>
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

    {{-- Valeurs et domaines couverts --}}
    <section class="bg-white py-16 sm:py-24" aria-labelledby="t-valeurs">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 id="t-valeurs" class="ms-titre text-5xl sm:text-6xl">Nos valeurs</h2>
            <dl class="mt-8 grid gap-x-10 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['Passion', 'Le sport est au cœur de notre engagement.'],
                    ['Crédibilité', 'Exactitude des informations et vérification des faits.'],
                    ['Proximité', 'Proches des sportifs, des clubs, des associations et des communautés.'],
                    ['Diversité', 'De la visibilité pour toutes les disciplines sportives.'],
                    ['Engagement', 'Une contribution active à la promotion et au développement du sport.'],
                    ['Excellence', 'La qualité dans nos contenus et dans notre travail.'],
                ] as [$valeur, $texte])
                    <div class="border-t-4 border-ms-jaune pt-4">
                        <dt class="text-lg font-bold">{{ $valeur }}</dt>
                        <dd class="mt-1 text-sm leading-relaxed text-ms-gris">{{ $texte }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-14 rounded-3xl bg-ms-fond p-6 sm:p-8">
                <h3 class="font-bold">Une couverture omnisports</h3>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach (['Football', 'Football petit poteau (Tchintchin)', 'Basketball', 'Maracana', 'Athlétisme', 'Sport féminin', 'Handball', 'Volleyball', 'Sports de combat', 'Sport business'] as $sport)
                        <span class="rounded-full bg-white px-4 py-2 text-sm font-semibold ring-1 ring-ms-ligne">{{ $sport }}</span>
                    @endforeach
                </div>
                <p class="mt-4 text-sm text-ms-gris">Nos compétitions : Mondialito, KO Mondialito et Veteran Ligue Mondialito.</p>
            </div>
        </div>
    </section>

    {{-- Rejoindre l'aventure --}}
    <section class="py-16 sm:py-24" aria-labelledby="t-rejoindre">
        <div class="mx-auto max-w-4xl px-4 text-center sm:px-6">
            <h2 id="t-rejoindre" class="ms-titre text-5xl sm:text-6xl">Une place pour vous dans l’aventure</h2>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-ms-gris">
                Sportif, club, organisateur, partenaire ou passionné : faites vivre le sport avec Mondialito Sports.
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('contact') }}" wire:navigate class="ms-focus inline-flex rounded-full bg-ms-bleu px-6 py-3 font-semibold text-white hover:bg-ms-navy">Nous contacter</a>
                <a href="{{ route('actualites') }}" wire:navigate class="ms-focus inline-flex rounded-full px-6 py-3 font-semibold ring-1 ring-ms-ligne hover:bg-white">Suivre nos actualités</a>
            </div>
        </div>
    </section>
</div>
