{{-- À propos : une seule colonne, des titres courts, du texte simple. --}}
<div class="ms-page bg-white">
    <article class="mx-auto max-w-3xl px-5 py-14 sm:px-6 sm:py-20">

        <header>
            <h1 class="ms-titre text-4xl uppercase sm:text-6xl">À propos de Mondialito Sports</h1>
            <p class="mt-5 text-xl leading-relaxed text-ms-navy/80">
                Mondialito Sports est une structure ivoirienne qui fait la promotion du sport. Nous informons, couvrons les compétitions,
                facilitons la pratique et mettons en valeur celles et ceux qui font vivre le sport, en Côte d’Ivoire, en Afrique et ailleurs.
            </p>
        </header>

        <section class="mt-14 border-t border-ms-ligne pt-10" aria-labelledby="t-qui">
            <h2 id="t-qui" class="ms-titre text-2xl">Qui sommes-nous</h2>
            <div class="mt-4 space-y-4 text-lg leading-relaxed text-ms-navy/85">
                <p>Nous suivons l’actualité sportive, couvrons les matchs et les événements, et donnons la parole aux sportifs, aux clubs et aux organisateurs.</p>
                <p>Nous ne nous limitons pas aux grandes compétitions : championnats nationaux, tournois de quartier, sport féminin et disciplines peu médiatisées ont aussi leur place.</p>
            </div>
        </section>

        <section class="mt-12 border-t border-ms-ligne pt-10" aria-labelledby="t-faire">
            <h2 id="t-faire" class="ms-titre text-2xl">Ce que nous faisons</h2>
            <dl class="mt-5 grid grid-cols-1 gap-x-10 gap-y-5 sm:grid-cols-2">
                @foreach ([
                    ['Informer', 'Actualités, résultats et annonces.'],
                    ['Analyser', 'Statistiques, décryptages et avis signés.'],
                    ['Couvrir', 'Reportages, compétitions et conférences de presse.'],
                    ['Valoriser', 'Portraits, interviews et parcours de sportifs.'],
                    ['Promouvoir', 'Disciplines, clubs, associations et compétitions.'],
                    ['Divertir', 'Vidéos, jeux et contenus interactifs.'],
                ] as [$verbe, $texte])
                    <div>
                        <dt class="font-bold text-ms-navy">{{ $verbe }}</dt>
                        <dd class="mt-1 text-ms-gris">{{ $texte }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="mt-12 border-t border-ms-ligne pt-10" aria-labelledby="t-valeurs">
            <h2 id="t-valeurs" class="ms-titre text-2xl">Nos valeurs</h2>
            <p class="mt-4 text-lg leading-relaxed text-ms-navy/85">
                Passion, crédibilité, proximité, diversité, engagement et excellence.
                Concrètement : des informations vérifiées, une présence sur le terrain et de la place pour toutes les disciplines.
            </p>
        </section>

        <section class="mt-12 border-t border-ms-ligne pt-10" aria-labelledby="t-sports">
            <h2 id="t-sports" class="ms-titre text-2xl">Les sports que nous couvrons</h2>
            <p class="mt-4 text-lg leading-relaxed text-ms-navy/85">
                Football, football petit poteau (Tchintchin), maracana, basketball, handball, volleyball, athlétisme,
                sports de combat, sport féminin et sport business.
            </p>
        </section>

        <section class="mt-12 border-t border-ms-ligne pt-10" aria-labelledby="t-competitions">
            <h2 id="t-competitions" class="ms-titre text-2xl">Nos compétitions</h2>
            <p class="mt-4 text-lg leading-relaxed text-ms-navy/85">
                Nous organisons aussi nos propres tournois : Mondialito, KO Mondialito et Veteran Ligue Mondialito.
            </p>
            <p class="mt-4 text-lg leading-relaxed text-ms-navy/85">
                Le plus connu est le <strong>Mondialito de Toumodi</strong> : organisé chaque année par Mondialito Sports à Toumodi,
                c’est le tournoi principal de la région du Bélier. Calendrier, résultats, classements, joueurs et palmarès de toutes les
                éditions sont sur ce site.
            </p>
            <a href="{{ route('tournois') }}" wire:navigate class="ms-focus mt-3 inline-block font-semibold text-ms-bleu underline-offset-4 hover:underline">Voir les tournois</a>
        </section>

        <section class="mt-12 rounded-2xl bg-ms-fond p-6 sm:p-8" aria-labelledby="t-contact">
            <h2 id="t-contact" class="ms-titre text-2xl">Travailler avec nous</h2>
            <p class="mt-3 text-ms-navy/85">Sportif, club, organisateur ou partenaire : écrivez-nous.</p>
            <a href="{{ route('contact') }}" wire:navigate class="ms-focus mt-5 inline-flex rounded-full bg-ms-bleu px-6 py-3 font-semibold text-white hover:bg-ms-navy">Nous contacter</a>
        </section>
    </article>
</div>
