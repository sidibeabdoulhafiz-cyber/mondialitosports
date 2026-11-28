{{-- Alertes (notifications Web Push) : bouton d'abonnement, choix des sujets, désabonnement.
     ton = « sombre » (pied de page bleu nuit) ou « clair » (pages blanches). --}}
@props(['ton' => 'clair'])
@if (config('mondialito.push.cle_publique'))
    @php
        $sombre = $ton === 'sombre';
        $themes = \App\Models\AbonnementPush::THEMES;
    @endphp
    <div x-data="alertesPush(@js(array_keys($themes)))" {{ $attributes->class(['text-sm']) }}>
        {{-- Pas encore abonné --}}
        <template x-if="etat === 'inactif'">
            <button type="button" @click="panneau = !panneau" :aria-expanded="panneau"
                @class([
                    'ms-focus inline-flex min-h-11 items-center gap-2 rounded-full px-5 font-semibold',
                    'bg-white/10 text-white ring-1 ring-white/25 hover:bg-white/20' => $sombre,
                    'bg-ms-ciel text-ms-navy hover:bg-ms-ligne' => ! $sombre,
                ])>
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                Recevoir les alertes
            </button>
        </template>

        {{-- Abonné --}}
        <template x-if="etat === 'actif'">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <span @class(['inline-flex items-center gap-2 font-semibold', 'text-white' => $sombre, 'text-ms-navy' => ! $sombre])>
                    <svg class="size-4 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                    Alertes activées
                </span>
                <button type="button" @click="panneau = !panneau" :aria-expanded="panneau" @class(['ms-focus underline underline-offset-4', 'text-white/80 hover:text-white' => $sombre, 'text-ms-bleu' => ! $sombre])>Choisir les sujets</button>
                <button type="button" @click="desactiver()" :disabled="occupe" @class(['ms-focus underline underline-offset-4', 'text-white/60 hover:text-white' => $sombre, 'text-ms-gris hover:text-ms-navy' => ! $sombre])>Désactiver</button>
            </div>
        </template>

        <template x-if="etat === 'bloque'">
            <p @class(['max-w-xs', 'text-white/70' => $sombre, 'text-ms-gris' => ! $sombre])>Les notifications sont bloquées pour ce site. Autorisez-les dans les réglages de votre navigateur pour recevoir nos alertes.</p>
        </template>

        <template x-if="etat === 'ios'">
            <p @class(['max-w-xs', 'text-white/70' => $sombre, 'text-ms-gris' => ! $sombre])>Sur iPhone : touchez Partager puis « Sur l’écran d’accueil », ouvrez le site depuis l’icône, et activez les alertes.</p>
        </template>

        {{-- Choix des sujets --}}
        <div x-show="panneau" x-cloak x-transition.opacity @class(['mt-3 max-w-sm rounded-2xl p-4', 'bg-white/10 ring-1 ring-white/15' => $sombre, 'bg-white ring-1 ring-ms-ligne' => ! $sombre])>
            <fieldset>
                <legend @class(['font-semibold', 'text-white' => $sombre, 'text-ms-navy' => ! $sombre])>Me prévenir pour :</legend>
                <div class="mt-2 space-y-2">
                    @foreach ($themes as $cle => $libelle)
                        <label class="flex cursor-pointer items-center gap-3">
                            <input type="checkbox" value="{{ $cle }}" x-model="themes" class="size-4 rounded accent-[#0C00FF]">
                            <span>{{ $libelle }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <button type="button" x-show="etat === 'inactif'" @click="activer()" :disabled="occupe"
                class="ms-focus mt-4 inline-flex min-h-11 items-center rounded-full bg-ms-jaune px-5 font-bold text-ms-navy hover:brightness-95 disabled:opacity-60">
                <span x-text="occupe ? 'Activation…' : 'Activer les alertes'"></span>
            </button>
            <button type="button" x-show="etat === 'actif'" @click="enregistrer()" :disabled="occupe"
                class="ms-focus mt-4 inline-flex min-h-11 items-center rounded-full bg-ms-jaune px-5 font-bold text-ms-navy hover:brightness-95 disabled:opacity-60">
                Enregistrer
            </button>
        </div>

        <p x-show="message" x-text="message" x-cloak role="status" @class(['mt-2', 'text-white/80' => $sombre, 'text-ms-gris' => ! $sombre])></p>
    </div>
@endif
