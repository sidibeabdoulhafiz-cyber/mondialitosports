@php $u = auth()->user(); @endphp
<div class="space-y-8">
    <div class="flex items-center gap-4">
        <x-ms.avatar :user="$u" taille="md" class="!size-14 !text-lg" />
        <div class="min-w-0">
            <h1 class="ms-titre truncate text-[clamp(1.75rem,7vw,2.5rem)] leading-tight">Bonjour {{ \Illuminate\Support\Str::of($u->name)->before(' ') }}</h1>
            <p class="text-ms-gris">{{ $u->libelleRole() }}</p>
        </div>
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
            <p class="text-sm"><strong>Confirmez votre adresse e-mail</strong> : saisissez le code à 6 chiffres reçu à {{ $u->email }}. Elle sert à recevoir vos billets et à voter.</p>
            <a href="{{ route('email.code') }}" class="ms-focus inline-flex min-h-10 items-center rounded-full bg-ms-navy px-4 text-sm font-bold text-white hover:bg-ms-bleu">Saisir mon code</a>
        </div>
    @endunless

    {{-- Espace administrateur : décisions en attente --}}
    @if ($u->estAdmin())
        <section class="rounded-3xl bg-ms-navy p-5 text-white" aria-labelledby="t-admin">
            <h2 id="t-admin" class="ms-titre text-xl">À traiter dans l’administration</h2>
            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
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
            <p class="relative text-sm text-white/70">Votre billet</p>
            <p class="ms-titre relative mt-1 pr-16 text-2xl leading-tight">{{ $prochain->offre?->libelle }}</p>
            <p class="relative mt-1 pr-16 text-sm text-white/80">{{ $prochain->titulaire }}@if ($f?->date_planifie) · {{ $f->date_planifie->translatedFormat('l j F, H\hi') }}@endif</p>
            <span class="relative mt-4 inline-flex min-h-10 items-center rounded-full bg-white px-4 text-sm font-bold text-ms-navy">Afficher le QR code</span>
        </a>
    @endif


    {{-- Le sport : tournoi actif (matchs à venir, derniers scores), sinon les derniers champions --}}
    @if ($actif)
        <section aria-labelledby="t-actif" class="space-y-4">
            <a href="{{ route('tournois.show', $actif) }}" wire:navigate class="ms-focus group relative flex min-h-36 flex-col justify-end overflow-hidden rounded-3xl bg-ms-navy p-5 text-white sm:p-6">
                @if ($actif->photo_couverture)
                    <img src="{{ asset('storage/'.$actif->photo_couverture) }}" alt="" class="absolute inset-0 size-full object-cover opacity-45 transition duration-500 group-hover:scale-[1.03]">
                    <div class="absolute inset-0 bg-gradient-to-t from-ms-navy to-ms-navy/10" aria-hidden="true"></div>
                @endif
                <span class="relative inline-flex w-fit items-center gap-1.5 rounded-full bg-ms-jaune px-3 py-1 text-xs font-bold text-ms-navy">
                    @if ($actif->statut?->value === 'en_cours')<span class="ms-direct-point size-1.5 rounded-full bg-ms-direct" aria-hidden="true"></span>@endif
                    {{ $actif->statut?->label() }}
                </span>
                <h2 id="t-actif" class="ms-titre relative mt-2 text-2xl sm:text-3xl">{{ $actif->nom }}</h2>
                <span class="relative mt-1 inline-flex items-center gap-1 text-sm font-semibold text-white/85">Voir le tournoi
                    <svg class="size-4 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></span>
            </a>

            @if ($aVenir->isEmpty() && $resultats->isEmpty())
                <p class="rounded-3xl bg-white px-5 py-4 text-sm text-ms-gris ring-1 ring-ms-ligne">Le calendrier des matchs sera publié ici dès le tirage au sort. Activez les <a href="{{ route('alertes') }}" wire:navigate class="ms-lien">alertes</a> pour être prévenu.</p>
            @endif
            @foreach ([['À venir', $aVenir, 'av'], ['Derniers résultats', $resultats, 're']] as [$titre, $liste, $cle])
                @if ($liste->isNotEmpty())
                    <div>
                        <div class="mb-2 flex items-baseline justify-between">
                            <h3 class="text-lg font-bold">{{ $titre }}</h3>
                            <a href="{{ route('tournois.matchs', $actif) }}" wire:navigate class="ms-lien text-sm">Tous les matchs</a>
                        </div>
                        <div class="ms-defile -mx-4 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-1 sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0">
                            @foreach ($liste as $m)
                                <x-ms.carte-match :match="$m" wire:key="{{ $cle }}-{{ $m->id }}" class="w-[85%] shrink-0 snap-start sm:w-auto" />
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </section>
    @elseif ($champions->isNotEmpty())
        <section aria-labelledby="t-palmares">
            <div class="mb-3 flex items-baseline justify-between">
                <h2 id="t-palmares" class="ms-titre text-2xl">Palmarès</h2>
                <a href="{{ route('palmares') }}" wire:navigate class="ms-lien text-sm">Tout le palmarès</a>
            </div>
            <p class="mb-3 text-sm text-ms-gris">Aucun tournoi en cours : revivez les derniers champions en attendant la prochaine édition.</p>
            <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @foreach ($champions as $t)
                    <li class="flex items-center gap-4 rounded-3xl bg-white p-4 ring-1 ring-ms-ligne">
                        <x-ms.equipe-logo :equipe="$t->champion" taille="md" />
                        <div class="min-w-0">
                            <p class="truncate font-bold">{{ $t->champion->nom }}</p>
                            <p class="truncate text-sm text-ms-gris">Champion · {{ $t->nom }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Espace président : l'essentiel du règlement --}}
    @foreach ($mesTournois as $e)
        <section wire:key="regle-{{ $e->id }}" class="rounded-3xl bg-white p-5 ring-1 ring-ms-ligne" aria-labelledby="t-regle-{{ $e->id }}">
            <h2 id="t-regle-{{ $e->id }}" class="ms-titre text-xl">{{ $e->nom }} · l’essentiel du règlement</h2>
            <p class="text-sm text-ms-gris">{{ $e->tournoi->nom }}</p>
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
            [route('compte.billets'), 'Mes billets', $nbBillets],
            ...($u->peutGererEquipe() ? [[route('compte.equipes'), 'Mon équipe', $nbEquipes], [route('compte.paiements'), 'Paiements', $nbPaiements]]
                : [[route('tournois'), 'Tournois', null], [route('palmares'), 'Palmarès', null]]),
            [route('alertes'), 'Alertes', null],
        ] as [$lien, $libelle, $n])
            <a href="{{ $lien }}" wire:navigate class="ms-focus flex min-h-24 flex-col justify-between rounded-3xl bg-white p-4 ring-1 ring-ms-ligne transition hover:ring-ms-bleu/40">
                <span class="text-sm font-semibold text-ms-gris">{{ $libelle }}</span>
                @if ($n !== null)<span class="ms-score text-3xl">{{ $n }}</span>@else<span class="text-sm font-bold text-ms-bleu">Voir</span>@endif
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
