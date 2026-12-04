{{--
    Création d'un tournoi : l'administrateur dépose l'affiche, le site la lit et pré-remplit le formulaire.
    Le texte est lu dans le navigateur, sans service d'IA : OCR pour les images et les PDF scannés, texte direct
    pour les PDF. Si la clé facultative ANTHROPIC_API_KEY est configurée, l'image réduite est aussi envoyée pour une lecture plus fine.
--}}
@php
    $ia = \App\Services\LectureAffiche::iaDisponible();
    $module = rescue(fn () => \Illuminate\Support\Facades\Vite::asset('resources/js/recu-wave.js'), null, false);
@endphp
@if ($module)
<div x-data="{
        etat: 'vide', progres: 0, apercu: null, nom: '', trouves: [],
        async choisir(e) {
            const f = e.target.files?.[0];
            if (!f) return;
            if (this.apercu) URL.revokeObjectURL(this.apercu);
            this.apercu = f.type.startsWith('image/') ? URL.createObjectURL(f) : null;
            this.nom = f.name;
            this.etat = 'lecture'; this.progres = 0;
            try {
                let image = null;
                if (@js($ia) && this.apercu) image = await this.reduire(f);
                const { lireDocument } = await import(@js($module));
                const texte = await lireDocument(f, (p) => { this.progres = p; }, ['inv', 'min']);
                this.trouves = await $wire.lireAffiche(texte, image);
                this.etat = this.trouves.length ? 'lu' : 'echec';
            } catch (err) { this.etat = 'echec'; }
        },
        reduire(f) {
            return new Promise((ok) => {
                const img = new Image();
                img.onload = () => {
                    const r = Math.min(1, 1400 / Math.max(img.width, img.height));
                    const c = document.createElement('canvas');
                    c.width = Math.round(img.width * r); c.height = Math.round(img.height * r);
                    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                    ok(c.toDataURL('image/jpeg', 0.85));
                };
                img.onerror = () => ok(null);
                img.src = this.apercu;
            });
        },
    }" class="rounded-xl border-2 border-dashed border-primary-300 bg-primary-50/60 p-4 dark:border-primary-500/40 dark:bg-primary-500/5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
        <template x-if="apercu"><img :src="apercu" alt="Affiche choisie" class="h-28 w-auto shrink-0 rounded-lg object-cover shadow-sm"></template>
        <template x-if="!apercu && nom"><span class="flex h-28 w-20 shrink-0 flex-col items-center justify-center rounded-lg bg-white text-xs font-bold text-danger-600 shadow-sm ring-1 ring-gray-950/5">PDF<span class="mt-1 max-w-16 truncate font-normal text-gray-500" x-text="nom"></span></span></template>
        <div class="min-w-0 flex-1">
            <p class="text-base font-semibold text-gray-950 dark:text-white">Gagnez du temps : partez de l’affiche du tournoi</p>
            <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-300">
                Déposez l’affiche (image ou PDF) : le nom, les dates, la ville, les frais, le nombre d’équipes, le parrain et le tirage au sort sont remplis pour vous. Vous vérifiez et complétez le reste.
            </p>
            <p class="mt-2 text-sm font-semibold" x-show="etat !== 'vide'" x-cloak>
                <span x-show="etat === 'lecture'" class="text-primary-700 dark:text-primary-300">Lecture du document… <span x-text="progres + ' %'"></span></span>
                <span x-show="etat === 'lu'" class="text-success-700 dark:text-success-400"><span x-text="trouves.length"></span> information(s) remplie(s). Vérifiez-les ci-dessous.</span>
                <span x-show="etat === 'echec'" class="text-warning-700 dark:text-warning-400">Affiche difficile à lire. Essayez une image plus nette, ou remplissez à la main.</span>
            </p>
        </div>
        <label class="inline-flex shrink-0 cursor-pointer items-center justify-center gap-2 rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-primary-500">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 16v3h16v-3M12 4v11m0-11-4 4m4-4 4 4"/></svg>
            <span x-text="apercu ? 'Lire une autre affiche' : 'Déposer l’affiche'"></span>
            <input type="file" accept="image/*,application/pdf,.pdf" class="sr-only" x-on:change="choisir($event)" :disabled="etat === 'lecture'">
        </label>
    </div>
</div>
@endif
