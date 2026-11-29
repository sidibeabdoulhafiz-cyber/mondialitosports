@php
    $c = config('mondialito');
    $tel = preg_replace('/\s+/', '', (string) $c['telephone']);
    $facebook = $c['reseaux']['Facebook'] ?? null;
@endphp
<div class="ms-page">
    {{-- En-tête --}}
    <header class="relative overflow-hidden bg-ms-navy text-white">
        <img src="{{ asset('images/logo-blanc.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -right-16 top-1/2 w-[420px] max-w-none -translate-y-1/2 opacity-[0.06]">
        <div class="relative mx-auto max-w-6xl px-4 pb-24 pt-10 sm:px-6 sm:pb-28 sm:pt-14">
            <h1 class="ms-titre text-4xl sm:text-5xl">Contact</h1>
            <p class="mt-3 max-w-xl text-white/80 sm:text-lg">
                Un projet de tournoi, un partenariat, une information à nous transmettre ? Écrivez-nous : nous répondons sous 48 heures.
            </p>
        </div>
    </header>

    <div class="relative mx-auto -mt-16 max-w-6xl px-4 pb-16 sm:-mt-20 sm:px-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[360px_1fr] lg:items-start">

            {{-- Moyens de contact directs --}}
            <aside class="space-y-3 lg:sticky lg:top-24" aria-label="Nous joindre directement">
                @if ($c['whatsapp'])
                    <a href="https://wa.me/{{ $c['whatsapp'] }}?text={{ rawurlencode('Bonjour Mondialito Sports, ') }}" target="_blank" rel="noopener"
                        class="ms-focus flex items-center gap-4 rounded-3xl bg-[#25D366] p-5 text-white shadow-[0_18px_40px_-22px_rgba(37,211,102,.9)] transition hover:brightness-95">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-white/20" aria-hidden="true">
                            <svg class="size-7" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.33 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21h.01c5.46 0 9.91-4.45 9.91-9.91C21.96 6.45 17.5 2 12.04 2Zm5.8 14.03c-.25.69-1.44 1.32-1.98 1.37-.5.05-.98.24-3.3-.69-2.8-1.1-4.58-3.97-4.72-4.15-.14-.18-1.12-1.49-1.12-2.85 0-1.35.71-2.02.96-2.3.25-.27.55-.34.73-.34h.53c.17 0 .4-.06.62.48.25.6.84 2.05.91 2.2.07.14.12.31.02.5-.09.18-.14.3-.27.46-.14.16-.29.36-.41.48-.14.14-.28.29-.12.56.16.27.71 1.17 1.52 1.89 1.05.93 1.93 1.22 2.2 1.36.27.14.43.11.59-.07.16-.18.68-.79.86-1.07.18-.27.36-.23.61-.14.25.09 1.58.75 1.85.88.27.14.45.2.52.31.07.12.07.66-.18 1.35Z"/></svg>
                        </span>
                        <span>
                            <span class="block text-lg font-bold">Écrire sur WhatsApp</span>
                            <span class="block text-sm text-white/90">Le moyen le plus rapide</span>
                        </span>
                    </a>
                @endif

                <div class="ms-carte divide-y divide-ms-ligne overflow-hidden">
                    @if ($c['telephone'])
                        <a href="tel:{{ $tel }}" class="ms-focus flex items-center gap-4 p-4 hover:bg-ms-fond">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-ms-ciel text-ms-bleu" aria-hidden="true">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2Z"/></svg>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-xs text-ms-gris">Téléphone</span>
                                <span class="block font-semibold">{{ $c['telephone'] }}</span>
                            </span>
                        </a>
                    @endif
                    @if ($c['email'])
                        <a href="mailto:{{ $c['email'] }}" class="ms-focus flex items-center gap-4 p-4 hover:bg-ms-fond">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-ms-ciel text-ms-bleu" aria-hidden="true">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-xs text-ms-gris">E-mail</span>
                                <span class="block truncate font-semibold">{{ $c['email'] }}</span>
                            </span>
                        </a>
                    @endif
                    @if ($facebook)
                        <a href="{{ $facebook }}" target="_blank" rel="noopener" class="ms-focus flex items-center gap-4 p-4 hover:bg-ms-fond">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#1877F2] text-white" aria-hidden="true">
                                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor"><path d="M13.5 21v-7.5h2.53l.38-2.94H13.5V8.69c0-.85.24-1.43 1.46-1.43h1.56V4.63a20.9 20.9 0 0 0-2.27-.12c-2.25 0-3.79 1.37-3.79 3.89v2.16H7.92v2.94h2.54V21h3.04Z"/></svg>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-xs text-ms-gris">Facebook</span>
                                <span class="block font-semibold">Mondialito Sports</span>
                            </span>
                        </a>
                    @endif
                    <div class="flex items-center gap-4 p-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-ms-ciel text-ms-bleu" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        </span>
                        <span>
                            <span class="block text-xs text-ms-gris">Siège</span>
                            <span class="block font-semibold">{{ $c['ville'] }}</span>
                        </span>
                    </div>
                </div>
            </aside>

            {{-- Formulaire --}}
            <section class="ms-carte p-5 shadow-[0_20px_60px_-30px_rgba(0,10,103,.35)] sm:p-8" aria-labelledby="titre-formulaire">
                @if ($envoye)
                    <div class="py-10 text-center" role="status">
                        <span class="mx-auto grid size-16 place-items-center rounded-full bg-green-100 text-green-700" aria-hidden="true">
                            <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m5 12 5 5L20 7"/></svg>
                        </span>
                        <h2 id="titre-formulaire" class="ms-titre mt-5 text-3xl">Message envoyé</h2>
                        <p class="mx-auto mt-2 max-w-sm text-ms-gris">
                            Merci ! Nous vous répondrons sous 48 heures{{ $emailEnvoye ? ' à '.$emailEnvoye : '' }}.
                        </p>
                        <button type="button" wire:click="nouveauMessage" class="ms-focus mt-6 rounded-full px-5 py-2.5 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-ms-fond">
                            Envoyer un autre message
                        </button>
                    </div>
                @else
                    <h2 id="titre-formulaire" class="ms-titre text-2xl sm:text-3xl">Écrivez-nous</h2>
                    <p class="mt-1 text-sm text-ms-gris">Tous les champs sont obligatoires, sauf le téléphone.</p>

                    <form wire:submit="envoyer" class="mt-6 space-y-6" novalidate>
                        <div class="hidden" aria-hidden="true"><label>Ne pas remplir <input type="text" wire:model="site_web" tabindex="-1" autocomplete="off"></label></div>

                        <fieldset>
                            <legend class="text-sm font-semibold">Votre demande concerne</legend>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach (\App\Livewire\Public\Contact::OBJETS as $cle => $libelle)
                                    <label class="cursor-pointer">
                                        <input type="radio" wire:model.live="objet" value="{{ $cle }}" class="peer sr-only">
                                        <span class="inline-block rounded-full px-4 py-2 text-sm font-medium ring-1 ring-ms-ligne transition peer-checked:bg-ms-navy peer-checked:text-white peer-checked:ring-ms-navy peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-ms-bleu hover:bg-ms-fond peer-checked:hover:bg-ms-navy">
                                            {{ $libelle }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <label class="block">
                                <span class="text-sm font-semibold">Nom et prénom</span>
                                <input type="text" wire:model="nom" autocomplete="name" maxlength="80"
                                    class="ms-focus mt-1.5 block w-full rounded-xl border bg-ms-fond/60 px-4 py-3 transition focus:bg-white {{ $errors->has('nom') ? 'border-red-400' : 'border-ms-ligne' }}" placeholder="Awa Koné">
                                @error('nom')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                            </label>
                            <label class="block">
                                <span class="text-sm font-semibold">E-mail</span>
                                <input type="email" wire:model="email" autocomplete="email" inputmode="email" maxlength="120"
                                    class="ms-focus mt-1.5 block w-full rounded-xl border bg-ms-fond/60 px-4 py-3 transition focus:bg-white {{ $errors->has('email') ? 'border-red-400' : 'border-ms-ligne' }}" placeholder="awa@exemple.com">
                                @error('email')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                            </label>
                        </div>

                        <label class="block">
                            <span class="text-sm font-semibold">Téléphone <span class="font-normal text-ms-gris">(facultatif, pour être rappelé)</span></span>
                            <input type="tel" wire:model="telephone" autocomplete="tel" inputmode="tel"
                                class="ms-focus mt-1.5 block w-full rounded-xl border bg-ms-fond/60 px-4 py-3 transition focus:bg-white sm:max-w-xs {{ $errors->has('telephone') ? 'border-red-400' : 'border-ms-ligne' }}" placeholder="07 00 00 00 00">
                            @error('telephone')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                        </label>

                        <label class="block" x-data="{ n: 0 }">
                            <span class="flex items-baseline justify-between text-sm font-semibold">
                                Message
                                <span class="text-xs font-normal text-ms-gris" x-text="n + ' / 1500'"></span>
                            </span>
                            <textarea wire:model="message" rows="6" maxlength="1500" x-on:input="n = $event.target.value.length"
                                class="ms-focus mt-1.5 block w-full rounded-xl border bg-ms-fond/60 px-4 py-3 transition focus:bg-white {{ $errors->has('message') ? 'border-red-400' : 'border-ms-ligne' }}"
                                placeholder="{{ [
                                    'tournoi' => 'Ex. : nous souhaitons organiser un tournoi de 16 équipes à Toumodi en mars…',
                                    'documents' => 'Ex. : nous avons besoin d’un règlement et des fiches d’inscription pour notre tournoi…',
                                    'partenariat' => 'Ex. : notre entreprise souhaite sponsoriser une compétition ou publier une annonce…',
                                    'inscription' => 'Ex. : nom de l’équipe, ville, tournoi visé…',
                                    'presse' => 'Ex. : un résultat, un événement ou une information sportive à partager…',
                                ][$objet] ?? 'Votre message…' }}"></textarea>
                            @error('message')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                        </label>

                        @error('envoi')<p class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ $message }}</p>@enderror

                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-xs text-ms-gris">Vos coordonnées servent uniquement à vous répondre.</p>
                            <button type="submit" class="ms-focus inline-flex items-center justify-center gap-2 rounded-full bg-ms-bleu px-7 py-3.5 font-bold text-white transition hover:bg-ms-navy disabled:opacity-60"
                                wire:loading.attr="disabled" wire:target="envoyer">
                                <span wire:loading.remove wire:target="envoyer">Envoyer le message</span>
                                <span wire:loading wire:target="envoyer">Envoi en cours…</span>
                            </button>
                        </div>
                    </form>
                @endif
            </section>
        </div>
    </div>
</div>
