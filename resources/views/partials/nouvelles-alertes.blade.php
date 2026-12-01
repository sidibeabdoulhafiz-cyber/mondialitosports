{{-- Nouvelles alertes : affichées à l'ouverture du site et dès que l'appareil retrouve Internet (événement « online »). --}}
<div x-data="nouvellesAlertes(@js(route('alertes.recentes')), @js(auth()->check() ? route('alertes.vues') : null))" x-cloak @ms-verifier-alertes.window="verifier()">
    <section x-show="liste.length" x-transition.opacity role="status" aria-live="polite" aria-label="Nouvelles alertes"
        class="fixed inset-x-3 bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-[60] mx-auto max-w-md rounded-3xl bg-ms-navy p-4 text-white shadow-2xl ring-1 ring-white/15 md:bottom-6 md:left-auto md:right-6 md:mx-0">
        <div class="flex items-center justify-between gap-3">
            <p class="flex items-center gap-2 font-bold">
                <svg class="size-5 text-ms-jaune" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                <span x-text="liste.length > 1 ? liste.length + ' nouvelles alertes' : 'Nouvelle alerte'"></span>
            </p>
            <button type="button" @click="fermer()" class="ms-focus grid size-11 place-items-center rounded-full hover:bg-white/10" aria-label="Fermer les alertes">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
        <ul class="mt-2 max-h-60 space-y-1 overflow-y-auto">
            <template x-for="a in liste.slice(0, 5)" :key="a.id">
                <li><a :href="a.url" @click="fermer()" class="block rounded-2xl px-3 py-2 hover:bg-white/10">
                    <span class="block text-sm font-semibold" x-text="a.titre"></span>
                    <span class="block text-xs text-white/70" x-text="a.corps"></span>
                </a></li>
            </template>
        </ul>
        <a href="{{ route('alertes') }}" @click="fermer()" class="mt-2 inline-block text-sm font-semibold text-ms-jaune underline underline-offset-4">Toutes les alertes</a>
    </section>
</div>
