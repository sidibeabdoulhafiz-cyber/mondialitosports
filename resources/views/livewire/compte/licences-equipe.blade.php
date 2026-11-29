@php
    $t = $tournoi;
    $prix = (int) $t->prix_licence;
    $prixTexte = number_format($prix, 0, ',', ' ').' F CFA';
@endphp
<div>
    <x-espace.equipe :equipe="$equipe" actif="licences" />

    {{-- Règle des licences, en une phrase --}}
    <p class="rounded-2xl bg-ms-ciel px-5 py-4 text-sm ring-1 ring-ms-bleu/15">
        Chaque équipe reçoit {{ $t->licences_gratuites === null ? 'ses licences' : $t->licences_gratuites.' licence'.($t->licences_gratuites > 1 ? 's' : '') }} offerte{{ $t->licences_gratuites === 1 ? '' : 's' }}, données en premier.
        @if ($prix > 0) Au-delà, chaque licence coûte <strong>{{ $prixTexte }}</strong>, payable avec Wave@if ($t->licences_supplementaires_max !== null), dans la limite de <strong>{{ $t->licences_supplementaires_max }}</strong> par équipe@endif.
        @else Les licences supplémentaires ne sont pas en vente pour ce tournoi. @endif
        Cochez les joueurs, puis validez.
    </p>

    @if (session('succes'))
        <p role="status" class="mt-5 rounded-2xl bg-green-50 px-5 py-4 text-sm font-semibold text-green-900 ring-1 ring-green-200">{{ session('succes') }}</p>
    @endif

        @php
            $nbLicencies = $joueurs->where('etat', 'licencie')->count();
            $nbAttente = $joueurs->where('etat', 'en_attente')->count();
            $sans = $joueurs->where('etat', 'aucune');
            $coches = count($choix);
            $offertes = $gratuites === null ? $coches : min($coches, $gratuites);
            $payantes = $coches - $offertes;
        @endphp
        <section class="mt-6 overflow-hidden rounded-3xl bg-white ring-1 ring-ms-ligne" aria-labelledby="t-equipe">
            <header class="flex flex-wrap items-center justify-between gap-3 bg-ms-navy px-5 py-4 text-white">
                <div>
                    <p class="text-sm text-white/70">Licences de l’équipe</p>
                    <h2 id="t-equipe" class="ms-titre text-2xl">Joueurs et licences</h2>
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
                <p class="px-5 py-6 text-ms-gris">Ajoutez d’abord vos joueurs dans l’onglet <a href="{{ route('compte.effectif', $equipe) }}" wire:navigate class="ms-lien">Joueurs</a>.</p>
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
                                    <a href="{{ route('licences.show', $j->licence->numero_licence) }}" target="_blank" rel="noopener" class="ms-lien shrink-0 text-sm">Carte</a>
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

    @if ($paiements->isNotEmpty())
        <section class="mt-8" aria-labelledby="t-paiements">
            <h2 id="t-paiements" class="ms-titre mb-3 text-xl">Paiements de licences</h2>
            <div class="space-y-3">
                @foreach ($paiements as $p)
                    <x-espace.paiement :p="$p" :masquable="false" wire:key="p-{{ $p->id }}" />
                @endforeach
            </div>
        </section>
    @endif
</div>
