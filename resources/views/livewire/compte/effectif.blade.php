<div class="pb-6">
    <x-espace.equipe :equipe="$equipe" actif="joueurs" />

    @if (session('succes'))
        <p role="status" class="mb-5 rounded-2xl bg-green-50 px-5 py-4 text-sm font-semibold text-green-900 ring-1 ring-green-200">{{ session('succes') }}</p>
    @endif
    @if (session('erreur'))
        <p role="alert" class="mb-5 rounded-2xl bg-red-50 px-5 py-4 text-sm font-semibold text-red-900 ring-1 ring-red-200">{{ session('erreur') }}</p>
    @endif

    @php
        $approuvee = $equipe->statut?->value === 'approuve' && $tournoi;
        $dispoLicences = $gratuites === null ? PHP_INT_MAX : $gratuites + $reserve;
        $peutAjouter = $modifiable && ($restantes === null || $restantes > 0);
        $actifsListe = $joueurs->filter(fn ($j) => $j->est_actif === null || $j->est_actif);
        $sansLicence = $actifsListe->whereNull('licence')->count();
    @endphp

    {{-- Chiffres clés --}}
    <dl class="grid grid-cols-3 gap-2 sm:gap-3">
        <div class="rounded-2xl bg-white p-3 ring-1 ring-ms-ligne sm:p-4">
            <dt class="text-xs font-semibold text-ms-gris">Joueurs</dt>
            <dd class="ms-score mt-1 text-2xl sm:text-3xl">{{ $actifs }}@if ($plafond)<span class="text-sm text-ms-gris"> / {{ $plafond }}</span>@endif</dd>
        </div>
        <a href="{{ route('compte.licences', $equipe) }}" wire:navigate class="ms-focus rounded-2xl bg-white p-3 ring-1 ring-ms-ligne transition hover:ring-ms-bleu sm:p-4">
            <dt class="text-xs font-semibold text-ms-gris">Sans licence</dt>
            <dd class="ms-score mt-1 text-2xl sm:text-3xl {{ $sansLicence ? 'text-ms-direct' : 'text-green-700' }}">{{ $sansLicence }}</dd>
        </a>
        <a href="{{ route('compte.licences', $equipe) }}" wire:navigate class="ms-focus rounded-2xl bg-white p-3 ring-1 ring-ms-ligne transition hover:ring-ms-bleu sm:p-4">
            <dt class="text-xs font-semibold text-ms-gris">Licences dispo.</dt>
            <dd class="ms-score mt-1 text-2xl sm:text-3xl">{{ $gratuites === null ? '∞' : $gratuites + $reserve }}</dd>
        </a>
    </dl>

    {{-- Règles en clair (repliées : elles restent à un clic) --}}
    <details class="group mt-4 rounded-2xl bg-ms-ciel px-5 py-3 ring-1 ring-ms-bleu/15">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-bold">
            Les règles de l’effectif
            <svg class="size-5 shrink-0 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <ul class="mt-3 space-y-2 pb-2 text-sm">
            @foreach ($regles as $r)
                <li class="flex gap-2"><span aria-hidden="true" class="mt-1.5 size-1.5 shrink-0 rounded-full bg-ms-bleu"></span><span>{{ $r }}</span></li>
            @endforeach
        </ul>
    </details>

    @if (! $modifiable)
        <p class="mt-4 rounded-2xl bg-white px-5 py-3 text-sm font-semibold text-ms-gris ring-1 ring-ms-ligne">L’effectif ne peut plus être modifié.</p>
    @elseif (! $peutAjouter)
        <p class="mt-4 rounded-2xl bg-white px-5 py-3 text-sm font-semibold text-ms-gris ring-1 ring-ms-ligne">Le maximum de {{ $plafond }} joueurs est atteint.</p>
    @endif

    {{-- Fiche joueur (ajout ou correction) : feuille par-dessus la page, avec recadrage de la photo --}}
    @if ($formulaire)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-labelledby="t-fiche" x-data x-on:keydown.escape.window="$wire.fermer()">
            <div class="absolute inset-0 bg-ms-navy/50 backdrop-blur-sm" wire:click="fermer"></div>
            <form wire:submit="enregistrer" x-trap.noscroll="true"
                class="relative max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl sm:rounded-3xl sm:p-6">
                <span class="mx-auto mb-3 block h-1.5 w-12 rounded-full bg-ms-ligne sm:hidden" aria-hidden="true"></span>
                <div class="flex items-center justify-between gap-3">
                    <h2 id="t-fiche" class="ms-titre text-2xl">{{ $edition ? 'Modifier le joueur' : 'Nouveau joueur' }}</h2>
                    <button type="button" wire:click="fermer" class="ms-focus grid size-10 place-items-center rounded-full hover:bg-ms-fond" aria-label="Fermer">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>
                @error('nom')<p role="alert" class="mt-3 rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ $message }}</p>@enderror

                {{-- Photo : choisie, recadrée sur le visage dans le navigateur, puis envoyée en petit format --}}
                {{-- Sans le script du site (navigateur ancien, fichier non chargé) : pas de recadrage, la photo part telle quelle et le serveur la recadre. --}}
                <div x-data="window.recadreurPhoto ? recadreurPhoto() : { ouvert: false, envoi: false, erreur: '', src: null, cadre: 0, min: 1, zoom: 1, rotation: false, style() { return '' }, tourner() {}, choisir(e) { const f = e.target.files && e.target.files[0]; if (f) this.$wire.upload('photo', f) } }" class="mt-4">
                    <div class="flex items-center gap-4">
                        <div class="relative shrink-0">
                            @if ($photo && method_exists($photo, 'isPreviewable') && $photo->isPreviewable())
                                <img src="{{ $photo->temporaryUrl() }}" alt="Nouvelle photo" class="size-20 rounded-full object-cover ring-4 ring-ms-ciel">
                            @elseif ($photoActuelle && ! $sansPhoto)
                                <img src="{{ asset('storage/'.$photoActuelle) }}" alt="Photo actuelle" class="size-20 rounded-full object-cover ring-4 ring-ms-ciel">
                            @else
                                <span class="grid size-20 place-items-center rounded-full bg-ms-fond text-ms-gris ring-4 ring-ms-ciel" aria-hidden="true">
                                    <svg class="size-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                                </span>
                            @endif
                            <span wire:loading wire:target="photo" class="absolute inset-0 grid place-items-center rounded-full bg-white/70"><span class="size-6 animate-spin rounded-full border-2 border-ms-bleu border-t-transparent"></span></span>
                        </div>
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <label class="ms-focus inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full bg-ms-navy px-4 text-sm font-bold text-white hover:bg-ms-bleu">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4zM12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"/></svg>
                                {{ $photoActuelle || $photo ? 'Changer la photo' : 'Ajouter une photo' }}
                                <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="choisir($event)">
                            </label>
                            @if ($photoActuelle && ! $photo)
                                <label class="flex items-center gap-2 text-xs text-ms-gris"><input type="checkbox" wire:model.live="sansPhoto" class="rounded"> Retirer la photo actuelle</label>
                            @endif
                            <p class="text-xs text-ms-gris">JPG, PNG ou WebP. Vous tournez la photo si besoin et placez le visage dans le cercle ; seule une petite image est enregistrée.</p>
                            <p x-show="erreur" x-text="erreur" x-cloak style="display: none" class="text-sm font-semibold text-ms-direct"></p>
                            @error('photo')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- Recadreur --}}
                    <div x-show="ouvert" x-cloak style="display: none; z-index: 60" class="fixed inset-0 z-[60] flex items-center justify-center bg-ms-navy p-4" role="dialog" aria-modal="true" aria-label="Recadrer la photo">
                        <div class="w-full max-w-sm text-center text-white">
                            <p class="ms-titre text-2xl">Placez le visage dans le cercle</p>
                            <p class="mt-1 text-sm text-white/70">Glissez pour déplacer · pincez ou utilisez le curseur pour zoomer · ↺ ↻ pour tourner</p>
                            <div class="relative mx-auto mt-5 touch-none select-none overflow-hidden rounded-2xl bg-black" :style="`width:${cadre}px;height:${cadre}px`"
                                x-on:pointerdown="bas($event)" x-on:pointermove="bouge($event)" x-on:pointerup="haut($event)" x-on:pointercancel="haut($event)" x-on:wheel.prevent="molette($event)">
                                <img :src="src" alt="" draggable="false" class="pointer-events-none absolute left-0 top-0 max-w-none origin-top-left" :style="style()">
                                <span class="pointer-events-none absolute inset-[10%] rounded-full shadow-[0_0_0_999px_rgba(0,10,103,.55)] ring-2 ring-white/90" aria-hidden="true"></span>
                            </div>
                            <div class="mt-5 flex items-center gap-3">
                                <button type="button" x-on:click="tourner(-1)" :disabled="rotation" class="ms-focus grid size-12 shrink-0 place-items-center rounded-full ring-1 ring-white/40 hover:bg-white/10 disabled:opacity-50" aria-label="Tourner vers la gauche" title="Tourner vers la gauche">
                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4v6h6"/><path d="M3.5 15a9 9 0 1 0 2.1-9.4L3 10"/></svg>
                                </button>
                                <input type="range" :min="min" :max="min * 4" step="0.001" :value="zoom" x-on:input="zoomer(parseFloat($event.target.value))" class="min-w-0 flex-1 accent-[#FEF503]" aria-label="Zoom">
                                <button type="button" x-on:click="tourner(1)" :disabled="rotation" class="ms-focus grid size-12 shrink-0 place-items-center rounded-full ring-1 ring-white/40 hover:bg-white/10 disabled:opacity-50" aria-label="Tourner vers la droite" title="Tourner vers la droite">
                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 4v6h-6"/><path d="M20.5 15a9 9 0 1 1-2.1-9.4L21 10"/></svg>
                                </button>
                            </div>
                            <div class="mt-5 grid grid-cols-2 gap-3">
                                <button type="button" x-on:click="ouvert = false" class="ms-focus min-h-12 rounded-full font-bold ring-1 ring-white/40 hover:bg-white/10">Annuler</button>
                                <button type="button" x-on:click="valider()" :disabled="envoi" class="ms-focus min-h-12 rounded-full bg-ms-jaune font-bold text-ms-navy hover:brightness-95 disabled:opacity-60">
                                    <span x-show="!envoi">Valider</span><span x-show="envoi" x-cloak style="display: none">Envoi…</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    <label class="block">
                        <span class="text-sm font-semibold">Prénom</span>
                        <input type="text" wire:model="prenom" maxlength="80" required autocomplete="off" autocapitalize="words" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne px-4 py-3">
                        @error('prenom')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block">
                        <span class="text-sm font-semibold">Nom</span>
                        <input type="text" wire:model="nom" maxlength="80" required autocomplete="off" autocapitalize="words" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne px-4 py-3">
                    </label>
                    <label class="block">
                        <span class="text-sm font-semibold">N° de maillot</span>
                        <input type="number" wire:model="dorsard" min="0" max="99" inputmode="numeric" placeholder="10" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne px-4 py-3">
                        @error('dorsard')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block">
                        <span class="text-sm font-semibold">Poste</span>
                        <select wire:model="poste_id" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne bg-white px-4 py-3">
                            <option value="">Non précisé</option>
                            @foreach ($postes as $id => $libelle)<option value="{{ $id }}">{{ $libelle }}</option>@endforeach
                        </select>
                    </label>
                    <label class="col-span-2 block">
                        <span class="text-sm font-semibold">Date de naissance <span class="font-normal text-ms-gris">(conseillée)</span></span>
                        <input type="date" wire:model="date_naissance" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne px-4 py-3">
                        <span class="mt-1 block text-xs text-ms-gris">Elle évite de confondre deux joueurs qui portent le même nom.</span>
                        @error('date_naissance')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>
                </div>
                {{-- Barre d'actions : Enregistrer en grand (2/3), Annuler discret (1/3) ; classes standard seulement --}}
                <div class="sticky bottom-0 -mx-5 mt-5 grid grid-cols-3 gap-2 border-t border-ms-ligne bg-white px-5 pt-4 sm:-mx-6 sm:px-6">
                    <button type="button" wire:click="fermer" class="ms-focus col-span-1 min-h-12 rounded-2xl bg-ms-fond px-3 text-sm font-semibold text-ms-gris hover:bg-ms-ciel hover:text-ms-navy">Annuler</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="enregistrer,photo"
                        class="ms-focus col-span-2 inline-flex min-h-12 items-center justify-center gap-2 whitespace-nowrap rounded-2xl bg-ms-bleu px-4 text-base font-bold text-white shadow-lg shadow-ms-bleu/30 transition hover:bg-ms-navy active:scale-95 disabled:opacity-60">
                        <svg wire:loading.remove wire:target="enregistrer" class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                        <span wire:loading.remove wire:target="enregistrer">{{ $edition ? 'Enregistrer' : 'Ajouter le joueur' }}</span>
                        <span wire:loading wire:target="enregistrer" class="inline-flex items-center gap-2"><span class="size-4 animate-spin rounded-full border-2 border-white border-t-transparent" aria-hidden="true"></span>Enregistrement…</span>
                    </button>
                </div>
            </form>
        </div>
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

    {{-- Joueurs --}}
    <section aria-labelledby="t-joueurs" class="mt-6" x-data="{ q: '' }">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <h2 id="t-joueurs" class="ms-titre text-2xl">Joueurs</h2>
            {{-- Dans la page (pas flottant) : jamais caché par la barre d'onglets du téléphone --}}
            @if ($peutAjouter && ! $formulaire)
                <button type="button" wire:click="nouveau" wire:loading.attr="disabled" wire:target="nouveau" data-test="ajouter-joueur"
                    class="ms-focus inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-full bg-ms-bleu px-5 font-bold text-white shadow-lg shadow-ms-bleu/25 hover:bg-ms-navy active:scale-95 disabled:opacity-60 sm:w-auto">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Ajouter un joueur
                </button>
            @endif
            @if ($joueurs->count() > 6)
                <label class="relative w-full sm:w-64">
                    <span class="sr-only">Chercher un joueur</span>
                    <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ms-gris" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                    <input type="search" x-model="q" placeholder="Chercher un joueur…" class="ms-focus min-h-11 w-full rounded-full border border-ms-ligne bg-white pl-9 pr-4 text-sm">
                </label>
            @endif
        </div>
        <div class="grid gap-2 sm:grid-cols-2">
            @forelse ($joueurs as $j)
                @php
                    $l = $j->licence;
                    $actif = $j->est_actif === null || $j->est_actif;
                    [$etat, $classe] = match (true) {
                        ! $actif => ['Désactivé', 'bg-gray-100 text-gray-700'],
                        $l && $l->statut->value === 'active' => ['Licencié', 'bg-green-100 text-green-800'],
                        $l !== null => ['Licence '.mb_strtolower($l->statut->label()), 'bg-gray-100 text-gray-700'],
                        default => ['Sans licence', 'bg-ms-jaune/70 text-ms-navy'],
                    };
                    $cherche = mb_strtolower(trim($j->prenom.' '.$j->nom.' '.$j->dorsard));
                @endphp
                <article wire:key="j-{{ $j->id }}" x-show="!q || @js($cherche).includes(q.toLowerCase())"
                    class="flex flex-col rounded-2xl bg-white p-3 ring-1 ring-ms-ligne transition hover:shadow-md hover:shadow-ms-navy/5 {{ $actif ? '' : 'opacity-60' }}">
                    <div class="flex items-center gap-3">
                        <x-espace.joueur-avatar :joueur="$j" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold">{{ trim($j->prenom.' '.$j->nom) }}</p>
                            <p class="truncate text-xs text-ms-gris">@if ($j->dorsard !== null)<span class="font-bold text-ms-navy">n° {{ $j->dorsard }}</span> · @endif{{ $j->poste?->nom ?? 'Poste non précisé' }}@if ($l) · <span class="font-mono">{{ $l->numero_licence }}</span>@endif</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $classe }}">{{ $etat }}</span>
                    </div>
                    @if ($j->retrait_demande_at)
                        <p class="mt-2 rounded-xl bg-ms-jaune/40 px-3 py-2 text-xs">
                            <strong>Retrait demandé le {{ $j->retrait_demande_at->format('d/m/Y') }}</strong>, en attente. Motif : {{ $j->retrait_motif }}
                            <button type="button" wire:click="annulerRetrait({{ $j->id }})" class="ms-lien ml-1">Annuler</button>
                        </p>
                    @elseif ($j->retrait_reponse && $actif)
                        <p class="mt-2 rounded-xl bg-[#F3F5FC] px-3 py-2 text-xs">Réponse à votre demande de retrait : {{ $j->retrait_reponse }}</p>
                    @endif
                    @if ($actif && ($modifiable || ($approuvee && ! $l)))
                        <div class="mt-3 flex flex-wrap gap-2 border-t border-ms-ligne/70 pt-3">
                            @if ($modifiable)
                                <button type="button" wire:click="modifier({{ $j->id }})" class="ms-focus inline-flex min-h-10 items-center gap-1.5 rounded-full px-3.5 text-xs font-bold ring-1 ring-ms-ligne hover:bg-ms-fond">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16zM13 7l4 4"/></svg> Modifier
                                </button>
                            @endif
                            @if ($approuvee && ! $l)
                                <button type="button" wire:click="licence({{ $j->id }})" wire:loading.attr="disabled" wire:target="licence({{ $j->id }})"
                                    class="ms-focus inline-flex min-h-10 items-center gap-1.5 rounded-full px-3.5 text-xs font-bold {{ $dispoLicences > 0 ? 'bg-ms-bleu text-white hover:bg-ms-navy' : 'bg-ms-jaune text-ms-navy hover:brightness-95' }}">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18v12H3zM7 10h4M7 14h6"/></svg>
                                    {{ $dispoLicences > 0 ? 'Donner une licence' : 'Acheter sa licence' }}
                                </button>
                            @endif
                            @if ($modifiable && ! $j->retrait_demande_at)
                                <button type="button" wire:click="demanderRetrait({{ $j->id }})" class="ms-focus ms-auto inline-flex min-h-10 items-center rounded-full px-3 text-xs font-semibold text-ms-gris hover:bg-red-50 hover:text-ms-direct">Retirer…</button>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <div class="sm:col-span-2"><x-espace.vide titre="Aucun joueur pour l’instant">Touchez « Ajouter un joueur » : il recevra ensuite sa licence.</x-espace.vide></div>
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

</div>
