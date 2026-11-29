@php
    $t = $tournoi;
    $prix = (int) $t->prix_licence;
    $prixTexte = number_format($prix, 0, ',', ' ').' F CFA';
@endphp
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-12">
    <h1 class="ms-titre text-4xl">Licences</h1>
    <p class="mt-2 max-w-2xl text-ms-gris">
        Chaque équipe reçoit {{ $t->licences_gratuites === null ? 'ses licences' : $t->licences_gratuites.' licence'.($t->licences_gratuites > 1 ? 's' : '') }} offerte{{ $t->licences_gratuites === 1 ? '' : 's' }}.
        @if ($prix > 0) Au-delà, chaque licence coûte <strong class="text-ms-navy">{{ $prixTexte }}</strong>, payable avec Wave.
            @if ($t->licences_supplementaires_max !== null) Chaque équipe peut acheter au plus <strong class="text-ms-navy">{{ $t->licences_supplementaires_max }}</strong> licence{{ $t->licences_supplementaires_max > 1 ? 's' : '' }} supplémentaire{{ $t->licences_supplementaires_max > 1 ? 's' : '' }}. @endif
        @endif
    </p>

    @if (session('succes'))
        <p role="status" class="mt-5 rounded-2xl bg-green-50 px-5 py-4 text-sm font-semibold text-green-900 ring-1 ring-green-200">{{ session('succes') }}</p>
    @endif

    {{-- ═══ Président : la gestion se fait dans son espace ═══ --}}
    @if ($equipe)
        <section class="mt-8 flex flex-col gap-4 rounded-2xl bg-ms-navy p-5 text-white sm:flex-row sm:items-center sm:justify-between" aria-labelledby="t-equipe">
            <div>
                <p class="text-sm text-white/70">Président de</p>
                <h2 id="t-equipe" class="ms-titre text-2xl">{{ $equipe->nom }}</h2>
                <p class="mt-1 text-sm text-white/80">Licences, achat et joueurs se gèrent dans votre espace président.</p>
            </div>
            <a href="{{ route('compte.licences', $equipe) }}" wire:navigate class="ms-focus inline-flex min-h-12 shrink-0 items-center justify-center rounded-full bg-ms-jaune px-6 font-bold text-ms-navy hover:brightness-95">Gérer les licences de mon équipe</a>
        </section>
    @elseif (! auth()->user()?->estAdmin())
        <section class="mt-8 rounded-2xl bg-white p-6 ring-2 ring-ms-bleu" aria-labelledby="t-president">
            <h2 id="t-president" class="ms-titre text-2xl">Vous êtes président d’équipe ?</h2>
            <p class="mt-2 text-ms-navy/85">Connectez-vous : vos joueurs et leurs licences se gèrent dans votre espace président.</p>
            @guest
                <a href="{{ route('connexion', ['retour' => route('tournois.licences', $tournoi)]) }}" class="ms-focus mt-4 inline-flex min-h-11 items-center rounded-full bg-ms-bleu px-6 font-bold text-white hover:bg-ms-navy">Se connecter</a>
            @else
                <p class="mt-3 text-sm text-ms-gris">Votre compte n’est président d’aucune équipe de ce tournoi.</p>
            @endguest
        </section>
    @endif

    {{-- ═══ Vérifier une licence (les listes des équipes ne sont pas publiques) ═══ --}}
    <section class="mt-8 ms-carte p-5" aria-labelledby="t-verifier">
        <h2 id="t-verifier" class="font-bold">Vérifier une licence</h2>
        <p class="mt-1 text-sm text-ms-gris">Saisissez le numéro inscrit sur la carte, ou scannez son QR code.</p>
        <input type="search" wire:model.live.debounce.400ms="numero" placeholder="MS-2026-XXXXX" autocomplete="off"
            class="ms-focus mt-3 block min-h-11 w-full max-w-sm rounded-full border border-ms-ligne bg-white px-4 font-mono uppercase">
        @if ($trouvee)
            @php $valide = $trouvee->statut->value === 'active' && (! $trouvee->expire_at || $trouvee->expire_at->isFuture()); @endphp
            <a href="{{ route('licences.show', $trouvee->numero_licence) }}" wire:navigate class="ms-focus mt-3 flex max-w-sm items-center justify-between gap-3 rounded-2xl px-4 py-3 {{ $valide ? 'bg-green-50 text-green-900' : 'bg-red-50 text-red-900' }}">
                <span><strong>{{ $trouvee->joueur?->prenom }} {{ $trouvee->joueur?->nom }}</strong><span class="block text-sm">{{ $trouvee->equipe?->nom }}</span></span>
                <span class="font-bold">{{ $valide ? 'Valide' : 'Non valide' }}</span>
            </a>
        @elseif (strlen(trim($numero)) >= 6)
            <p class="mt-3 text-sm font-semibold text-ms-direct">Aucune licence de ce tournoi ne porte ce numéro.</p>
        @endif
    </section>

    {{-- ═══ Administration : toutes les équipes ═══ --}}
    @if ($toutes->isNotEmpty())
        <h2 class="ms-titre mt-10 text-2xl">Toutes les licences <span class="text-base font-normal text-ms-gris">(visible par l’administration seulement)</span></h2>
        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach ($toutes as $nomEquipe => $lignes)
                <section class="ms-carte overflow-hidden" wire:key="eq-{{ md5($nomEquipe) }}">
                    <h3 class="bg-ms-navy px-5 py-3 font-semibold text-white">{{ $nomEquipe }}</h3>
                    <ul class="divide-y divide-ms-ligne">
                        @foreach ($lignes as $l)
                            <li><a href="{{ route('licences.show', $l->numero_licence) }}" wire:navigate class="ms-focus flex min-h-12 items-center justify-between gap-3 px-5 py-2 hover:bg-ms-fond">
                                <span class="min-w-0"><span class="block truncate font-medium">{{ $l->joueur?->prenom }} {{ $l->joueur?->nom }}</span><span class="font-mono text-xs text-ms-gris">{{ $l->numero_licence }}</span></span>
                                <span class="shrink-0 text-xs font-semibold text-ms-gris">{{ $l->est_gratuit ? 'Offerte' : 'Payée' }}</span>
                            </a></li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
</div>
