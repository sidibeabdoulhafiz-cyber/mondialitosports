{{--
    resources/views/livewire/public/contact.blade.php
    Page contact — vitrine institutionnelle Mondialito Sports
--}}
<div>

    {{-- ══════════════════════════════════════════════
         LAYOUT DEUX COLONNES
         Gauche : infos de contact
         Droite : formulaire
    ══════════════════════════════════════════════ --}}
    <div class="min-h-screen" style="background: #F7F8FA;">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24">

            <div class="grid grid-cols-1 lg:grid-cols-5 gap-12 lg:gap-16 items-start">

                {{-- ─────────────────────────────────
                     COLONNE GAUCHE — identité + coords
                ───────────────────────────────── --}}
                <div class="lg:col-span-2">

                    {{-- Surtitre --}}
                    <p class="text-xs font-bold tracking-[0.3em] uppercase mb-4"
                       style="color: var(--bleu);">Nous contacter</p>

                    {{-- Titre --}}
                    <h1 class="font-display text-5xl lg:text-6xl leading-none tracking-wide mb-6"
                        style="color: var(--navy);">
                        Parlons<br>football.
                    </h1>

                    {{-- Trait décoratif --}}
                    <div class="w-10 h-1 rounded-full mb-8"
                         style="background: var(--jaune);"></div>

                    <p class="text-sm text-gray-500 leading-relaxed mb-12 max-w-xs">
                        Pour toute demande d'information, partenariat ou inscription,
                        notre équipe vous répond sous 48h.
                    </p>

                    {{-- Coordonnées --}}
                    <div class="space-y-6">

                        <div>
                            <p class="text-[10px] font-bold tracking-[0.2em] uppercase text-gray-400 mb-1">
                                Email
                            </p>
                            <a href="mailto:contact@mondialito.ci"
                               class="text-sm font-medium transition-colors hover:opacity-70"
                               style="color: var(--navy);">
                                contact@mondialito.ci
                            </a>
                        </div>

                        <div>
                            <p class="text-[10px] font-bold tracking-[0.2em] uppercase text-gray-400 mb-1">
                                Localisation
                            </p>
                            <p class="text-sm font-medium" style="color: var(--navy);">
                                Abidjan, Côte d'Ivoire
                            </p>
                        </div>

                        <div>
                            <p class="text-[10px] font-bold tracking-[0.2em] uppercase text-gray-400 mb-1">
                                Réseaux
                            </p>
                            <div class="flex gap-3 mt-2">
                                <a href="#"
                                   class="text-xs font-semibold px-3 py-1.5 rounded-lg border transition-colors hover:bg-gray-100"
                                   style="border-color: #e5e7eb; color: var(--navy);">
                                    Facebook
                                </a>
                                <a href="#"
                                   class="text-xs font-semibold px-3 py-1.5 rounded-lg border transition-colors hover:bg-gray-100"
                                   style="border-color: #e5e7eb; color: var(--navy);">
                                    Instagram
                                </a>
                            </div>
                        </div>

                    </div>
                </div>


                {{-- ─────────────────────────────────
                     COLONNE DROITE — formulaire
                ───────────────────────────────── --}}
                <div class="lg:col-span-3">
                    <div class="bg-white rounded-2xl p-8 lg:p-10 shadow-sm border border-gray-100">

                        {{-- ── État : message envoyé ── --}}
                        @if($envoye)
                        <div class="py-12 text-center"
                             x-data x-init="
                                $el.style.opacity = 0;
                                $el.style.transform = 'translateY(12px)';
                                requestAnimationFrame(() => {
                                    $el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                                    $el.style.opacity = 1;
                                    $el.style.transform = 'translateY(0)';
                                })
                             ">
                            <div class="w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-5"
                                 style="background: var(--navy);">
                                <svg class="w-5 h-5" style="color: var(--jaune);"
                                     fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </div>
                            <p class="font-display text-3xl tracking-wide mb-2" style="color: var(--navy);">
                                Message envoyé
                            </p>
                            <p class="text-sm text-gray-400">
                                Nous vous répondons dans les 48h.
                            </p>
                            <button wire:click="$set('envoye', false)"
                                    class="mt-6 text-xs font-semibold transition-colors"
                                    style="color: var(--bleu);">
                                Envoyer un autre message
                            </button>
                        </div>

                        {{-- ── Formulaire ── --}}
                        @else
                        <form wire:submit="envoyer" class="space-y-6" novalidate>

                            {{-- Nom --}}
                            <div>
                                <label for="nom"
                                       class="block text-xs font-bold tracking-[0.15em] uppercase mb-2"
                                       style="color: var(--navy);">
                                    Nom complet
                                </label>
                                <input
                                    id="nom"
                                    type="text"
                                    wire:model="nom"
                                    placeholder="Jean-Baptiste Koné"
                                    autocomplete="name"
                                    class="w-full px-4 py-3 rounded-xl border text-sm transition-all outline-none
                                           focus:ring-2 bg-gray-50
                                           @error('nom') border-red-300 bg-red-50 @else border-gray-200 focus:border-blue-300 @enderror"
                                    style="focus-ring-color: var(--bleu);"
                                >
                                @error('nom')
                                <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Email --}}
                            <div>
                                <label for="email"
                                       class="block text-xs font-bold tracking-[0.15em] uppercase mb-2"
                                       style="color: var(--navy);">
                                    Adresse email
                                </label>
                                <input
                                    id="email"
                                    type="email"
                                    wire:model="email"
                                    placeholder="jean@example.com"
                                    autocomplete="email"
                                    class="w-full px-4 py-3 rounded-xl border text-sm transition-all outline-none
                                           focus:ring-2 bg-gray-50
                                           @error('email') border-red-300 bg-red-50 @else border-gray-200 focus:border-blue-300 @enderror"
                                >
                                @error('email')
                                <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Message --}}
                            <div>
                                <label for="message"
                                       class="block text-xs font-bold tracking-[0.15em] uppercase mb-2"
                                       style="color: var(--navy);">
                                    Message
                                </label>
                                <textarea
                                    id="message"
                                    wire:model="message"
                                    rows="5"
                                    placeholder="Votre demande, question ou proposition..."
                                    class="w-full px-4 py-3 rounded-xl border text-sm transition-all outline-none
                                           focus:ring-2 bg-gray-50 resize-none
                                           @error('message') border-red-300 bg-red-50 @else border-gray-200 focus:border-blue-300 @enderror"
                                ></textarea>
                                @error('message')
                                <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Bouton submit --}}
                            <div class="pt-1">
                                <button
                                    type="submit"
                                    wire:loading.attr="disabled"
                                    class="w-full py-3.5 rounded-xl text-sm font-bold tracking-wide
                                           transition-all hover:scale-[1.02] active:scale-[0.98]
                                           disabled:opacity-60 disabled:cursor-not-allowed disabled:scale-100"
                                    style="background: var(--navy); color: white;"
                                >
                                    {{-- Label normal --}}
                                    <span wire:loading.remove>Envoyer le message</span>

                                    {{-- Label chargement --}}
                                    <span wire:loading class="inline-flex items-center justify-center gap-2">
                                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10"
                                                    stroke="currentColor" stroke-width="3"/>
                                            <path class="opacity-75" fill="currentColor"
                                                  d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z"/>
                                        </svg>
                                        Envoi en cours…
                                    </span>
                                </button>
                            </div>

                        </form>
                        @endif

                    </div>
                </div>

            </div>
        </div>
    </div>

</div>
