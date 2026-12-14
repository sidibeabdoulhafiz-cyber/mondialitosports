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

    @if (! $modifiable && ! $equipe->estVerrouillee())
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

                {{-- Photo : touchez-la (crayon) pour la recadrer et la tourner ; « Changer la photo » pour en choisir une autre.
                     Mise en page en style direct : elle ne dépend pas de la feuille de styles servie par le site. --}}
                @php
                    $urlPhoto = ($photo && method_exists($photo, 'isPreviewable') && $photo->isPreviewable()) ? $photo->temporaryUrl()
                        : (($photoActuelle && ! $sansPhoto) ? asset('storage/'.$photoActuelle) : null);
                @endphp
                <div x-data="window.recadreurPhoto ? recadreurPhoto() : { ouvert: false, envoi: false, erreur: '', src: null, cadre: 0, min: 1, zoom: 1, rotation: false, style() { return {} }, tourner() {}, ouvrirDepuis() {}, choisir(e) { const f = e.target.files && e.target.files[0]; if (f) this.$wire.upload('photo', f) } }" class="mt-4">
                    <div style="display: flex; align-items: center; gap: 16px;">
                        <button type="button" class="ms-focus" style="position: relative; flex-shrink: 0; width: 88px; height: 88px; border-radius: 9999px; padding: 0; border: 0; background: transparent; cursor: pointer;"
                            @if ($urlPhoto) x-on:click="ouvrirDepuis(@js($urlPhoto))" aria-label="Recadrer ou tourner la photo" title="Recadrer ou tourner la photo"
                            @else x-on:click="$refs.fichier.click()" aria-label="Ajouter une photo" title="Ajouter une photo" @endif>
                            @if ($urlPhoto)
                                <img src="{{ $urlPhoto }}" alt="Photo du joueur" style="width: 88px; height: 88px; border-radius: 9999px; object-fit: cover; box-shadow: 0 0 0 4px #E8EEFF; display: block;">
                            @else
                                <span aria-hidden="true" style="display: grid; place-items: center; width: 88px; height: 88px; border-radius: 9999px; background: #F3F5FC; color: #6B7280; box-shadow: 0 0 0 4px #E8EEFF;">
                                    <svg style="width: 40px; height: 40px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                                </span>
                            @endif
                            {{-- Crayon : la photo se modifie en la touchant --}}
                            <span aria-hidden="true" style="position: absolute; right: -2px; bottom: -2px; display: grid; place-items: center; width: 32px; height: 32px; border-radius: 9999px; background: #0C00FF; color: #fff; box-shadow: 0 0 0 3px #fff;">
                                @if ($urlPhoto)
                                    <svg style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L19 9l-4-4L4 16zM13 7l4 4"/></svg>
                                @else
                                    <svg style="width: 18px; height: 18px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                                @endif
                            </span>
                            <span wire:loading wire:target="photo" style="position: absolute; inset: 0; border-radius: 9999px; background: rgba(255,255,255,.7);"></span>
                        </button>
                        <div style="min-width: 0; flex: 1;">
                            <label class="ms-focus" style="display: inline-flex; align-items: center; gap: 8px; min-height: 44px; padding: 0 16px; border-radius: 9999px; background: #000A67; color: #fff; font-size: 14px; font-weight: 700; cursor: pointer;">
                                <svg style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4zM12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"/></svg>
                                {{ $urlPhoto ? 'Changer la photo' : 'Ajouter une photo' }}
                                <input type="file" x-ref="fichier" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="choisir($event)">
                            </label>
                            <p class="text-xs text-ms-gris" style="margin-top: 6px;">
                                @if ($urlPhoto) Touchez la photo (crayon) pour la recadrer sur le visage ou la tourner.
                                @else JPG, PNG ou WebP. Vous recadrez ensuite sur le visage. @endif
                            </p>
                            @if ($photoActuelle && ! $photo)
                                <label class="text-xs text-ms-gris" style="display: flex; align-items: center; gap: 8px; margin-top: 6px;"><input type="checkbox" wire:model.live="sansPhoto" class="rounded"> Retirer la photo actuelle</label>
                            @endif
                            <p x-show="erreur" x-text="erreur" x-cloak style="display: none; margin-top: 6px;" class="text-sm font-semibold text-ms-direct"></p>
                            @error('photo')<p class="text-sm text-red-600" style="margin-top: 6px;">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- Recadreur : plein écran, au-dessus de la fiche --}}
                    <div x-show="ouvert" x-cloak role="dialog" aria-modal="true" aria-label="Recadrer la photo"
                        style="display: none; position: fixed; inset: 0; z-index: 60; background: #000A67; padding: 16px; overflow-y: auto;">
                        <div style="width: 100%; max-width: 384px; margin: 0 auto; min-height: 100%; display: flex; flex-direction: column; justify-content: center; text-align: center; color: #fff;">
                            <p class="ms-titre" style="font-size: 24px; line-height: 1.2;">Cadrez le visage</p>
                            <p style="margin-top: 4px; font-size: 14px; color: rgba(255,255,255,.75);">Glissez pour déplacer · zoomez avec deux doigts ou le curseur · ↺ ↻ pour tourner</p>
                            <div class="touch-none select-none" :style="{ width: cadre + 'px', height: cadre + 'px' }"
                                style="position: relative; margin: 20px auto 0; overflow: hidden; border-radius: 16px; background: #000; touch-action: none;"
                                x-on:pointerdown="bas($event)" x-on:pointermove="bouge($event)" x-on:pointerup="haut($event)" x-on:pointercancel="haut($event)" x-on:wheel.prevent="molette($event)">
                                <img :src="src" alt="" draggable="false" :style="style()" style="position: absolute; left: 0; top: 0; max-width: none; transform-origin: top left; pointer-events: none;">
                                <span aria-hidden="true" style="position: absolute; inset: 10%; border-radius: 9999px; box-shadow: 0 0 0 999px rgba(0,10,103,.6); outline: 2px solid rgba(255,255,255,.9); pointer-events: none;"></span>
                            </div>
                            <div style="margin-top: 20px; display: flex; align-items: center; gap: 12px;">
                                <button type="button" x-on:click="tourner(-1)" :disabled="rotation" class="ms-focus" aria-label="Tourner vers la gauche" title="Tourner vers la gauche"
                                    style="display: grid; place-items: center; flex-shrink: 0; width: 48px; height: 48px; border-radius: 9999px; border: 1px solid rgba(255,255,255,.45); background: transparent; color: #fff;">
                                    <svg style="width: 24px; height: 24px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4v6h6"/><path d="M3.5 15a9 9 0 1 0 2.1-9.4L3 10"/></svg>
                                </button>
                                <input type="range" :min="min" :max="min * 8" step="0.001" :value="zoom" x-on:input="zoomer(parseFloat($event.target.value))" aria-label="Zoom" style="min-width: 0; flex: 1; accent-color: #FEF503;">
                                <button type="button" x-on:click="tourner(1)" :disabled="rotation" class="ms-focus" aria-label="Tourner vers la droite" title="Tourner vers la droite"
                                    style="display: grid; place-items: center; flex-shrink: 0; width: 48px; height: 48px; border-radius: 9999px; border: 1px solid rgba(255,255,255,.45); background: transparent; color: #fff;">
                                    <svg style="width: 24px; height: 24px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 4v6h-6"/><path d="M20.5 15a9 9 0 1 1-2.1-9.4L21 10"/></svg>
                                </button>
                            </div>
                            <div style="margin-top: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                                <button type="button" x-on:click="ouvert = false" class="ms-focus" style="min-height: 48px; border-radius: 9999px; border: 1px solid rgba(255,255,255,.45); background: transparent; color: #fff; font-weight: 700;">Annuler</button>
                                <button type="button" x-on:click="valider()" :disabled="envoi" class="ms-focus" style="min-height: 48px; border-radius: 9999px; border: 0; background: #FEF503; color: #000A67; font-weight: 700;">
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
                        <input type="date" wire:model="date_naissance" min="{{ now()->subYears(70)->toDateString() }}" max="{{ now()->subYears(\App\Services\EffectifService::AGE_MINIMUM)->toDateString() }}" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne px-4 py-3">
                        <span class="mt-1 block text-xs text-ms-gris">Un joueur doit avoir au moins {{ \App\Services\EffectifService::AGE_MINIMUM }} ans. Elle évite aussi de confondre deux homonymes.</span>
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
                    <input type="search" x-model="q" placeholder="Chercher un joueur…" class="ms-focus min-h-11 w-full rounded-full border border-ms-ligne bg-white pl-9 pr-4 text-sm" style="padding-left: 38px;">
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
                            <p class="truncate text-xs text-ms-gris">{{ $j->poste?->nom ?? 'Poste non précisé' }}@if ($l) · <span class="font-mono">{{ $l->numero_licence }}</span>@endif</p>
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
                                <button type="button" wire:click="demanderRetrait({{ $j->id }})" class="ms-focus inline-flex min-h-10 items-center gap-1.5 rounded-full px-3.5 text-xs font-bold"
                                    style="margin-left: auto; background: #FEF2F2; color: #B91C1C; box-shadow: inset 0 0 0 1px #FECACA;">
                                    <svg style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                                    Retirer
                                </button>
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


    @script
    <script>
        @include('livewire.compte.partials.recadreur-js')
    </script>
    @endscript
</div>
