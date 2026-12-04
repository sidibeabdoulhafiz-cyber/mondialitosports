{{--
    Éditions passées : lecture d'une affiche (image) ou d'un PDF de programme / résultats.
    Le texte est lu dans le navigateur (OCR Tesseract, texte des PDF par pdf.js), puis traduit en lignes
    de saisie rapide par le serveur (LectureProgramme), que l'administrateur relit avant d'enregistrer.
--}}
@php
    $ia = \App\Services\LectureAffiche::iaDisponible();
    $module = rescue(fn () => \Illuminate\Support\Facades\Vite::asset('resources/js/recu-wave.js'), null, false);
@endphp
@if ($module)
<div x-data="{
        etat: 'vide', progres: 0, nom: '', apercu: null,
        async choisir(e) {
            const f = e.target.files?.[0];
            if (!f) return;
            this.nom = f.name;
            if (this.apercu) URL.revokeObjectURL(this.apercu);
            this.apercu = f.type.startsWith('image/') ? URL.createObjectURL(f) : null;
            this.etat = 'lecture'; this.progres = 0;
            try {
                const { lireDocument } = await import(@js($module));
                const texte = await lireDocument(f, (p) => { this.progres = p; }, ['min', 'inv']);
                const image = @js($ia) && this.apercu ? await this.reduire() : null;
                this.etat = 'analyse';
                const ok = await $wire.lireProgramme(texte, image);
                this.etat = ok ? 'lu' : 'echec';
            } catch (err) { console.error(err); this.etat = 'echec'; }
        },
        reduire() {
            return new Promise((ok) => {
                const img = new Image();
                img.onload = () => {
                    const r = Math.min(1, 1600 / Math.max(img.width, img.height));
                    const c = document.createElement('canvas');
                    c.width = Math.round(img.width * r); c.height = Math.round(img.height * r);
                    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                    ok(c.toDataURL('image/jpeg', 0.85));
                };
                img.onerror = () => ok(null);
                img.src = this.apercu;
            });
        },
    }" class="space-y-3">
    <label class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-dashed border-primary-300 bg-primary-50/60 px-4 py-8 text-center hover:bg-primary-50 dark:border-primary-500/40 dark:bg-primary-500/5"
        :class="etat === 'lecture' || etat === 'analyse' ? 'pointer-events-none opacity-70' : ''">
        <template x-if="apercu"><img :src="apercu" alt="" class="h-32 w-auto rounded-lg object-contain shadow-sm"></template>
        <svg x-show="!apercu" class="size-10 text-primary-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 16v3h16v-3M12 4v11m0-11-4 4m4-4 4 4"/></svg>
        <span class="text-sm font-semibold text-gray-950 dark:text-white" x-text="nom || 'Choisir une image ou un PDF'"></span>
        <span class="text-xs text-gray-500 dark:text-gray-400">JPG, PNG, WEBP ou PDF (10 pages au plus)</span>
        <input type="file" accept="image/*,application/pdf,.pdf" class="sr-only" x-on:change="choisir($event)">
    </label>
    <div x-show="etat !== 'vide'" x-cloak class="text-sm font-semibold">
        <div x-show="etat === 'lecture'" class="space-y-1.5">
            <p class="text-primary-700 dark:text-primary-300">Lecture du document… <span x-text="progres + ' %'"></span></p>
            <div class="h-1.5 overflow-hidden rounded-full bg-gray-200 dark:bg-white/10"><div class="h-full rounded-full bg-primary-600 transition-all" :style="`width: ${progres}%`"></div></div>
            <p class="text-xs font-normal text-gray-500">La première lecture prend un peu plus de temps (chargement du moteur de lecture).</p>
        </div>
        <p x-show="etat === 'analyse'" class="text-primary-700 dark:text-primary-300">Recherche des poules et des matchs…</p>
        <p x-show="etat === 'echec'" class="text-warning-700 dark:text-warning-400">Document difficile à lire. Essayez une image plus nette, ou la saisie rapide.</p>
    </div>
</div>
@else
<p class="text-sm text-gray-600 dark:text-gray-300">Le module de lecture n’est pas installé sur ce serveur (fichiers « public/build » manquants). Utilisez la saisie rapide.</p>
@endif
