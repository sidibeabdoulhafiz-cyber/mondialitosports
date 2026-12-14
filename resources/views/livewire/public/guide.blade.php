{{-- Guide d'utilisation : simple, en étapes numérotées, sans aucun terme technique. --}}
@php
    $filtres = ['tous' => 'Tout', 'spectateur' => 'Supporters', 'president' => 'Présidents'];
    $publics = ['president' => ['Présidents', 'bg-ms-navy text-ms-jaune'], 'spectateur' => ['Supporters', 'bg-ms-ciel text-ms-navy'], 'tous' => ['Pour tous', 'bg-ms-fond text-ms-navy']];
@endphp
<div class="ms-page">
    <header class="relative overflow-hidden bg-ms-navy text-white">
        <div class="absolute inset-0 bg-[radial-gradient(120%_120%_at_100%_0%,#0C00FF_0%,#000A67_60%)]" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-4xl px-4 py-12 sm:px-6 sm:py-16">
            <p class="text-sm font-bold uppercase tracking-wide text-ms-jaune">Guide d’utilisation</p>
            <h1 class="ms-titre mt-2 text-4xl sm:text-5xl">Profitez de Mondialito Sports</h1>
            <p class="mt-3 max-w-2xl text-lg text-white/85">Suivre les matchs, acheter vos billets, voter, gérer votre équipe : tout est expliqué ici, pas à pas.</p>
            <div class="mt-6 grid gap-2 sm:flex sm:flex-wrap">
                <a href="{{ route('guide.pdf') }}" class="ms-focus inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-ms-jaune px-6 font-bold text-ms-navy hover:brightness-95">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/></svg>
                    Télécharger le guide (PDF)
                </a>
                @guest
                    <a href="{{ route('connexion', ['creer' => 1]) }}" class="ms-focus inline-flex min-h-12 items-center justify-center rounded-full px-6 font-semibold ring-1 ring-white/40 hover:bg-white/10">Créer mon compte gratuit</a>
                @endguest
            </div>
        </div>
    </header>

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 sm:py-10">
        {{-- Pour qui ? --}}
        <div class="flex gap-1 overflow-x-auto rounded-full bg-white p-1 ring-1 ring-ms-ligne" role="tablist" aria-label="Profil">
            @foreach ($filtres as $cle => $libelle)
                <button type="button" role="tab" wire:click="$set('profil', '{{ $cle }}')" aria-selected="{{ $profil === $cle ? 'true' : 'false' }}"
                    class="ms-focus min-h-11 flex-1 whitespace-nowrap rounded-full px-4 text-sm font-semibold {{ $profil === $cle ? 'bg-ms-navy text-white' : 'text-ms-gris hover:text-ms-navy' }}">{{ $libelle }}</button>
            @endforeach
        </div>

        {{-- Sommaire --}}
        <nav class="mt-6 rounded-3xl bg-white p-5 ring-1 ring-ms-ligne" aria-label="Sommaire du guide">
            <p class="font-bold">Sommaire</p>
            <ol class="mt-3 grid gap-x-6 gap-y-1.5 text-sm sm:grid-cols-2">
                @foreach ($chapitres as $i => $c)
                    <li><a href="#{{ $c['id'] }}" class="ms-lien">{{ $i + 1 }}. {{ $c['titre'] }}</a></li>
                @endforeach
            </ol>
        </nav>

        <div class="mt-8 space-y-6">
            @foreach ($chapitres as $i => $c)
                <section id="{{ $c['id'] }}" class="scroll-mt-24 rounded-3xl bg-white p-5 ring-1 ring-ms-ligne sm:p-7" aria-labelledby="g-{{ $c['id'] }}" wire:key="g-{{ $c['id'] }}">
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $publics[$c['pour']][1] }}">{{ $publics[$c['pour']][0] }}</span>
                    <h2 id="g-{{ $c['id'] }}" class="ms-titre mt-3 text-2xl sm:text-3xl">{{ $i + 1 }}. {{ $c['titre'] }}</h2>
                    <p class="mt-2 text-ms-gris">{{ $c['intro'] }}</p>
                    <ol class="mt-5 space-y-4">
                        @foreach ($c['etapes'] as $k => [$titre, $detail])
                            <li class="flex gap-3">
                                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-ms-jaune text-sm font-bold text-ms-navy">{{ $k + 1 }}</span>
                                <div><p class="font-bold">{{ $titre }}</p><p class="text-sm text-ms-gris">{{ $detail }}</p></div>
                            </li>
                        @endforeach
                    </ol>
                    @if ($c['astuce'])
                        <p class="mt-5 rounded-2xl bg-ms-ciel px-4 py-3 text-sm font-semibold text-ms-bleu"><span class="font-bold">Astuce :</span> {{ $c['astuce'] }}</p>
                    @endif
                </section>
            @endforeach
        </div>

        <div class="mt-8 rounded-3xl bg-ms-navy p-6 text-center text-white">
            <p class="ms-titre text-2xl">Gardez le guide sous la main</p>
            <p class="mt-1 text-white/80">À lire hors connexion, à imprimer ou à envoyer à vos joueurs.</p>
            <a href="{{ route('guide.pdf') }}" class="ms-focus mt-4 inline-flex min-h-12 items-center justify-center rounded-full bg-ms-jaune px-6 font-bold text-ms-navy hover:brightness-95">Télécharger le guide (PDF)</a>
        </div>
    </div>
</div>
