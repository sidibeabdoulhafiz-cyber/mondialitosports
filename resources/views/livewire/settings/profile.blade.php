@php $u = auth()->user(); @endphp
<div>
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('compte') }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center gap-1.5 rounded-full bg-white px-4 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-ms-fond">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
            Mon espace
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
    <x-espace.entete titre="Mon profil" sous-titre="Ces informations servent à vos billets, à vos paiements et à vous joindre." />
    <x-espace.onglets-compte />

    <form wire:submit="updateProfileInformation" class="space-y-6">
        {{-- Photo --}}
        <section class="rounded-3xl bg-white p-5 ring-1 ring-ms-ligne sm:p-6" aria-labelledby="t-photo">
            <h2 id="t-photo" class="font-bold">Photo de profil</h2>
            <div class="mt-4 flex flex-wrap items-center gap-5">
                @if ($photo && ! $errors->has('photo'))
                    <img src="{{ $photo->temporaryUrl() }}" alt="Aperçu" class="size-24 shrink-0 rounded-full object-cover ring-2 ring-white">
                @else
                    <x-ms.avatar :user="$u" taille="lg" />
                @endif
                <div class="flex flex-wrap gap-2">
                    <label class="ms-focus inline-flex min-h-11 cursor-pointer items-center rounded-full bg-ms-navy px-5 text-sm font-bold text-white hover:bg-ms-bleu">
                        {{ $u->photo ? 'Changer la photo' : 'Ajouter une photo' }}
                        <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp,image/gif,image/avif,image/bmp" class="sr-only">
                    </label>
                    @if ($u->photo && ! $photo)
                        <button type="button" wire:click="retirerPhoto" class="ms-focus min-h-11 rounded-full px-5 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-[#F3F5FC]">Retirer</button>
                    @endif
                </div>
                <p class="w-full text-xs text-ms-gris" wire:loading.remove wire:target="photo">JPG, PNG ou WebP, 3 Mo au plus. Elle s’affiche dans votre espace.</p>
                <p class="w-full text-xs font-semibold text-ms-bleu" wire:loading wire:target="photo">Chargement de l’image…</p>
                @error('photo')<p class="w-full text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
        </section>

        {{-- Coordonnées --}}
        <section class="space-y-5 rounded-3xl bg-white p-5 ring-1 ring-ms-ligne sm:p-6" aria-labelledby="t-infos">
            <h2 id="t-infos" class="font-bold">Coordonnées</h2>
            <x-espace.champ nom="name" libelle="Prénom et nom" autocomplete="name" autocapitalize="words" required />
            <div>
                <x-espace.champ nom="email" libelle="Adresse e-mail" type="email" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" required
                    aide="Si vous la changez, un code de confirmation part à la nouvelle adresse." />
                @if ($this->hasUnverifiedEmail)
                    <p class="mt-2 rounded-2xl bg-ms-ciel px-4 py-3 text-sm">Adresse non confirmée.
                        <a href="{{ route('email.code') }}" class="ms-lien">Saisir mon code</a> ·
                        <button type="button" wire:click="resendVerificationNotification" class="ms-lien">Recevoir un nouveau code</button></p>
                @endif
            </div>
            <x-espace.champ nom="telephone" libelle="Téléphone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07 00 00 00 00" aide="Pour vous joindre le jour du match ou au sujet d’un paiement." />
        </section>

        <div class="flex justify-end">
            <button type="submit" wire:loading.attr="disabled" wire:target="updateProfileInformation, photo"
                class="ms-focus min-h-12 w-full rounded-full bg-ms-bleu px-8 font-bold text-white shadow-lg shadow-ms-bleu/25 hover:bg-ms-navy disabled:opacity-60 sm:w-auto">
                <span wire:loading.remove wire:target="updateProfileInformation">Enregistrer</span>
                <span wire:loading wire:target="updateProfileInformation">Enregistrement…</span>
            </button>
        </div>
    </form>

    {{-- Déconnexion (aussi dans le menu sur ordinateur) --}}
    <section class="mt-8 flex flex-wrap items-center justify-between gap-3 rounded-3xl bg-white p-5 ring-1 ring-ms-ligne sm:p-6" aria-labelledby="t-session">
        <div>
            <h2 id="t-session" class="font-bold">Se déconnecter</h2>
            <p class="text-sm text-ms-gris">Pensez-y sur un téléphone ou un ordinateur partagé.</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="ms-focus min-h-11 rounded-full px-5 text-sm font-bold text-ms-navy ring-1 ring-ms-ligne hover:bg-[#F3F5FC]" data-test="logout-button">Se déconnecter</button>
        </form>
    </section>

    @if ($this->showDeleteUser)
        <livewire:settings.delete-user-form />
    @endif
</div>
