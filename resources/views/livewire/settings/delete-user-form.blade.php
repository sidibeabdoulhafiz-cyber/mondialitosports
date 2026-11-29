<section class="mt-8 rounded-3xl bg-white p-5 ring-1 ring-red-200 sm:p-6" aria-labelledby="t-supprimer" x-data="{ ouvert: @js($errors->isNotEmpty()) }">
    <h2 id="t-supprimer" class="font-bold text-ms-direct">Supprimer mon compte</h2>
    <p class="mt-1 text-sm text-ms-gris">Votre compte et vos informations personnelles seront effacés. Les billets non utilisés ne pourront plus être affichés.</p>
    <button type="button" x-show="!ouvert" x-on:click="ouvert = true; $nextTick(() => $refs.mdp.focus())"
        class="ms-focus mt-4 min-h-11 rounded-full px-5 text-sm font-bold text-ms-direct ring-1 ring-red-300 hover:bg-red-50">Supprimer mon compte</button>
    <form x-show="ouvert" x-cloak wire:submit="deleteUser" class="mt-4 space-y-3 rounded-2xl bg-red-50 p-4">
        <label for="mdp-suppression" class="text-sm font-semibold text-red-900">Confirmez avec votre mot de passe</label>
        <input id="mdp-suppression" x-ref="mdp" type="password" wire:model="password" autocomplete="current-password"
            class="block min-h-12 w-full rounded-2xl border border-red-200 bg-white px-4 text-base focus:border-ms-direct focus:outline-none focus:ring-4 focus:ring-red-200">
        @error('password')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
        <div class="flex flex-wrap gap-2">
            <button type="submit" wire:loading.attr="disabled" class="ms-focus min-h-11 rounded-full bg-ms-direct px-5 text-sm font-bold text-white disabled:opacity-60">Supprimer définitivement</button>
            <button type="button" x-on:click="ouvert = false" class="ms-focus min-h-11 rounded-full bg-white px-5 text-sm font-semibold ring-1 ring-ms-ligne">Annuler</button>
        </div>
    </form>
</section>
