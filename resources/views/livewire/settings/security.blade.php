<div>
    @if ($avertissement = session('avertissement') ?? session()->pull('avertissement_2fa'))
        <p class="mb-4 rounded-2xl bg-ms-jaune/40 px-5 py-4 text-sm font-semibold text-ms-navy ring-1 ring-ms-jaune" role="alert">{{ $avertissement }}</p>
    @endif
    @if (auth()->user()?->estAdmin() && auth()->user()->two_factor_confirmed_at)
        <p class="mb-4 text-sm"><a href="{{ url('/admin') }}" class="ms-lien">Retour à l’administration</a></p>
    @endif
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('profile.edit') }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center gap-1.5 rounded-full bg-white px-4 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-ms-fond">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
            Mon profil
        </a>
        @if ($tournoiActif = \App\Models\Tournoi::actif())
            <a href="{{ route('tournois.show', $tournoiActif) }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center gap-1.5 rounded-full bg-ms-jaune px-4 text-sm font-bold text-ms-navy hover:brightness-95">
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17 3V2H7v1H3v4a4 4 0 0 0 4 4h.4A5 5 0 0 0 11 13.9V17H8v2h8v-2h-3v-3.1a5 5 0 0 0 3.6-2.9h.4a4 4 0 0 0 4-4V3h-4ZM5 7V5h2v4a2 2 0 0 1-2-2Zm14 0a2 2 0 0 1-2 2V5h2v2Z"/></svg>
                Tournoi en cours
            </a>
        @endif
        <button type="button" x-data x-on:click="window.msRetour(@js(route('compte')))" aria-label="Fermer cette page" title="Fermer"
            class="ms-focus ml-auto grid size-11 place-items-center rounded-full bg-white ring-1 ring-ms-ligne hover:bg-ms-fond">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <x-espace.entete titre="Sécurité" sous-titre="Votre mot de passe et la double authentification." />
    <x-espace.onglets-compte />

    <form method="POST" wire:submit="updatePassword" class="space-y-5 rounded-3xl bg-white p-5 ring-1 ring-ms-ligne sm:p-6" aria-labelledby="t-mdp" x-data="{ mdp: '' }">
        <h2 id="t-mdp" class="font-bold">Changer de mot de passe</h2>
        <x-espace.champ nom="current_password" libelle="Mot de passe actuel" type="password" autocomplete="current-password" required />
        <div>
            <x-espace.champ nom="password" libelle="Nouveau mot de passe" type="password" autocomplete="new-password" required x-model="mdp" />
            <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs" aria-live="polite">
                <li x-bind:class="mdp.length >= 8 ? 'text-green-700' : 'text-ms-gris'"><span x-text="mdp.length >= 8 ? '✓' : '•'">•</span> 8 caractères</li>
                <li x-bind:class="/[A-Za-zÀ-ÿ]/.test(mdp) ? 'text-green-700' : 'text-ms-gris'"><span x-text="/[A-Za-zÀ-ÿ]/.test(mdp) ? '✓' : '•'">•</span> une lettre</li>
                <li x-bind:class="/\d/.test(mdp) ? 'text-green-700' : 'text-ms-gris'"><span x-text="/\d/.test(mdp) ? '✓' : '•'">•</span> un chiffre</li>
            </ul>
        </div>
        <x-espace.champ nom="password_confirmation" libelle="Confirmer le nouveau mot de passe" type="password" autocomplete="new-password" required />
        <button type="submit" wire:loading.attr="disabled" wire:target="updatePassword" data-test="update-password-button"
            class="ms-focus min-h-12 w-full rounded-full bg-ms-bleu px-8 font-bold text-white hover:bg-ms-navy disabled:opacity-60 sm:w-auto">Enregistrer le mot de passe</button>
    </form>

        @if ($canManageTwoFactor)
            <section class="mt-6 rounded-3xl bg-white p-5 ring-1 ring-ms-ligne sm:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-bold">Double authentification</h2>
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $twoFactorEnabled ? 'bg-green-100 text-green-800' : 'bg-[#F3F5FC] text-ms-gris' }}">{{ $twoFactorEnabled ? 'Activée' : 'Désactivée' }}</span>
                </div>
                <p class="mb-4 text-sm text-ms-gris">En plus du mot de passe, un code à 6 chiffres affiché par une application (Google Authenticator, Microsoft Authenticator…) est demandé à la connexion. Fortement conseillé pour les présidents d’équipe et indispensable pour les administrateurs.</p>

                <div class="flex flex-col w-full mx-auto space-y-6 text-sm" wire:cloak>
                    @if ($twoFactorEnabled)
                        <div class="space-y-4">
                            <flux:text>
                                {{ __('You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.') }}
                            </flux:text>

                            <div class="flex justify-start">
                                <flux:button
                                    variant="danger"
                                    wire:click="disable"
                                >
                                    {{ __('Disable 2FA') }}
                                </flux:button>
                            </div>

                            <livewire:settings.two-factor.recovery-codes :$requiresConfirmation/>
                        </div>
                    @else
                        <div class="space-y-4">
                            <flux:text variant="subtle">
                                {{ __('When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.') }}
                            </flux:text>

                            <flux:button
                                variant="primary"
                                wire:click="enable"
                            >
                                {{ __('Enable 2FA') }}
                            </flux:button>
                        </div>
                    @endif
                </div>
            </section>

            <flux:modal
                name="two-factor-setup-modal"
                class="max-w-md md:min-w-md"
                @close="closeModal"
                wire:model="showModal"
            >
                <div class="space-y-6">
                    <div class="flex flex-col items-center space-y-4">
                        <div class="p-0.5 w-auto rounded-full border border-stone-100 dark:border-stone-600 bg-white dark:bg-stone-800 shadow-sm">
                            <div class="p-2.5 rounded-full border border-stone-200 dark:border-stone-600 overflow-hidden bg-stone-100 dark:bg-stone-200 relative">
                                <div class="flex items-stretch absolute inset-0 w-full h-full divide-x [&>div]:flex-1 divide-stone-200 dark:divide-stone-300 justify-around opacity-50">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <div></div>
                                    @endfor
                                </div>

                                <div class="flex flex-col items-stretch absolute w-full h-full divide-y [&>div]:flex-1 inset-0 divide-stone-200 dark:divide-stone-300 justify-around opacity-50">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <div></div>
                                    @endfor
                                </div>

                                <flux:icon.qr-code class="relative z-20 dark:text-accent-foreground"/>
                            </div>
                        </div>

                        <div class="space-y-2 text-center">
                            <flux:heading size="lg">{{ $this->modalConfig['title'] }}</flux:heading>
                            <flux:text>{{ $this->modalConfig['description'] }}</flux:text>
                        </div>
                    </div>

                    @if ($showVerificationStep)
                        <div class="space-y-6">
                            <div class="flex flex-col items-center space-y-3 justify-center">
                                <flux:otp
                                    name="code"
                                    wire:model="code"
                                    length="6"
                                    label="OTP Code"
                                    label:sr-only
                                    class="mx-auto"
                                />
                            </div>

                            <div class="flex items-center space-x-3">
                                <flux:button
                                    variant="outline"
                                    class="flex-1"
                                    wire:click="resetVerification"
                                >
                                    {{ __('Back') }}
                                </flux:button>

                                <flux:button
                                    variant="primary"
                                    class="flex-1"
                                    wire:click="confirmTwoFactor"
                                    x-bind:disabled="$wire.code.length < 6"
                                >
                                    {{ __('Confirm') }}
                                </flux:button>
                            </div>
                        </div>
                    @else
                        @error('setupData')
                            <flux:callout variant="danger" icon="x-circle" heading="{{ $message }}"/>
                        @enderror

                        <div class="flex justify-center">
                            <div class="relative w-64 overflow-hidden border rounded-lg border-stone-200 dark:border-stone-700 aspect-square">
                                @empty($qrCodeSvg)
                                    <div class="absolute inset-0 flex items-center justify-center bg-white dark:bg-stone-700 animate-pulse">
                                        <flux:icon.loading/>
                                    </div>
                                @else
                                <div x-data class="flex items-center justify-center h-full p-4">
                                    <div
                                        class="bg-white p-3 rounded"
                                        :style="($flux.appearance === 'dark' || ($flux.appearance === 'system' && $flux.dark)) ? 'filter: invert(1) brightness(1.5)' : ''"
                                    >
                                            {!! $qrCodeSvg !!}
                                        </div>
                                    </div>
                                @endempty
                            </div>
                        </div>

                        <div>
                            <flux:button
                                :disabled="$errors->has('setupData')"
                                variant="primary"
                                class="w-full"
                                wire:click="showVerificationIfNecessary"
                            >
                                {{ $this->modalConfig['buttonText'] }}
                            </flux:button>
                        </div>

                        <div class="space-y-4">
                            <div class="relative flex items-center justify-center w-full">
                                <div class="absolute inset-0 w-full h-px top-1/2 bg-stone-200 dark:bg-stone-600"></div>
                                <span class="relative px-2 text-sm bg-white dark:bg-stone-800 text-stone-600 dark:text-stone-400">
                                    {{ __('or, enter the code manually') }}
                                </span>
                            </div>

                            <div
                                class="flex items-center space-x-2"
                                x-data="{
                                    copied: false,
                                    async copy() {
                                        try {
                                            await navigator.clipboard.writeText('{{ $manualSetupKey }}');
                                            this.copied = true;
                                            setTimeout(() => this.copied = false, 1500);
                                        } catch (e) {
                                            console.warn('Could not copy to clipboard');
                                        }
                                    }
                                }"
                            >
                                <div class="flex items-stretch w-full border rounded-xl dark:border-stone-700">
                                    @empty($manualSetupKey)
                                        <div class="flex items-center justify-center w-full p-3 bg-stone-100 dark:bg-stone-700">
                                            <flux:icon.loading variant="mini"/>
                                        </div>
                                    @else
                                        <input
                                            type="text"
                                            readonly
                                            value="{{ $manualSetupKey }}"
                                            class="w-full p-3 bg-transparent outline-none text-stone-900 dark:text-stone-100"
                                        />

                                        <button
                                            @click="copy()"
                                            class="px-3 transition-colors border-l cursor-pointer border-stone-200 dark:border-stone-600"
                                        >
                                            <flux:icon.document-duplicate x-show="!copied" variant="outline"></flux:icon>
                                            <flux:icon.check
                                                x-show="copied"
                                                variant="solid"
                                                class="text-green-500"
                                            ></flux:icon>
                                        </button>
                                    @endempty
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </flux:modal>
        @endif
</div>
