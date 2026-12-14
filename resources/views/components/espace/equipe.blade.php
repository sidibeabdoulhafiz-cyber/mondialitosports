{{--
    En-tête du back-office d'une équipe (espace président) : retour à « Mes équipes », carte de l'équipe,
    et onglets Joueurs / Licences / Règles. Toujours le même, en haut de chaque page de l'équipe :
    le président sait où il est et comment revenir.
--}}
@props(['equipe', 'actif' => 'joueurs'])
@php
    $t = $equipe->tournoi;
    $statut = $equipe->statut?->value;
    $badges = ['approuve' => 'bg-green-100 text-green-800', 'en_attente' => 'bg-ms-jaune/60 text-ms-navy', 'rejete' => 'bg-red-100 text-red-800', 'disqualifiee' => 'bg-gray-200 text-gray-700'];
    $onglets = [
        'joueurs' => ['Joueurs', route('compte.effectif', $equipe), 'M16 11a4 4 0 1 0-8 0 4 4 0 0 0 8 0zM4 21a8 8 0 0 1 16 0'],
        'licences' => ['Licences', route('compte.licences', $equipe), 'M3 6h18v12H3zM7 10h4M7 14h6M15 10h2'],
        'regles' => ['Règles', route('compte.regles', $equipe), 'M6 4h9l3 3v13H6zM9 10h6M9 14h6'],
    ];
@endphp
<div class="mb-6">
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('compte.equipes') }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center gap-1.5 rounded-full bg-white px-4 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-ms-fond">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
            Mes équipes
        </a>
        @if ($t)
            <a href="{{ route('tournois.show', $t) }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center gap-1.5 rounded-full px-3 text-sm font-semibold text-ms-bleu hover:bg-white">
                Page du tournoi
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
            </a>
        @endif
    </div>

    <div class="flex items-center gap-4 rounded-3xl bg-ms-navy p-4 text-white sm:p-5">
        <x-ms.equipe-logo :equipe="$equipe" taille="lg" />
        <div class="min-w-0 flex-1">
            <h1 class="ms-titre truncate text-2xl sm:text-3xl">{{ $equipe->nom }}</h1>
            <p class="truncate text-sm text-white/75">{{ $t?->nom }}@if ($t?->date_debut) · {{ $t->date_debut->translatedFormat('j M') }} – {{ $t->date_fin?->translatedFormat('j M Y') }}@endif</p>
        </div>
        <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold {{ $badges[$statut] ?? 'bg-white/15' }}">{{ $equipe->statut?->label() }}</span>
    </div>

    <nav class="mt-4 grid grid-cols-3 gap-1 rounded-full bg-white p-1 ring-1 ring-ms-ligne sm:inline-grid sm:w-[28rem]" aria-label="Gestion de l’équipe">
        @foreach ($onglets as $cle => [$libelle, $url, $icone])
            <a href="{{ $url }}" wire:navigate @if ($actif === $cle) aria-current="page" @endif
                class="ms-focus flex min-h-11 items-center justify-center gap-1.5 rounded-full px-2 text-sm font-bold transition {{ $actif === $cle ? 'bg-ms-navy text-white' : 'text-ms-gris hover:text-ms-navy' }}">
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icone }}"/></svg>
                {{ $libelle }}
            </a>
        @endforeach
    </nav>

    @if ($equipe->estVerrouillee() && ! auth()->user()?->estAdmin())
        {{-- Tournoi fermé : lecture seule, avec la demande de modification exceptionnelle --}}
        <section class="mt-4 rounded-3xl bg-white p-5 ring-1 ring-ms-direct/30 sm:p-6" aria-labelledby="t-verrou">
            <div class="flex items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-red-50 text-ms-direct" aria-hidden="true">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 id="t-verrou" class="text-lg font-bold">Tournoi fermé : modifications impossibles</h2>
                    <p class="mt-1 text-sm leading-relaxed text-ms-gris">« {{ $t?->nom }} » n’est plus actif. Vous pouvez consulter vos joueurs et vos licences, mais plus rien ajouter, corriger ou acheter.</p>
                </div>
            </div>
            @if ($equipe->deverrouillage_demande_at)
                <p class="mt-4 rounded-2xl bg-ms-fond px-4 py-3 text-sm"><span class="font-bold">Demande envoyée le {{ $equipe->deverrouillage_demande_at->translatedFormat('j F à H\hi') }}.</span> L’équipe de modération l’étudie.</p>
            @else
                @if ($equipe->deverrouillage_reponse && $equipe->deverrouillage_reponse !== 'Accordée')
                    <p class="mt-4 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-900">Dernière demande refusée : {{ $equipe->deverrouillage_reponse }}</p>
                @endif
                <form wire:submit="demanderDeverrouillage" x-data="{ ouvert: false, n: 0 }" class="mt-4">
                    <button type="button" x-show="! ouvert" x-on:click="ouvert = true; $nextTick(() => $refs.motif.focus())"
                        class="ms-focus inline-flex min-h-11 items-center rounded-full bg-ms-navy px-5 text-sm font-bold text-white hover:bg-ms-bleu">Faire une demande exceptionnelle</button>
                    <div x-show="ouvert" x-cloak>
                        <label for="motif-verrou" class="text-sm font-bold">Que devez-vous modifier, et pourquoi ?</label>
                        <textarea id="motif-verrou" x-ref="motif" wire:model="motifDeverrouillage" x-on:input="n = $event.target.value.trim().length" rows="3" maxlength="1000"
                            placeholder="Ex. : corriger la date de naissance de Koffi Yao, mal saisie."
                            class="mt-2 block w-full rounded-2xl border-0 bg-ms-fond px-4 py-3 text-sm ring-1 ring-ms-ligne focus:ring-2 focus:ring-ms-bleu"></textarea>
                        @error('motifDeverrouillage')<p class="mt-1 text-sm font-semibold text-ms-direct">{{ $message }}</p>@enderror
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <button type="submit" x-bind:disabled="n < 10" class="ms-focus inline-flex min-h-11 items-center rounded-full bg-ms-bleu px-5 text-sm font-bold text-white transition hover:bg-ms-navy disabled:cursor-not-allowed disabled:opacity-40">Envoyer la demande</button>
                            <button type="button" x-on:click="ouvert = false" class="ms-focus min-h-11 rounded-full px-4 text-sm font-semibold text-ms-gris hover:bg-ms-fond">Annuler</button>
                            <span class="text-xs text-ms-gris" x-text="n < 10 ? 'Encore ' + (10 - n) + ' caractère' + (10 - n > 1 ? 's' : '') + ' au moins' : 'Prête à être envoyée'"></span>
                        </div>
                    </div>
                </form>
            @endif
        </section>
    @elseif ($equipe->tournoiFerme() && $equipe->estDeverrouillee())
        <p class="mt-4 rounded-2xl bg-green-50 px-4 py-3 text-sm text-green-900 ring-1 ring-green-200"><span class="font-bold">Modification exceptionnelle accordée</span> jusqu’au {{ $equipe->deverrouille_jusqu_au->translatedFormat('j F à H\hi') }}.</p>
    @endif

    @if ($statut === 'en_attente')
        <p class="mt-4 rounded-2xl bg-ms-jaune/40 px-4 py-3 text-sm">Inscription en attente de validation : vous pouvez déjà ajouter vos joueurs. Les licences s’activent une fois l’équipe inscrite.</p>
    @endif
</div>
