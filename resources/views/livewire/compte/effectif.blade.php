<div>
    <x-espace.equipe :equipe="$equipe" actif="joueurs" />

    @if (session('succes'))
        <p role="status" class="mb-5 rounded-2xl bg-green-50 px-5 py-4 text-sm font-semibold text-green-900 ring-1 ring-green-200">{{ session('succes') }}</p>
    @endif
    @if (session('erreur'))
        <p role="alert" class="mb-5 rounded-2xl bg-red-50 px-5 py-4 text-sm font-semibold text-red-900 ring-1 ring-red-200">{{ session('erreur') }}</p>
    @endif

    {{-- Chiffres clés --}}
    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-2xl bg-white p-4 ring-1 ring-ms-ligne">
            <dt class="text-xs text-ms-gris">Joueurs actifs</dt>
            <dd class="ms-score text-2xl">{{ $actifs }}@if ($plafond)<span class="text-base text-ms-gris"> / {{ $plafond }}</span>@endif</dd>
        </div>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-ms-ligne">
            <dt class="text-xs text-ms-gris">Places restantes</dt>
            <dd class="ms-score text-2xl">{{ $restantes ?? 'Libre' }}</dd>
        </div>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-ms-ligne">
            <dt class="text-xs text-ms-gris">Licences offertes restantes</dt>
            <dd class="ms-score text-2xl">{{ $gratuites ?? 'Toutes' }}</dd>
        </div>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-ms-ligne">
            <dt class="text-xs text-ms-gris">Licences payantes restantes</dt>
            <dd class="ms-score text-2xl">{{ (int) $tournoi?->prix_licence > 0 ? ($payantes ?? 'Libre') : 'Pas de vente' }}</dd>
        </div>
    </dl>

    {{-- Règles en clair --}}
    <details class="mt-5 rounded-3xl bg-ms-ciel p-5 ring-1 ring-ms-bleu/15" open>
        <summary class="cursor-pointer font-bold">Les règles de l’effectif</summary>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach ($regles as $r)
                <li class="flex gap-2"><span aria-hidden="true" class="mt-1.5 size-1.5 shrink-0 rounded-full bg-ms-bleu"></span><span>{{ $r }}</span></li>
            @endforeach
        </ul>
    </details>

    {{-- Actions --}}
    <div class="mt-6 flex flex-wrap items-center gap-2">
        @if ($modifiable && ($restantes === null || $restantes > 0))
            <button type="button" wire:click="nouveau" class="ms-focus inline-flex min-h-11 items-center gap-2 rounded-full bg-ms-navy px-5 text-sm font-bold text-white hover:bg-ms-bleu">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Ajouter un joueur
            </button>
        @elseif ($modifiable)
            <p class="text-sm font-semibold text-ms-gris">Le maximum de {{ $plafond }} joueurs est atteint.</p>
        @else
            <p class="text-sm font-semibold text-ms-gris">L’effectif ne peut plus être modifié.</p>
        @endif
        @if ($tournoi && $equipe->statut?->value === 'approuve')
            <a href="{{ route('compte.licences', $equipe) }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center rounded-full px-5 text-sm font-bold ring-1 ring-ms-ligne hover:bg-white">Obtenir des licences</a>
        @endif
    </div>

    {{-- Formulaire d'ajout ou de correction --}}
    @if ($formulaire)
        <form wire:submit="enregistrer" class="mt-5 space-y-4 rounded-3xl bg-white p-5 ring-1 ring-ms-ligne">
            <p class="font-bold">{{ $edition ? 'Corriger le joueur' : 'Nouveau joueur' }}</p>
            @error('nom')<p role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ $message }}</p>@enderror
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-semibold">Prénom</span>
                    <input type="text" wire:model="prenom" maxlength="80" required autocomplete="off" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne px-4 py-3">
                    @error('prenom')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Nom</span>
                    <input type="text" wire:model="nom" maxlength="80" required autocomplete="off" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne px-4 py-3">
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Poste (facultatif)</span>
                    <select wire:model="poste_id" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne bg-white px-4 py-3">
                        <option value="">Non précisé</option>
                        @foreach ($postes as $id => $libelle)<option value="{{ $id }}">{{ $libelle }}</option>@endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Numéro de maillot (facultatif)</span>
                    <input type="number" wire:model="dorsard" min="0" max="99" inputmode="numeric" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne px-4 py-3">
                    @error('dorsard')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block sm:col-span-2">
                    <span class="text-sm font-semibold">Date de naissance (conseillée)</span>
                    <input type="date" wire:model="date_naissance" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne px-4 py-3">
                    <span class="mt-1 block text-xs text-ms-gris">Elle évite de confondre deux joueurs qui portent le même nom.</span>
                    @error('date_naissance')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                </label>
                <div class="sm:col-span-2">
                    <span class="text-sm font-semibold">Photo (facultative)</span>
                    <div class="mt-1 flex items-center gap-4">
                        @if ($photo && method_exists($photo, 'isPreviewable') && $photo->isPreviewable())
                            <img src="{{ $photo->temporaryUrl() }}" alt="Aperçu de la photo" class="size-16 shrink-0 rounded-full object-cover ring-1 ring-ms-ligne">
                        @elseif ($photoActuelle && ! $sansPhoto)
                            <img src="{{ asset('storage/'.$photoActuelle) }}" alt="Photo actuelle" class="size-16 shrink-0 rounded-full object-cover ring-1 ring-ms-ligne">
                        @else
                            <span class="grid size-16 shrink-0 place-items-center rounded-full bg-[#F3F5FC] text-ms-gris" aria-hidden="true">
                                <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                            </span>
                        @endif
                        <div class="min-w-0 flex-1 space-y-1">
                            <label class="ms-focus inline-flex min-h-11 cursor-pointer items-center rounded-full px-4 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-[#F3F5FC]">
                                <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="sr-only">
                                {{ $photoActuelle || $photo ? 'Changer la photo' : 'Ajouter une photo' }}
                            </label>
                            <span wire:loading wire:target="photo" class="block text-xs text-ms-gris">Envoi de la photo…</span>
                            @if ($photoActuelle && ! $photo)
                                <label class="flex items-center gap-2 text-xs text-ms-gris"><input type="checkbox" wire:model.live="sansPhoto" class="rounded"> Retirer la photo actuelle</label>
                            @endif
                            <span class="block text-xs text-ms-gris">JPG, PNG ou WebP, 5 Mo au plus. Recadrée en carré ; elle apparaît sur la licence et la feuille de match.</span>
                        </div>
                    </div>
                    @error('photo')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" wire:loading.attr="disabled" class="ms-focus min-h-11 rounded-full bg-ms-bleu px-5 text-sm font-bold text-white hover:bg-ms-navy disabled:opacity-60">{{ $edition ? 'Enregistrer' : 'Ajouter' }}</button>
                <button type="button" wire:click="fermer" class="ms-focus min-h-11 rounded-full px-5 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-[#F3F5FC]">Annuler</button>
            </div>
        </form>
    @endif

    {{-- Demande de retrait --}}
    @if ($retrait)
        @php $vise = $joueurs->firstWhere('id', $retrait); @endphp
        <form wire:submit="envoyerRetrait" class="mt-5 space-y-3 rounded-3xl bg-white p-5 ring-1 ring-red-200">
            <p class="font-bold">Demander le retrait de {{ trim($vise?->prenom.' '.$vise?->nom) }}</p>
            <p class="text-sm text-ms-gris">Vous ne pouvez pas supprimer un joueur vous-même. Expliquez pourquoi il doit quitter l’effectif : Mondialito Sports accepte ou refuse la demande.</p>
            <textarea wire:model="motif" rows="3" maxlength="500" required class="ms-focus w-full rounded-xl border border-ms-ligne px-4 py-3" placeholder="Ex. : blessé pour toute la saison, a quitté l’équipe…"></textarea>
            @error('motif')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="ms-focus min-h-11 rounded-full bg-ms-direct px-5 text-sm font-bold text-white hover:brightness-95">Envoyer la demande</button>
                <button type="button" wire:click="fermer" class="ms-focus min-h-11 rounded-full px-5 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-[#F3F5FC]">Annuler</button>
            </div>
        </form>
    @endif

    {{-- Liste des joueurs et de leurs licences --}}
    <section aria-labelledby="t-joueurs" class="mt-8">
        <h2 id="t-joueurs" class="ms-titre mb-3 text-2xl">Joueurs et licences</h2>
        <div class="space-y-2">
            @forelse ($joueurs as $j)
                @php
                    $l = $j->licence;
                    $actif = $j->est_actif === null || $j->est_actif;
                    [$etat, $classe] = match (true) {
                        ! $actif => ['Désactivé', 'bg-gray-100 text-gray-700'],
                        $l && $l->statut->value === 'active' => ['Licence '.($l->est_gratuit ? 'offerte' : 'payée'), 'bg-green-100 text-green-800'],
                        $l !== null => ['Licence '.mb_strtolower($l->statut->label()), 'bg-gray-100 text-gray-700'],
                        default => ['Sans licence', 'bg-ms-jaune/60 text-ms-navy'],
                    };
                @endphp
                <article wire:key="j-{{ $j->id }}" class="rounded-2xl bg-white p-3 ring-1 ring-ms-ligne sm:p-4 {{ $actif ? '' : 'opacity-60' }}">
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($j->photo)
                            <span class="relative shrink-0">
                                <img src="{{ asset('storage/'.$j->photo) }}" alt="" class="size-10 rounded-full object-cover" loading="lazy">
                                <span class="absolute -bottom-1 -right-1 grid size-5 place-items-center rounded-full bg-ms-navy text-[10px] font-bold text-white">{{ $j->dorsard ?? '-' }}</span>
                            </span>
                        @else
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-ms-navy text-sm font-bold text-white">{{ $j->dorsard ?? '-' }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold">{{ trim($j->prenom.' '.$j->nom) }}</p>
                            <p class="truncate text-xs text-ms-gris">
                                {{ $j->poste?->nom ?? 'Poste non précisé' }}
                                @if ($l) · <a href="{{ route('licences.show', $l->numero_licence) }}" class="ms-lien" target="_blank" rel="noopener">{{ $l->numero_licence }}</a>@endif
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold {{ $classe }}">{{ $etat }}</span>
                    </div>
                    @if ($j->retrait_demande_at)
                        <p class="mt-2 rounded-xl bg-ms-jaune/40 px-3 py-2 text-xs">
                            <strong>Retrait demandé le {{ $j->retrait_demande_at->format('d/m/Y') }}</strong>, en attente de Mondialito Sports. Motif : {{ $j->retrait_motif }}
                            <button type="button" wire:click="annulerRetrait({{ $j->id }})" class="ms-lien ml-1">Annuler la demande</button>
                        </p>
                    @elseif ($j->retrait_reponse && $actif)
                        <p class="mt-2 rounded-xl bg-[#F3F5FC] px-3 py-2 text-xs">Réponse à votre demande de retrait : {{ $j->retrait_reponse }}</p>
                    @endif
                    @if ($modifiable && $actif)
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button type="button" wire:click="modifier({{ $j->id }})" class="ms-focus min-h-9 rounded-full px-4 text-xs font-bold ring-1 ring-ms-ligne hover:bg-[#F3F5FC]">Corriger</button>
                            @unless ($j->retrait_demande_at)
                                <button type="button" wire:click="demanderRetrait({{ $j->id }})" class="ms-focus min-h-9 rounded-full px-4 text-xs font-bold text-ms-direct ring-1 ring-red-200 hover:bg-red-50">Demander le retrait</button>
                            @endunless
                        </div>
                    @endif
                </article>
            @empty
                <x-espace.vide titre="Aucun joueur pour l’instant">Ajoutez vos joueurs : ils recevront ensuite leurs licences.</x-espace.vide>
            @endforelse
        </div>
    </section>

    {{-- Joueurs des saisons précédentes : les reprendre garde leur carrière (buts, cartons, tournois) --}}
    @if ($modifiable && $anciens->isNotEmpty())
        <section aria-labelledby="t-anciens" class="mt-8">
            <h2 id="t-anciens" class="ms-titre text-2xl">Reprendre un joueur de vos équipes précédentes</h2>
            <p class="mt-1 text-sm text-ms-gris">Ses statistiques des tournois passés restent attachées à son nom.</p>
            <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                @foreach ($anciens as $a)
                    <li wire:key="anc-{{ $a->id }}" class="flex items-center justify-between gap-3 rounded-2xl bg-white p-3 ring-1 ring-ms-ligne">
                        <span class="min-w-0"><span class="block truncate font-semibold">{{ $a->prenom }} {{ $a->nom }}</span>
                            <span class="text-xs text-ms-gris">{{ $a->equipe?->nom }} · {{ $a->equipe?->tournoi?->nom }}</span></span>
                        <button type="button" wire:click="reprendre({{ $a->id }})" wire:loading.attr="disabled" class="ms-focus min-h-11 shrink-0 rounded-full bg-ms-navy px-4 text-sm font-bold text-white hover:bg-ms-bleu disabled:opacity-50">Reprendre</button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Entraîneur --}}
    <section aria-labelledby="t-coach" class="mt-8">
        <h2 id="t-coach" class="ms-titre text-2xl">Entraîneur de l’équipe</h2>
        <form wire:submit="enregistrerEntraineur" class="mt-3 flex flex-wrap items-end gap-3 rounded-2xl bg-white p-4 ring-1 ring-ms-ligne">
            <label class="min-w-40 flex-1"><span class="text-sm font-semibold">Prénom</span>
                <input type="text" wire:model="coachPrenom" maxlength="60" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne px-4 py-2.5"></label>
            <label class="min-w-40 flex-1"><span class="text-sm font-semibold">Nom</span>
                <input type="text" wire:model="coachNom" maxlength="60" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne px-4 py-2.5"></label>
            <button type="submit" class="ms-focus min-h-11 rounded-full bg-ms-navy px-5 text-sm font-bold text-white hover:bg-ms-bleu">Enregistrer</button>
            <p class="w-full text-xs text-ms-gris">Seul son nom est publié, avec le bilan des équipes qu’il a entraînées. Laissez le nom vide pour le retirer.</p>
        </form>
    </section>
</div>
