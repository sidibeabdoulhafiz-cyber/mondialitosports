@php $u = auth()->user(); @endphp
<div class="space-y-8">
    <div>
        <p class="text-ms-gris">Bonjour {{ \Illuminate\Support\Str::of($u->name)->before(' ') }},</p>
        <h1 class="ms-titre text-[clamp(1.9rem,7vw,2.75rem)] leading-tight">Votre espace Mondialito</h1>
        <p class="mt-1 text-sm font-semibold text-ms-bleu">{{ $u->libelleRole() }}</p>
    </div>

    @if (session('succes'))
        <p class="rounded-2xl bg-green-50 px-5 py-4 text-sm font-semibold text-green-900 ring-1 ring-green-200" role="status">{{ session('succes') }}</p>
    @endif
    @if (session('avertissement'))
        <p class="rounded-2xl bg-ms-jaune/40 px-5 py-4 text-sm font-semibold text-ms-navy ring-1 ring-ms-jaune" role="alert">{{ session('avertissement') }}</p>
    @elseif ($equipesPerdues->isNotEmpty())
        <p class="rounded-2xl bg-ms-jaune/30 px-5 py-4 text-sm text-ms-navy ring-1 ring-ms-jaune/60">
            <strong>Vous n’êtes plus président d’équipe.</strong> Mondialito Sports a retiré ce rôle : vous ne gérez plus {{ $equipesPerdues->join(', ', ' et ') }}.
            <a href="{{ route('contact') }}" wire:navigate class="ms-lien">Nous contacter</a> si c’est une erreur.
        </p>
    @endif
    @error('annulation')<p class="rounded-2xl bg-red-50 px-5 py-4 text-sm font-medium text-red-800 ring-1 ring-red-200" role="alert">{{ $message }}</p>@enderror

    @unless ($u->hasVerifiedEmail())
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-3xl bg-ms-ciel px-5 py-4 ring-1 ring-ms-bleu/15">
            <p class="text-sm"><strong>Confirmez votre adresse e-mail</strong> : cliquez sur le lien reçu à {{ $u->email }}. Elle sert à recevoir vos billets et à voter.</p>
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="ms-focus min-h-10 rounded-full bg-white px-4 text-sm font-semibold text-ms-navy ring-1 ring-ms-ligne hover:bg-[#F3F5FC]">Renvoyer le lien</button>
            </form>
        </div>
    @endunless
    @if (session('status') === 'verification-link-sent')
        <p class="rounded-2xl bg-green-50 px-5 py-4 text-sm font-semibold text-green-900 ring-1 ring-green-200">Un nouveau lien de confirmation vient de partir.</p>
    @endif

    {{-- Espace administrateur : décisions en attente --}}
    @if ($u->estAdmin())
        <section class="rounded-3xl bg-ms-navy p-5 text-white" aria-labelledby="t-admin">
            <h2 id="t-admin" class="ms-titre text-xl">À traiter dans l’administration</h2>
            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-3">
                @foreach ($aTraiter as [$libelle, $n, $lien])
                    <a href="{{ $lien }}" class="ms-focus flex items-center justify-between gap-3 rounded-2xl bg-white/10 px-4 py-3 hover:bg-white/15">
                        <span class="text-sm">{{ $libelle }}</span>
                        <span class="ms-score rounded-full px-2.5 text-xl {{ $n ? 'bg-ms-jaune text-ms-navy' : 'text-white/60' }}">{{ $n }}</span>
                    </a>
                @endforeach
            </div>
            <a href="{{ url('/admin') }}" class="ms-focus mt-4 inline-flex min-h-11 items-center rounded-full bg-white px-5 text-sm font-bold text-ms-navy">Ouvrir l’administration</a>
        </section>
    @endif

    {{-- Espace contrôleur : le scanner en premier --}}
    @if ($u->peutControler() && ! $u->estAdmin())
        <a href="{{ route('billets.controle.index') }}" wire:navigate class="ms-focus flex items-center gap-4 rounded-3xl bg-ms-navy p-5 text-white">
            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-ms-jaune text-ms-navy" aria-hidden="true">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M8 12h8"/></svg>
            </span>
            <span><span class="block font-bold">Contrôle à l’entrée</span><span class="block text-sm text-white/80">Scannez le QR code des billets des spectateurs.</span></span>
        </a>
    @endif

    {{-- À faire : achats non réglés --}}
    @if ($aRegler->isNotEmpty())
        <section aria-labelledby="t-afaire">
            <h2 id="t-afaire" class="ms-titre mb-3 text-xl">À régler <span class="ml-1 rounded-full bg-ms-jaune px-2 py-0.5 align-middle text-sm text-ms-navy">{{ $aRegler->count() }}</span></h2>
            <div class="space-y-3">
                @foreach ($aRegler as $p)
                    <x-espace.paiement :p="$p" :masquable="false" wire:key="r-{{ $p->id }}" />
                @endforeach
            </div>
        </section>
    @endif
    @if ($enVerification)
        <a href="{{ route('compte.paiements', ['etat' => 'verification']) }}" wire:navigate class="ms-focus flex items-center justify-between gap-3 rounded-3xl bg-white px-5 py-4 ring-1 ring-ms-ligne">
            <span><strong>{{ $enVerification }}</strong> paiement{{ $enVerification > 1 ? 's' : '' }} en cours de vérification par Mondialito</span>
            <svg class="size-5 shrink-0 text-ms-gris" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
        </a>
    @endif

    {{-- Billet le plus récent, prêt à présenter --}}
    @if ($prochain)
        @php $f = $prochain->offre?->fixture; @endphp
        <a href="{{ route('billets.show', $prochain) }}" wire:navigate class="ms-focus relative block overflow-hidden rounded-3xl bg-ms-navy p-5 text-white sm:p-6">
            <div class="absolute -right-8 top-0 h-full w-24 -skew-x-12 bg-ms-bleu" aria-hidden="true"></div>
            <div class="absolute right-12 top-0 h-full w-2 -skew-x-12 bg-ms-jaune" aria-hidden="true"></div>
            <p class="relative text-sm text-white/70">Votre billet</p>
            <p class="ms-titre relative mt-1 pr-16 text-2xl leading-tight">{{ $prochain->offre?->libelle }}</p>
            <p class="relative mt-1 pr-16 text-sm text-white/80">{{ $prochain->titulaire }}@if ($f?->date_planifie) · {{ $f->date_planifie->translatedFormat('l j F, H\hi') }}@endif</p>
            <span class="relative mt-4 inline-flex min-h-10 items-center rounded-full bg-white px-4 text-sm font-bold text-ms-navy">Afficher le QR code</span>
        </a>
    @endif

    {{-- Espace président : l'essentiel du règlement --}}
    @foreach ($mesTournois as $e)
        <section wire:key="regle-{{ $e->id }}" class="rounded-3xl bg-white p-5 ring-1 ring-ms-ligne" aria-labelledby="t-regle-{{ $e->id }}">
            <p class="text-xs font-bold uppercase tracking-wide text-ms-bleu">{{ $e->nom }}</p>
            <h2 id="t-regle-{{ $e->id }}" class="ms-titre mt-0.5 text-xl">L’essentiel du règlement · {{ $e->tournoi->nom }}</h2>
            <ul class="mt-3 space-y-1.5 text-sm">
                @foreach (\App\Support\SchemaTournoi::essentiel($e->tournoi) as $point)
                    <li class="flex gap-2"><span aria-hidden="true" class="mt-1.5 size-1.5 shrink-0 rounded-full bg-ms-bleu"></span><span>{{ $point }}</span></li>
                @endforeach
            </ul>
            <div class="mt-4 flex flex-wrap gap-2 text-sm">
                <a href="{{ route('compte.effectif', $e) }}" wire:navigate class="ms-focus inline-flex min-h-10 items-center rounded-full bg-ms-navy px-4 font-bold text-white hover:bg-ms-bleu">Gérer mes joueurs</a>
                <a href="{{ route('tournois.matchs', $e->tournoi) }}" wire:navigate class="ms-focus inline-flex min-h-10 items-center rounded-full px-4 font-semibold ring-1 ring-ms-ligne hover:bg-[#F3F5FC]">Comment se joue le tournoi</a>
                @if ($e->tournoi->reglement_pdf)
                    <a href="{{ asset('storage/'.$e->tournoi->reglement_pdf) }}" target="_blank" rel="noopener" class="ms-focus inline-flex min-h-10 items-center rounded-full px-4 font-semibold ring-1 ring-ms-ligne hover:bg-[#F3F5FC]">Règlement complet (PDF)</a>
                @endif
            </div>
        </section>
    @endforeach

    {{-- Raccourcis --}}
    <nav class="grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="Rubriques">
        @foreach ([
            [route('compte.billets'), 'Billets valides', $nbBillets],
            [route('compte.paiements'), 'Paiements', $nbPaiements],
            ...($u->peutGererEquipe() ? [[route('compte.equipes'), 'Mon équipe', $nbEquipes]] : [[route('compte.billets'), 'Tous mes billets', null]]),
            [route('profile.edit'), 'Mon profil', null],
        ] as [$lien, $libelle, $n])
            <a href="{{ $lien }}" wire:navigate class="ms-focus flex min-h-24 flex-col justify-between rounded-3xl bg-white p-4 ring-1 ring-ms-ligne transition hover:ring-ms-bleu/40">
                <span class="text-sm font-semibold text-ms-gris">{{ $libelle }}</span>
                @if ($n !== null)<span class="ms-score text-3xl">{{ $n }}</span>@else<span class="text-sm font-bold text-ms-bleu">{{ $lien === route('profile.edit') ? 'Modifier' : 'Voir' }}</span>@endif
            </a>
        @endforeach
    </nav>

    @foreach ($u->peutGererEquipe() ? $ouverts : [] as $t)
        <a href="{{ route('compte.inscription', $t) }}" wire:navigate class="ms-focus flex items-center justify-between gap-3 rounded-3xl bg-ms-jaune px-5 py-4 font-bold text-ms-navy hover:brightness-95">
            Inscrire une équipe : {{ $t->nom }}
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
        </a>
    @endforeach

    {{-- Devenir président d'équipe : discret, en bas de page (ce n'est pas la priorité d'un spectateur) --}}
    @if ($u->estSpectateur())
        <div class="border-t border-ms-ligne pt-5 text-sm text-ms-gris">
            @if ($u->demandePresidenceEnCours())
                <p>Demande de présidence en cours : Mondialito Sports vous confirmera dès qu’elle est acceptée.</p>
            @else
                <details class="group">
                    <summary class="ms-focus inline-flex cursor-pointer list-none items-center gap-1 rounded hover:text-ms-navy">
                        Vous êtes président d’une équipe ?
                        <svg class="size-4 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <p class="mt-2 max-w-md">Pour inscrire une équipe et gérer ses licences, demandez le rôle de président : Mondialito Sports le valide.</p>
                    <button type="button" wire:click="demanderPresidence" class="ms-lien mt-2 font-semibold">Faire la demande</button>
                </details>
            @endif
        </div>
    @endif
</div>
