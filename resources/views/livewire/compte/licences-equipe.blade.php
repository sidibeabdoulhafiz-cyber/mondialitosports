@php
    $t = $tournoi;
    $prix = (int) $t->prix_licence;
    $f = fn (int $v) => number_format($v, 0, ',', ' ').' F';
    $enVente = $prix > 0 && $payantes !== 0;
    $maxAchat = min(50, $payantes ?? 50);
    $nbLicencies = $joueurs->where('etat', 'licencie')->count();
    $nbAttente = $joueurs->where('etat', 'en_attente')->count();
    $sans = $joueurs->where('etat', 'aucune');
    $coches = count($choix);
    // Licences données tout de suite (offertes restantes + réserve déjà payée)
    $dispo = $gratuites === null ? PHP_INT_MAX : $gratuites + $reserve;
    $aPayer = max(0, $coches - $dispo);
    $approuvee = $equipe->statut?->value === 'approuve';
@endphp
<div x-data="{ achat: false, n: 1, max: {{ max(1, $maxAchat) }}, prix: {{ $prix }}, filtre: 'tous',
        total() { return (this.n * this.prix).toLocaleString('fr-FR').replace(/ | /g, ' ') + ' F' } }"
    x-on:keydown.escape.window="achat = false" class="pb-28">
    <x-espace.equipe :equipe="$equipe" actif="licences" />

    @if (session('succes'))
        <p role="status" class="mb-5 flex items-start gap-3 rounded-2xl bg-green-50 px-5 py-4 text-sm font-semibold text-green-900 ring-1 ring-green-200">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>{{ session('succes') }}
        </p>
    @endif

    @if (! $approuvee)
        <x-espace.vide titre="Licences bientôt disponibles">Elles s’ouvrent dès que l’inscription de votre équipe est validée. En attendant, ajoutez vos joueurs.</x-espace.vide>
    @elseif ($equipe->estVerrouillee() && ! auth()->user()?->estAdmin())
        {{-- Tournoi fermé : lecture seule --}}
        <ul class="divide-y divide-ms-ligne overflow-hidden rounded-3xl bg-white ring-1 ring-ms-ligne">
            @forelse ($joueurs as $j)
                <li class="flex items-center justify-between gap-3 px-4 py-3">
                    <span class="min-w-0 truncate font-semibold">{{ trim($j->prenom.' '.$j->nom) }}</span>
                    @if ($j->licence)
                        <span class="shrink-0 font-mono text-sm text-green-700">{{ $j->licence->numero_licence }}</span>
                    @else
                        <span class="shrink-0 text-sm text-ms-gris">Sans licence</span>
                    @endif
                </li>
            @empty
                <li class="px-4 py-6 text-center text-ms-gris">Aucun joueur.</li>
            @endforelse
        </ul>
    @else
        {{-- Les trois chiffres utiles --}}
        <dl class="grid grid-cols-3 gap-2 sm:gap-3">
            <div class="rounded-2xl bg-white p-3 ring-1 ring-ms-ligne sm:p-4">
                <dt class="text-xs font-semibold text-ms-gris">Offertes restantes</dt>
                <dd class="ms-score mt-1 text-2xl sm:text-3xl">{{ $gratuites ?? '∞' }}@if ($t->licences_gratuites !== null)<span class="text-sm text-ms-gris"> / {{ $t->licences_gratuites }}</span>@endif</dd>
            </div>
            <div @class(['rounded-2xl p-3 ring-1 sm:p-4', 'bg-ms-ciel ring-ms-bleu/30' => $reserve, 'bg-white ring-ms-ligne' => ! $reserve])>
                <dt class="text-xs font-semibold text-ms-gris">Achetées à attribuer</dt>
                <dd class="ms-score mt-1 text-2xl sm:text-3xl {{ $reserve ? 'text-ms-bleu' : '' }}">{{ $reserve }}</dd>
            </div>
            <div class="rounded-2xl bg-white p-3 ring-1 ring-ms-ligne sm:p-4">
                <dt class="text-xs font-semibold text-ms-gris">Prix d’une licence</dt>
                <dd class="ms-score mt-1 text-2xl sm:text-3xl">{{ $prix > 0 ? $f($prix) : '—' }}</dd>
            </div>
        </dl>

        @if ($reserve)
            <p class="mt-4 rounded-2xl bg-ms-bleu px-5 py-4 text-sm font-semibold text-white">
                {{ $reserve }} licence{{ $reserve > 1 ? 's achetées attendent' : ' achetée attend' }} un joueur : touchez <span class="rounded-full bg-white px-2 py-0.5 text-ms-bleu">Attribuer</span> à côté de son nom.
            </p>
        @endif

        @if ($joueurs->isEmpty())
            <div class="mt-6"><x-espace.vide titre="Aucun joueur pour l’instant">Ajoutez d’abord vos joueurs dans l’onglet <a href="{{ route('compte.effectif', $equipe) }}" wire:navigate class="ms-lien">Joueurs</a>.</x-espace.vide></div>
        @else
            {{-- Joueurs --}}
            <section class="mt-6 overflow-hidden rounded-3xl bg-white ring-1 ring-ms-ligne" aria-labelledby="t-joueurs">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-ms-ligne px-4 py-3 sm:px-5">
                    <h2 id="t-joueurs" class="ms-titre text-xl">Joueurs <span class="text-ms-gris">· {{ $nbLicencies }}/{{ $joueurs->count() }} licenciés</span></h2>
                    <div class="flex gap-1 rounded-full bg-ms-fond p-1 text-xs font-bold" role="tablist" aria-label="Filtrer">
                        @foreach (['tous' => 'Tous', 'aucune' => 'Sans licence ('.$sans->count().')', 'licencie' => 'Licenciés'] as $cle => $libelle)
                            <button type="button" role="tab" x-on:click="filtre = '{{ $cle }}'" :aria-selected="filtre === '{{ $cle }}'"
                                :class="filtre === '{{ $cle }}' ? 'bg-ms-navy text-white' : 'text-ms-gris hover:text-ms-navy'" class="ms-focus min-h-8 rounded-full px-3 transition">{{ $libelle }}</button>
                        @endforeach
                    </div>
                </header>
                <ul class="divide-y divide-ms-ligne">
                    @foreach ($joueurs as $j)
                        <li wire:key="j-{{ $j->id }}" x-show="filtre === 'tous' || filtre === '{{ $j->etat === 'en_attente' ? 'aucune' : $j->etat }}'"
                            class="flex min-h-16 items-center gap-3 px-4 py-2.5 transition hover:bg-ms-fond/60 sm:px-5">
                            @if ($j->etat === 'aucune')
                                <input type="checkbox" value="{{ $j->id }}" wire:model.live="choix" id="j{{ $j->id }}" class="size-5 shrink-0 cursor-pointer rounded accent-[#0C00FF]" aria-label="Choisir {{ $j->prenom }} {{ $j->nom }}">
                            @else
                                <span class="size-5 shrink-0" aria-hidden="true"></span>
                            @endif
                            <x-espace.joueur-avatar :joueur="$j" taille="sm" />
                            <label for="j{{ $j->id }}" class="min-w-0 flex-1 cursor-pointer">
                                <span class="block truncate font-bold">{{ $j->prenom }} {{ $j->nom }}</span>
                                <span class="block truncate text-xs text-ms-gris">
                                    @if ($j->licence)<span class="font-mono">{{ $j->licence->numero_licence }}</span>@else{{ $j->poste?->nom ?? 'Sans licence' }}@endif
                                </span>
                            </label>
                            @switch($j->etat)
                                @case('licencie')
                                    @php $valide = $j->licence->statut->value === 'active' && (! $j->licence->expire_at || $j->licence->expire_at->isFuture()); @endphp
                                    <span class="hidden shrink-0 rounded-full px-2.5 py-1 text-xs font-bold sm:inline {{ $valide ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800' }}">
                                        {{ $valide ? ($j->licence->est_gratuit ? 'Offerte' : 'Payée') : 'Non valide' }}
                                    </span>
                                    <a href="{{ route('licences.show', $j->licence->numero_licence) }}" target="_blank" rel="noopener"
                                        class="ms-focus inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-full px-3 text-sm font-bold text-green-800 ring-1 ring-green-200 hover:bg-green-50">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg> Carte
                                    </a>
                                    @break
                                @case('en_attente')
                                    <span class="shrink-0 rounded-full bg-ms-jaune px-3 py-1.5 text-xs font-bold text-ms-navy">Paiement en cours</span>
                                    @break
                                @default
                                    @if ($dispo > 0)
                                        <button type="button" wire:click="attribuer({{ $j->id }})" wire:loading.attr="disabled" wire:target="attribuer({{ $j->id }})"
                                            class="ms-focus inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-full bg-ms-bleu px-4 text-sm font-bold text-white shadow-sm transition hover:bg-ms-navy active:scale-95 disabled:opacity-60">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Attribuer
                                        </button>
                                    @elseif ($enVente)
                                        <button type="button" wire:click="acheterPour({{ $j->id }})" wire:loading.attr="disabled"
                                            class="ms-focus inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-full bg-ms-jaune px-4 text-sm font-bold text-ms-navy shadow-sm transition hover:brightness-95 active:scale-95 disabled:opacity-60">
                                            Acheter · {{ $f($prix) }}
                                        </button>
                                    @else
                                        <span class="shrink-0 text-xs font-semibold text-ms-gris">Sans licence</span>
                                    @endif
                            @endswitch
                        </li>
                    @endforeach
                </ul>
                @if ($sans->count() > 1)
                    <p class="border-t border-ms-ligne bg-ms-fond px-5 py-3 text-sm"><button type="button" wire:click="toutCocher" class="ms-lien">Choisir tous les joueurs sans licence ({{ $sans->count() }})</button></p>
                @endif
            </section>
            @error('choix')<p role="alert" class="mt-3 rounded-2xl bg-red-50 px-5 py-3 text-sm font-semibold text-red-800 ring-1 ring-red-200">{{ $message }}</p>@enderror
        @endif

        {{-- Achat de licences : toujours proposé (même avant la fin des offertes), mis en avant quand le quota est atteint --}}
        @if ($enVente)
            @php $quota = $gratuites === 0 && $reserve === 0; @endphp
            <section @class(['mt-6 flex flex-col gap-4 rounded-3xl p-5 sm:flex-row sm:items-center', 'bg-ms-navy text-white' => $quota, 'bg-white ring-1 ring-ms-ligne' => ! $quota]) aria-labelledby="t-achat">
                <span @class(['grid size-12 shrink-0 place-items-center rounded-2xl', 'bg-ms-jaune text-ms-navy' => $quota, 'bg-ms-ciel text-ms-bleu' => ! $quota])>
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18v12H3zM7 10h4M7 14h6M15 10h2"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 id="t-achat" class="text-lg font-bold">{{ $quota ? 'Vos licences offertes sont toutes utilisées' : 'Besoin de licences en plus ?' }}</h2>
                    <p @class(['text-sm', 'text-white/80' => $quota, 'text-ms-gris' => ! $quota])>
                        {{ $f($prix) }} la licence. Achetez-les maintenant, même s’il vous reste des offertes : elles vous attendent ici, prêtes à attribuer à vos joueurs.
                        @if ($payantes !== null) Encore {{ $payantes }} possible{{ $payantes > 1 ? 's' : '' }} pour votre équipe.@endif
                    </p>
                </div>
                <button type="button" x-on:click="achat = true; n = 1"
                    @class(['ms-focus inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-full px-6 font-bold transition active:scale-95',
                        'bg-ms-jaune text-ms-navy hover:brightness-95' => $quota, 'bg-ms-navy text-white hover:bg-ms-bleu' => ! $quota])>
                    Acheter des licences
                </button>
            </section>
        @endif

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

        {{-- Barre d'action flottante : la sélection, sinon l'achat --}}
        <div class="pointer-events-none fixed inset-x-0 bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-40 flex justify-center px-4 lg:bottom-6 lg:pl-72">
            @if ($coches)
                <div class="pointer-events-auto flex w-full max-w-xl items-center gap-3 rounded-2xl bg-ms-navy p-2 pl-4 text-white shadow-2xl shadow-ms-navy/30 ring-1 ring-white/10" role="region" aria-label="Joueurs choisis">
                    <div class="min-w-0 flex-1 text-sm">
                        <p class="font-bold">{{ $coches }} joueur{{ $coches > 1 ? 's' : '' }} choisi{{ $coches > 1 ? 's' : '' }}</p>
                        <p class="truncate text-xs text-white/70">
                            @if ($aPayer && $prix > 0){{ min($coches, $dispo) ? min($coches, $dispo).' attribuée(s) + ' : '' }}{{ $aPayer }} × {{ $f($prix) }} = {{ $f($aPayer * $prix) }}
                            @else Licences prêtes à attribuer @endif
                        </p>
                    </div>
                    <button type="button" wire:click="$set('choix', [])" class="ms-focus grid size-10 shrink-0 place-items-center rounded-full text-white/70 hover:bg-white/10 hover:text-white" aria-label="Annuler la sélection">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                    <button type="button" wire:click="obtenir" wire:loading.attr="disabled" wire:target="obtenir"
                        class="ms-focus inline-flex min-h-11 shrink-0 items-center rounded-xl bg-ms-jaune px-4 text-sm font-bold text-ms-navy transition hover:brightness-95 active:scale-95 disabled:opacity-60">
                        {{ $aPayer && $prix > 0 ? 'Payer '.$f($aPayer * $prix) : 'Attribuer '.$coches }}
                    </button>
                </div>
            @elseif ($enVente)
                <button type="button" x-on:click="achat = true; n = 1"
                    class="ms-focus pointer-events-auto ml-auto inline-flex min-h-14 items-center gap-2 rounded-full bg-ms-jaune px-5 font-bold text-ms-navy shadow-xl shadow-ms-navy/25 ring-1 ring-ms-navy/10 transition hover:-translate-y-0.5 active:scale-95">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Acheter des licences
                </button>
            @endif
        </div>

        {{-- Feuille d'achat --}}
        @if ($enVente)
            <div x-show="achat" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-labelledby="t-feuille">
                <div x-show="achat" x-transition.opacity class="absolute inset-0 bg-ms-navy/50 backdrop-blur-sm" x-on:click="achat = false"></div>
                <div x-show="achat" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-full sm:translate-y-4 sm:opacity-0" x-transition:enter-end="translate-y-0 sm:opacity-100"
                    x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="translate-y-full sm:opacity-0" x-trap.noscroll="achat"
                    class="relative w-full max-w-md rounded-t-3xl bg-white p-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-2xl sm:rounded-3xl">
                    <span class="mx-auto mb-4 block h-1.5 w-12 rounded-full bg-ms-ligne sm:hidden" aria-hidden="true"></span>
                    <h2 id="t-feuille" class="ms-titre text-2xl">Acheter des licences</h2>
                    <p class="mt-1 text-sm text-ms-gris">Elles s’ajoutent à vos « achetées à attribuer » dès le paiement validé.</p>
                    <div class="mt-6 flex items-center justify-between gap-4">
                        <button type="button" x-on:click="n = Math.max(1, n - 1)" :disabled="n <= 1" class="ms-focus grid size-14 place-items-center rounded-2xl bg-ms-fond text-2xl font-bold transition active:scale-90 disabled:opacity-40" aria-label="Une licence de moins">−</button>
                        <div class="text-center">
                            <p class="ms-score text-6xl leading-none" x-text="n" aria-live="polite"></p>
                            <p class="text-xs font-semibold text-ms-gris" x-text="n > 1 ? 'licences' : 'licence'"></p>
                        </div>
                        <button type="button" x-on:click="n = Math.min(max, n + 1)" :disabled="n >= max" class="ms-focus grid size-14 place-items-center rounded-2xl bg-ms-fond text-2xl font-bold transition active:scale-90 disabled:opacity-40" aria-label="Une licence de plus">+</button>
                    </div>
                    <div class="mt-6 flex items-center justify-between rounded-2xl bg-ms-fond px-4 py-3 text-sm">
                        <span><span x-text="n"></span> × {{ $f($prix) }}</span>
                        <strong class="ms-score text-xl" x-text="total()"></strong>
                    </div>
                    @error('achat')<p role="alert" class="mt-3 text-sm font-semibold text-ms-direct">{{ $message }}</p>@enderror
                    <button type="button" x-on:click="$wire.acheter(n)" wire:loading.attr="disabled" wire:target="acheter"
                        class="ms-focus mt-5 inline-flex min-h-14 w-full items-center justify-center gap-2 rounded-full bg-ms-bleu text-base font-bold text-white transition hover:bg-ms-navy active:scale-[.98] disabled:opacity-60">
                        <span wire:loading.remove wire:target="acheter">Payer <span x-text="total()"></span></span>
                        <span wire:loading wire:target="acheter">Préparation du paiement…</span>
                    </button>
                    <button type="button" x-on:click="achat = false" class="ms-focus mt-2 min-h-11 w-full rounded-full text-sm font-semibold text-ms-gris hover:text-ms-navy">Plus tard</button>
                </div>
            </div>
        @endif
    @endif
</div>
