{{-- Page de service : un titre, une introduction, le détail du service, une FAQ et un appel à nous contacter. --}}
<div class="ms-page bg-white">
    <article class="mx-auto max-w-3xl px-5 py-14 sm:px-6 sm:py-20">

        <nav aria-label="Fil d’Ariane" class="text-sm text-ms-gris">
            <a href="{{ route('accueil') }}" wire:navigate class="ms-focus hover:text-ms-navy">Accueil</a>
            <span aria-hidden="true" class="mx-1.5">›</span>
            <span class="text-ms-navy">{{ $p['court'] }}</span>
        </nav>

        <header class="mt-6">
            <h1 class="ms-titre text-4xl sm:text-5xl">{{ $p['titre'] }}</h1>
            <p class="mt-5 text-xl leading-relaxed text-ms-navy/80">{{ $p['intro'] }}</p>
            <a href="{{ route('contact', ['demande' => $p['demande']]) }}" wire:navigate
               class="ms-focus mt-8 inline-flex min-h-12 items-center justify-center rounded-full bg-ms-navy px-6 font-bold text-white transition hover:bg-ms-bleu">
                {{ $p['bouton'] }}
            </a>
        </header>

        <section class="mt-14 border-t border-ms-ligne pt-10" aria-labelledby="t-detail">
            <h2 id="t-detail" class="ms-titre text-2xl">Ce que nous faisons pour vous</h2>
            <div class="mt-6 space-y-7">
                @foreach ($p['sections'] as [$titre, $texte])
                    <div>
                        <h3 class="text-lg font-bold text-ms-navy">{{ $titre }}</h3>
                        <p class="mt-1.5 text-lg leading-relaxed text-ms-navy/85">{{ $texte }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="mt-12 border-t border-ms-ligne pt-10" aria-labelledby="t-faq">
            <h2 id="t-faq" class="ms-titre text-2xl">Questions fréquentes</h2>
            <div class="mt-5 divide-y divide-ms-ligne">
                @foreach ($p['faq'] as [$question, $reponse])
                    <details class="group py-4">
                        <summary class="ms-focus flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-ms-navy">
                            {{ $question }}
                            <svg class="size-5 shrink-0 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <p class="mt-3 leading-relaxed text-ms-navy/80">{{ $reponse }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        <section class="mt-12 rounded-3xl bg-ms-navy p-6 text-white sm:p-8" aria-labelledby="t-contact">
            <h2 id="t-contact" class="ms-titre text-2xl">Parlons de votre projet</h2>
            <p class="mt-2 text-white/75">Chaque demande reçoit une référence et une réponse sous 48 heures.</p>
            <a href="{{ route('contact', ['demande' => $p['demande']]) }}" wire:navigate
               class="ms-focus mt-5 inline-flex min-h-12 items-center justify-center rounded-full bg-ms-jaune px-6 font-bold text-ms-navy transition hover:brightness-95">
                {{ $p['bouton'] }}
            </a>
        </section>

        <nav class="mt-12" aria-labelledby="t-autres">
            <h2 id="t-autres" class="ms-titre text-xl">Nos autres services</h2>
            <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($autres as $slug => $a)
                    <li><a href="{{ route('services.'.$slug) }}" wire:navigate class="ms-focus block rounded-2xl p-4 ring-1 ring-ms-ligne transition hover:ring-ms-navy">
                        <span class="font-bold text-ms-navy">{{ $a['court'] }}</span>
                        <span class="mt-1 block text-sm text-ms-gris">{{ $a['description'] }}</span>
                    </a></li>
                @endforeach
            </ul>
        </nav>
    </article>
</div>
