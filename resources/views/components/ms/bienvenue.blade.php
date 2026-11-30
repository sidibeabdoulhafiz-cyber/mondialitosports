{{-- Message « Merci et bienvenue » affiché une fois, juste après la confirmation du compte, quelle que soit la page d'arrivée. --}}
@if (session('bienvenue'))
    <div x-data="{ ouvert: true }" x-show="ouvert" x-transition.opacity role="status"
        class="mx-auto mb-0 mt-4 flex max-w-6xl items-start gap-3 rounded-3xl bg-ms-jaune px-4 py-4 text-ms-navy shadow-sm ring-1 ring-ms-navy/10 sm:items-center sm:px-5">
        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-ms-navy text-ms-jaune" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m5 12 5 5L20 7"/></svg>
        </span>
        <p class="min-w-0 flex-1 text-base font-bold">{{ session('bienvenue') }} <span class="block text-sm font-medium">Vous pouvez maintenant acheter vos billets, voter et suivre vos tournois.
            @unless (request()->routeIs('compte.demarrer'))<a href="{{ route('compte.demarrer') }}" wire:navigate class="underline underline-offset-2">Être guidé pas à pas</a>@endunless</span></p>
        <button type="button" x-on:click="ouvert = false" class="ms-focus grid size-9 shrink-0 place-items-center rounded-full hover:bg-ms-navy/10" aria-label="Fermer le message">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>
@endif
