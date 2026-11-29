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

    {{-- ═══ Président : les licences de SON équipe (mis en avant) ═══ --}}
    @if ($equipe)
        @php
            $nbLicencies = $joueurs->where('etat', 'licencie')->count();
            $nbAttente = $joueurs->where('etat', 'en_attente')->count();
            $sans = $joueurs->where('etat', 'aucune');
            $coches = count($choix);
            $offertes = $gratuites === null ? $coches : min($coches, $gratuites);
            $payantes = $coches - $offertes;
        @endphp
        <section class="mt-8 overflow-hidden rounded-2xl bg-white ring-2 ring-ms-bleu" aria-labelledby="t-equipe">
            <header class="flex flex-wrap items-center justify-between gap-3 bg-ms-navy px-5 py-4 text-white">
                <div>
                    <p class="text-sm text-white/70">Mon équipe</p>
                    <h2 id="t-equipe" class="ms-titre text-2xl">{{ $equipe->nom }}</h2>
                </div>
                <dl class="flex flex-wrap gap-2 text-sm">
                    <div class="rounded-full bg-white/10 px-3 py-1"><dt class="sr-only">Licenciés</dt><dd><strong>{{ $nbLicencies }}</strong> licencié{{ $nbLicencies > 1 ? 's' : '' }}</dd></div>
                    @if ($nbAttente)<div class="rounded-full bg-ms-jaune px-3 py-1 text-ms-navy"><dt class="sr-only">En attente</dt><dd><strong>{{ $nbAttente }}</strong> en attente de paiement</dd></div>@endif
                    <div class="rounded-full bg-white/10 px-3 py-1"><dt class="sr-only">Sans licence</dt><dd><strong>{{ $sans->count() }}</strong> sans licence</dd></div>
                    @if ($gratuites !== null)<div class="rounded-full bg-white/10 px-3 py-1"><dt class="sr-only">Offertes restantes</dt><dd><strong>{{ $gratuites }}</strong> offerte{{ $gratuites > 1 ? 's' : '' }} restante{{ $gratuites > 1 ? 's' : '' }}</dd></div>@endif
                    @if ($payantes !== null && $prix > 0)<div class="rounded-full bg-white/10 px-3 py-1"><dt class="sr-only">Payantes restantes</dt><dd><strong>{{ $payantes }}</strong> licence{{ $payantes > 1 ? 's' : '' }} payante{{ $payantes > 1 ? 's' : '' }} restante{{ $payantes > 1 ? 's' : '' }}</dd></div>@endif
                </dl>
            </header>

            @if ($equipe->statut?->value !== 'approuve')
                <p class="px-5 py-6 text-ms-gris">Les licences seront disponibles quand l’inscription de votre équipe sera validée.</p>
            @elseif ($joueurs->isEmpty())
                <p class="px-5 py-6 text-ms-gris">Ajoutez d’abord vos joueurs à l’équipe.</p>
            @else
                <ul class="divide-y divide-ms-ligne">
                    @foreach ($joueurs as $j)
                        <li wire:key="j-{{ $j->id }}" class="flex min-h-14 items-center gap-3 px-5 py-2">
                            @if ($j->etat === 'aucune')
                                <input type="checkbox" value="{{ $j->id }}" wire:model.live="choix" id="j{{ $j->id }}" class="size-5 shrink-0 rounded accent-[#0C00FF]">
                            @else
                                <span class="size-5 shrink-0" aria-hidden="true"></span>
                            @endif
                            <label for="j{{ $j->id }}" class="min-w-0 flex-1">
                                <span class="block truncate font-semibold">{{ $j->prenom }} {{ $j->nom }}</span>
                                @if ($j->licence)<span class="font-mono text-xs text-ms-gris">{{ $j->licence->numero_licence }}</span>@endif
                            </label>
                            @switch($j->etat)
                                @case('licencie')
                                    @php $valide = $j->licence->statut->value === 'active' && (! $j->licence->expire_at || $j->licence->expire_at->isFuture()); @endphp
                                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold {{ $valide ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800' }}">
                                        {{ $valide ? ($j->licence->est_gratuit ? 'Offerte' : 'Payée') : 'Non valide' }}
                                    </span>
                                    <a href="{{ route('licences.show', $j->licence->numero_licence) }}" wire:navigate class="ms-lien shrink-0 text-sm">Carte</a>
                                    @break
                                @case('en_attente')
                                    <span class="shrink-0 rounded-full bg-ms-jaune px-2.5 py-1 text-xs font-bold text-ms-navy">Paiement en cours</span>
                                    @break
                                @default
                                    <span class="shrink-0 text-xs font-semibold text-ms-gris">Sans licence</span>
                            @endswitch
                        </li>
                    @endforeach
                </ul>

                @if ($sans->isNotEmpty())
                    <div class="flex flex-col gap-3 border-t border-ms-ligne bg-ms-fond px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="text-sm">
                            <button type="button" wire:click="toutCocher" class="ms-lien">Cocher toute l’équipe ({{ $sans->count() }})</button>
                            @if ($coches)
                                <p class="mt-1 text-ms-navy">
                                    {{ $coches }} joueur{{ $coches > 1 ? 's' : '' }} :
                                    @if ($offertes){{ $offertes }} offerte{{ $offertes > 1 ? 's' : '' }}@endif
                                    @if ($offertes && $payantes) + @endif
                                    @if ($payantes)<strong>{{ $payantes }} × {{ $prixTexte }} = {{ number_format($payantes * $prix, 0, ',', ' ') }} F CFA</strong>@endif
                                </p>
                            @endif
                            @error('choix')<p class="mt-1 font-semibold text-ms-direct">{{ $message }}</p>@enderror
                        </div>
                        <button type="button" wire:click="obtenir" wire:loading.attr="disabled" @disabled(! $coches)
                            class="ms-focus inline-flex min-h-11 items-center justify-center rounded-full bg-ms-bleu px-6 font-bold text-white hover:bg-ms-navy disabled:opacity-50">
                            {{ $payantes ? 'Payer '.$payantes.' licence'.($payantes > 1 ? 's' : '').' avec Wave' : 'Activer les licences' }}
                        </button>
                    </div>
                @endif
            @endif
        </section>
    @elseif (! auth()->user()?->estAdmin())
        <section class="mt-8 rounded-2xl bg-white p-6 ring-2 ring-ms-bleu" aria-labelledby="t-president">
            <h2 id="t-president" class="ms-titre text-2xl">Vous êtes président d’équipe ?</h2>
            <p class="mt-2 text-ms-navy/85">Retrouvez la liste de vos joueurs licenciés et réglez les licences manquantes, pour un joueur ou pour toute l’équipe.</p>
            @guest
                <a href="{{ route('login') }}" class="ms-focus mt-4 inline-flex min-h-11 items-center rounded-full bg-ms-bleu px-6 font-bold text-white hover:bg-ms-navy">Se connecter</a>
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
        <div class="mt-4 grid gap-4 md:grid-cols-2">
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
