<div x-data="{
        etat: 'attente', progres: 0, apercu: null, erreur: '',
        async lire(e) {
            const f = e.target.files?.[0];
            e.target.value = '';
            if (!f) return;
            const layouts = @js($layouts);
            const codes = Object.keys(layouts);
            if (!codes.length) { this.erreur = 'Imprimez d’abord la fiche à cocher de ce match.'; this.etat = 'erreur'; return; }
            this.etat = 'lecture'; this.erreur = ''; this.progres = 0; this.apercu = null;
            try {
                await import(@js($module));
                const { lireFiche, photoReduite } = window.msLectureFiche;
                // Le QR code dit quelle impression ; sinon la plus récente
                let r = await lireFiche(f, layouts[codes[0]], (p) => this.progres = p);
                if (r.ok && r.code && layouts[r.code] && r.code !== codes[0]) r = await lireFiche(f, layouts[r.code], (p) => this.progres = p);
                if (!r.ok) { this.erreur = r.erreur; this.etat = 'erreur'; return; }
                this.apercu = r.apercu;
                this.etat = 'envoi';
                const blob = await photoReduite(r.photo);
                await new Promise((ok) => $wire.upload('photo', new File([blob], 'fiche.jpg', { type: 'image/jpeg' }), ok, ok));
                await $wire.comparer(r.code, r.valeurs);
                this.etat = 'fini';
            } catch (err) { console.error(err); this.erreur = 'Lecture impossible sur cet appareil. Réessayez avec une photo nette.'; this.etat = 'erreur'; }
        },
    }" class="pb-24">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ms.retour :secours="route('gestion.match', $m)" libelle="Le match" />
        <a href="{{ route('gestion.match.fiche', $m) }}" target="_blank" rel="noopener" class="ms-focus inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-4 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-ms-fond">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2M6 14h12v7H6z"/></svg>
            Fiche à cocher (PDF)
        </a>
    </div>

    <header class="mt-5">
        <p class="text-sm font-semibold text-ms-bleu">{{ $m->tournoi?->nom }}</p>
        <h1 class="ms-titre text-3xl">Vérifier la fiche du match</h1>
        <p class="mt-1 text-ms-gris">{{ $m->equipeDomicile?->nom }} – {{ $m->equipeExterieur?->nom }}@if ($m->score_domicile !== null) · score enregistré <strong class="text-ms-navy">{{ $m->score_domicile }}-{{ $m->score_exterieur }}</strong>@endif</p>
    </header>

    @if ($verifiee)
        <p class="mt-4 flex items-center gap-2 rounded-2xl bg-green-50 px-5 py-3 text-sm font-semibold text-green-900 ring-1 ring-green-200">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
            Fiche vérifiée le {{ $verifiee->verifiee_at->translatedFormat('j F à H\hi') }} : tout concorde.
        </p>
    @endif

    {{-- Trois étapes --}}
    <ol class="mt-6 grid gap-3 sm:grid-cols-3">
        @foreach ([['Imprimez la fiche', 'Une page A4 paysage, avec les joueurs des deux équipes.'], ['Cochez pendant le match', 'Une croix par but, par carton. Rien à écrire.'], ['Photographiez-la', 'Toute la feuille, à plat, les 4 carrés noirs visibles.']] as $i => [$t, $d])
            <li class="rounded-2xl bg-white p-4 ring-1 ring-ms-ligne">
                <span class="grid size-8 place-items-center rounded-full bg-ms-navy text-sm font-bold text-ms-jaune">{{ $i + 1 }}</span>
                <p class="mt-2 font-bold">{{ $t }}</p>
                <p class="text-sm text-ms-gris">{{ $d }}</p>
            </li>
        @endforeach
    </ol>

    {{-- Prise de la photo --}}
    <section class="mt-6 rounded-3xl bg-white p-5 ring-1 ring-ms-ligne">
        @if (! $derniere)
            <p class="text-sm text-ms-gris">Aucune fiche n’a encore été imprimée pour ce match. <a href="{{ route('gestion.match.fiche', $m) }}" target="_blank" rel="noopener" class="ms-lien">Imprimer la fiche à cocher</a>, puis revenez ici après le match.</p>
        @elseif (! $module)
            <p class="text-sm text-ms-gris">Le module de lecture n’est pas installé sur ce serveur (fichiers « public/build » manquants).</p>
        @else
            <label class="flex cursor-pointer flex-col items-center gap-3 rounded-2xl border-2 border-dashed border-ms-bleu/40 bg-ms-ciel/50 px-4 py-10 text-center transition hover:bg-ms-ciel"
                :class="etat === 'lecture' || etat === 'envoi' ? 'pointer-events-none opacity-60' : ''">
                <span class="grid size-14 place-items-center rounded-full bg-ms-bleu text-white shadow-lg shadow-ms-bleu/30">
                    <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4zM12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"/></svg>
                </span>
                <span class="text-lg font-bold">Prendre la photo de la fiche</span>
                <span class="text-sm text-ms-gris">ou choisir une photo déjà prise</span>
                <input type="file" accept="image/*" capture="environment" class="sr-only" x-on:change="lire($event)">
            </label>
            <div x-show="etat === 'lecture' || etat === 'envoi'" x-cloak class="mt-4 space-y-2">
                <p class="text-sm font-semibold text-ms-bleu" x-text="etat === 'lecture' ? 'Lecture des cases… ' + progres + ' %' : 'Comparaison avec le match…'"></p>
                <div class="h-1.5 overflow-hidden rounded-full bg-ms-fond"><div class="h-full rounded-full bg-ms-bleu transition-all" :style="`width:${etat === 'envoi' ? 100 : progres}%`"></div></div>
            </div>
            <p x-show="etat === 'erreur'" x-cloak x-text="erreur" role="alert" class="mt-4 rounded-2xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 ring-1 ring-red-200"></p>
        @endif
    </section>

    {{-- Résultat --}}
    @if ($resultat)
        <section class="mt-6 space-y-4" aria-live="polite">
            @if (isset($resultat['erreur']))
                <p role="alert" class="rounded-2xl bg-red-50 px-5 py-4 text-sm font-semibold text-red-800 ring-1 ring-red-200">{{ $resultat['erreur'] }}</p>
            @elseif ($resultat['conforme'])
                <div class="flex items-center gap-4 rounded-3xl bg-green-600 p-5 text-white">
                    <span class="grid size-12 shrink-0 place-items-center rounded-full bg-white text-green-700"><svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg></span>
                    <div><p class="text-lg font-bold">La fiche concorde avec le match</p><p class="text-sm text-white/85">{{ $resultat['coches'] }} case(s) cochée(s) · score d’après la fiche {{ $resultat['score_fiche'][0] }}-{{ $resultat['score_fiche'][1] }}. Fiche marquée vérifiée.</p></div>
                </div>
            @else
                <div class="rounded-3xl bg-white p-5 ring-1 ring-ms-direct/30">
                    <p class="text-lg font-bold text-ms-direct">{{ count($resultat['ecarts']) }} écart(s) entre la fiche et le match</p>
                    <p class="text-sm text-ms-gris">Score d’après la fiche : {{ $resultat['score_fiche'][0] }}-{{ $resultat['score_fiche'][1] }}. Corrigez le match (ou la fiche), puis reprenez la photo.</p>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($resultat['ecarts'] as $e)
                            <li class="flex gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-ms-direct"></span>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif
    <figure x-show="apercu" x-cloak class="mt-6 overflow-hidden rounded-3xl bg-white ring-1 ring-ms-ligne">
        <img :src="apercu" alt="Fiche redressée : les cases lues comme cochées sont entourées en vert" class="w-full">
        <figcaption class="px-5 py-3 text-xs text-ms-gris">La fiche telle que lue : cases cochées entourées en vert. Si une case est mal lue, cochez plus franchement et reprenez la photo.</figcaption>
    </figure>
</div>
