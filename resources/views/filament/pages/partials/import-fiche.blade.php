{{--
    Import d'une « fiche tournoi » (texte) : coller ou déposer, analyser (rien n'est enregistré), relire l'aperçu, importer.
    Variables Livewire : $fiche, $analyse ; $t = édition ouverte (import qui la complète) ou null (nouvelle édition).
--}}
@php
    $a = $analyse;
    $erreurs = $a['erreurs'] ?? [];
    $avert = $a['avertissements'] ?? [];
    $manque = $a['manque'] ?? [];
    $pret = $a && ! $erreurs && ($t || ! $manque);
    $cible = $t?->nom ?? ($a['tournoi']['nom'] ?? null);
    $libelleMois = fn (?string $d) => $d ? \Illuminate\Support\Carbon::parse($d)->translatedFormat('j M Y') : null;
    $prompt = \App\Services\FicheTournoi::prompt();
@endphp

<div x-data="{
        copie: false, survol: false,
        allerLigne(n) {
            const ta = $refs.fiche, l = ta.value.split('\n');
            if (!n || n > l.length) return;
            const debut = l.slice(0, n - 1).join('\n').length + (n > 1 ? 1 : 0);
            ta.focus();
            ta.setSelectionRange(debut, debut + l[n - 1].length);
            ta.scrollTop = Math.max(0, (n - 6) * parseFloat(getComputedStyle(ta).lineHeight));
            ta.scrollIntoView({ behavior: 'smooth', block: 'center' });
        },
        async deposer(f) {
            if (!f) return;
            if (!/\.(txt|md|text)$/i.test(f.name) && !f.type.startsWith('text/')) { alert('Déposez un fichier texte (.txt).'); return; }
            if (f.size > 300000) { alert('Fichier trop lourd (300 Ko au plus).'); return; }
            $wire.set('fiche', await f.text(), false);
            $wire.analyserFiche();
        },
        async copier() {
            try { await navigator.clipboard.writeText($refs.prompt.value); this.copie = true; setTimeout(() => this.copie = false, 2500); }
            catch (e) { $refs.prompt.classList.remove('hidden'); $refs.prompt.select(); }
        },
    }" class="space-y-6">

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        {{-- Saisie de la fiche --}}
        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-3.5 dark:border-white/5">
                <div>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $t ? 'Compléter « '.$t->nom.' »' : 'Nouvelle édition' }}</h2>
                    <p class="text-xs text-gray-500">Collez la fiche ou glissez le fichier .txt dans la zone.</p>
                </div>
                <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium tabular-nums text-gray-600 dark:bg-white/10 dark:text-gray-300" x-text="((($wire.fiche || '').match(/\n/g) || []).length + 1) + ' lignes'"></span>
            </header>
            <div class="relative" x-on:dragover.prevent="survol = true" x-on:dragleave.prevent="survol = false" x-on:drop.prevent="survol = false; deposer($event.dataTransfer.files[0])">
                <textarea x-ref="fiche" wire:model="fiche" spellcheck="false" aria-label="Fiche tournoi"
                    placeholder="=== TOURNOI ===&#10;Nom : …&#10;Début : 02/08/2025&#10;&#10;=== ÉQUIPES ===&#10;Poule A : Lions, Aigles, Panthères, Éléphants&#10;&#10;=== MATCHS ===&#10;[Poule A]&#10;Lions 2-1 Aigles | 12/08/2025 16:00&#10;    Buts Lions : Koffi Yao 12', Koffi Yao 40'&#10;    Buts Aigles : Traoré Ali 55'"
                    class="block h-[26rem] w-full resize-y border-0 bg-gray-50/60 px-5 py-4 font-mono text-[13px] leading-6 text-gray-900 placeholder:text-gray-400 focus:bg-white focus:ring-0 dark:bg-transparent dark:text-gray-100"></textarea>
                <div x-show="survol" x-transition.opacity x-cloak class="pointer-events-none absolute inset-2 grid place-items-center rounded-xl border-2 border-dashed border-primary-500 bg-primary-50/90 text-sm font-semibold text-primary-700 dark:bg-primary-950/80 dark:text-primary-300">
                    Déposez le fichier .txt ici
                </div>
            </div>
            @error('fiche')<p class="border-t border-danger-100 bg-danger-50 px-5 py-2 text-sm text-danger-700 dark:border-danger-500/20 dark:bg-danger-500/10 dark:text-danger-400">{{ $message }}</p>@enderror
            <footer class="flex flex-wrap items-center gap-2 border-t border-gray-100 px-5 py-3 dark:border-white/5">
                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold text-gray-700 ring-1 ring-gray-950/10 transition hover:bg-gray-50 dark:text-gray-200 dark:ring-white/20 dark:hover:bg-white/5">
                    <x-filament::icon icon="heroicon-m-paper-clip" class="size-4" /> Ouvrir un .txt
                    <input type="file" accept=".txt,.md,text/plain" class="sr-only" x-on:change="deposer($event.target.files[0]); $event.target.value = ''">
                </label>
                <x-filament::button color="gray" size="sm" icon="heroicon-m-sparkles" wire:click="exempleFiche" outlined>Essayer avec l’exemple</x-filament::button>
                <span class="flex-1"></span>
                <x-filament::button icon="heroicon-m-magnifying-glass" wire:click="analyserFiche" wire:target="analyserFiche,fiche" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="analyserFiche">Analyser la fiche</span>
                    <span wire:loading wire:target="analyserFiche">Analyse…</span>
                </x-filament::button>
            </footer>
        </section>

        {{-- Mode d'emploi --}}
        <aside class="space-y-4">
            <div class="rounded-2xl bg-[#000A67] p-5 text-white shadow-sm">
                <p class="ms-titre text-xl">En 3 étapes</p>
                <ol class="mt-4 space-y-4 text-sm">
                    <li class="flex gap-3">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-[#FEF503] text-xs font-bold text-[#000A67]">1</span>
                        <span>Copiez le <strong>prompt</strong> et donnez-le à une IA (ChatGPT, Gemini, Claude…) avec les photos des affiches et des résultats.
                            <span class="mt-2 flex flex-wrap gap-2">
                                <button type="button" x-on:click="copier()" class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-xs font-bold text-[#000A67] transition hover:bg-[#FEF503]">
                                    <x-filament::icon icon="heroicon-m-clipboard-document" class="size-4" x-show="!copie" />
                                    <x-filament::icon icon="heroicon-m-check" class="size-4" x-show="copie" x-cloak />
                                    <span x-text="copie ? 'Prompt copié' : 'Copier le prompt'"></span>
                                </button>
                                <a href="{{ route('admin.fiche.prompt') }}" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-white/90 ring-1 ring-white/30 transition hover:bg-white/10">
                                    <x-filament::icon icon="heroicon-m-arrow-down-tray" class="size-4" /> .txt
                                </a>
                            </span>
                        </span>
                    </li>
                    <li class="flex gap-3">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-[#FEF503] text-xs font-bold text-[#000A67]">2</span>
                        <span>L’IA vous <strong>pose ses questions</strong> sur ce qui manque (scores, buteurs, dates) : répondez, puis elle écrit la fiche.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-[#FEF503] text-xs font-bold text-[#000A67]">3</span>
                        <span>Collez la fiche ici, <strong>analysez</strong>, vérifiez l’aperçu et importez.</span>
                    </li>
                </ol>
            </div>
            <div class="rounded-2xl bg-white p-5 text-sm shadow-sm ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                <p class="font-semibold text-gray-950 dark:text-white">Sans IA ?</p>
                <p class="mt-1 text-gray-600 dark:text-gray-300">Remplissez le modèle dans le Bloc-notes : il est commenté ligne par ligne.</p>
                <a href="{{ route('admin.fiche.modele') }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-primary-600 hover:underline dark:text-primary-400">
                    <x-filament::icon icon="heroicon-m-arrow-down-tray" class="size-4" /> Télécharger le modèle (.txt)
                </a>
                @if ($t)
                    <a href="{{ route('admin.fiche.export', $t->id) }}" class="mt-2 flex items-center gap-1.5 text-sm font-semibold text-primary-600 hover:underline dark:text-primary-400">
                        <x-filament::icon icon="heroicon-m-document-arrow-down" class="size-4" /> Fiche actuelle de cette édition
                    </a>
                @endif
                <p class="mt-3 border-t border-gray-100 pt-3 text-xs text-gray-500 dark:border-white/5">Rien n’est enregistré avant « Importer ». Réimporter la même fiche met à jour sans créer de doublon.</p>
            </div>
            <textarea x-ref="prompt" readonly class="hidden h-40 w-full rounded-lg font-mono text-xs" aria-label="Prompt pour l’IA">{{ $prompt }}</textarea>
        </aside>
    </div>

    {{-- Aperçu de l'analyse --}}
    @if ($a)
        <section class="space-y-5" wire:key="apercu-{{ md5(json_encode($a['stats'])) }}" x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })">
            {{-- Bandeau d'état + action --}}
            <div @class(['flex flex-wrap items-center gap-4 rounded-2xl p-5 ring-1',
                'bg-success-50 ring-success-600/20 dark:bg-success-500/10' => $pret,
                'bg-danger-50 ring-danger-600/20 dark:bg-danger-500/10' => ! $pret])>
                <span @class(['grid size-11 shrink-0 place-items-center rounded-full', 'bg-success-600 text-white' => $pret, 'bg-danger-600 text-white' => ! $pret])>
                    <x-filament::icon :icon="$pret ? 'heroicon-m-check' : 'heroicon-m-x-mark'" class="size-6" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-base font-bold text-gray-950 dark:text-white">
                        @if ($pret) Fiche prête à importer
                        @elseif ($erreurs) {{ count($erreurs) }} erreur(s) à corriger dans la fiche
                        @else Il manque {{ collect($manque)->map(fn ($m) => ['nom' => 'le nom du tournoi', 'date_debut' => 'la date de début'][$m])->implode(' et ') }}
                        @endif
                    </p>
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        @if ($pret)
                            {{ $t ? 'Les informations de la fiche complètent « '.$t->nom.' ».' : 'Une nouvelle édition « '.$cible.' » sera créée en brouillon (invisible jusqu’à sa publication).' }}
                        @else
                            Cliquez sur un numéro de ligne pour l’atteindre dans la fiche, corrigez, puis analysez à nouveau.
                        @endif
                    </p>
                </div>
                <x-filament::button size="lg" :color="$pret ? 'success' : 'gray'" icon="heroicon-m-arrow-down-on-square" wire:click="importerFiche" :disabled="! $pret"
                    wire:loading.attr="disabled" wire:target="importerFiche">
                    <span wire:loading.remove wire:target="importerFiche">{{ $t ? 'Mettre à jour l’édition' : 'Créer l’édition' }}</span>
                    <span wire:loading wire:target="importerFiche">Import en cours…</span>
                </x-filament::button>
            </div>

            @if ($a['doublon'] ?? null)
                <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-warning-50 p-4 text-sm ring-1 ring-warning-600/20 dark:bg-warning-500/10">
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" class="size-6 shrink-0 text-warning-600" />
                    <p class="min-w-0 flex-1 text-warning-800 dark:text-warning-300">L’édition « <strong>{{ $a['doublon']['nom'] }}</strong> »{{ $a['doublon']['numero_edition'] ? ' ('.$a['doublon']['numero_edition'].'e)' : '' }} existe déjà. La mettre à jour évite un doublon.</p>
                    <x-filament::button size="sm" color="warning" icon="heroicon-m-arrow-path" wire:click="importerDansExistante">Mettre à jour celle-ci</x-filament::button>
                </div>
            @endif

            @if ($s_ac = $a['stats']['aCompleter'] ?? 0)
                <label class="flex cursor-pointer items-start gap-3 rounded-2xl bg-white p-4 text-sm ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                    <input type="checkbox" wire:model="inconnus" class="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-600">
                    <span><strong class="text-gray-950 dark:text-white">Buteurs inconnus → « Joueur 1 » de chaque équipe</strong>
                        <span class="block text-gray-600 dark:text-gray-300">{{ $s_ac }} match(s) ont des buts sans buteur. Ils seront attribués au joueur « Joueur 1 » de leur équipe : classements complets dès l’import, « Buteur inconnu » sur le site, régularisation plus tard.</span></span>
                </label>
            @endif

            {{-- Chiffres --}}
            @php $s = $a['stats']; @endphp
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
                @foreach ([['Poules', $s['poules'], 'heroicon-o-squares-2x2', null], ['Équipes', $s['equipes'], 'heroicon-o-user-group', null], ['Joueurs', $s['joueurs'], 'heroicon-o-identification', null],
                    ['Matchs', $s['matchs'], 'heroicon-o-calendar-days', $s['sansScore'] ? $s['sansScore'].' sans score' : null], ['Buts avec buteur', $s['buts'], 'heroicon-o-trophy', null],
                    ['Buteurs à compléter', $s['aCompleter'], 'heroicon-o-user-plus', $s['aCompleter'] ? 'match(s)' : 'aucun']] as [$l, $v, $i, $sous])
                    <div @class(['rounded-2xl bg-white p-4 ring-1 dark:bg-white/5', 'ring-warning-500/40' => $l === 'Buteurs à compléter' && $v, 'ring-gray-950/5 dark:ring-white/10' => ! ($l === 'Buteurs à compléter' && $v)])>
                        <dt class="flex items-center gap-1.5 text-xs font-medium text-gray-500"><x-filament::icon :icon="$i" class="size-4" />{{ $l }}</dt>
                        <dd class="mt-1 flex items-baseline gap-1.5"><span @class(['text-2xl font-bold tabular-nums', 'text-warning-600' => $l === 'Buteurs à compléter' && $v, 'text-gray-950 dark:text-white' => ! ($l === 'Buteurs à compléter' && $v)])>{{ $v }}</span>@if ($sous)<span class="text-xs text-gray-500">{{ $sous }}</span>@endif</dd>
                    </div>
                @endforeach
            </dl>

            {{-- Erreurs, avertissements, questions --}}
            @if ($erreurs || $avert || $a['questions'])
                <div class="grid gap-4 lg:grid-cols-3">
                    @foreach ([['Erreurs (bloquent l’import)', $erreurs, 'danger', 'heroicon-o-x-circle'], ['Avertissements', $avert, 'warning', 'heroicon-o-exclamation-triangle'], ['À vérifier (questions de la fiche)', $a['questions'], 'info', 'heroicon-o-question-mark-circle']] as [$titre, $liste, $c, $icone])
                        @if ($liste)
                            <div @class(['rounded-2xl p-4 ring-1',
                                'bg-danger-50/70 ring-danger-600/15 dark:bg-danger-500/5' => $c === 'danger',
                                'bg-warning-50/70 ring-warning-600/15 dark:bg-warning-500/5' => $c === 'warning',
                                'bg-sky-50/70 ring-sky-600/15 dark:bg-sky-500/5' => $c === 'info'])>
                                <p @class(['flex items-center gap-2 text-sm font-bold', 'text-danger-700 dark:text-danger-400' => $c === 'danger', 'text-warning-700 dark:text-warning-400' => $c === 'warning', 'text-sky-700 dark:text-sky-400' => $c === 'info'])>
                                    <x-filament::icon :icon="$icone" class="size-5" /> {{ $titre }} <span class="ms-auto rounded-full bg-white/70 px-2 text-xs dark:bg-white/10">{{ count($liste) }}</span>
                                </p>
                                <ul class="mt-3 max-h-64 space-y-1.5 overflow-y-auto text-sm text-gray-700 dark:text-gray-200">
                                    @foreach ($liste as $ligne => $message)
                                        <li class="flex gap-2">
                                            @if ($c !== 'info' && $ligne > 0)
                                                <button type="button" x-on:click="allerLigne({{ $ligne }})" class="h-fit shrink-0 rounded-md bg-white px-1.5 py-0.5 font-mono text-[11px] font-bold text-gray-700 ring-1 ring-gray-950/10 hover:ring-primary-500 dark:bg-white/10 dark:text-gray-200" title="Aller à la ligne {{ $ligne }}">L{{ $ligne }}</button>
                                            @else
                                                <span class="mt-2 size-1.5 shrink-0 rounded-full bg-current opacity-40"></span>
                                            @endif
                                            <span>{{ $message }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

            {{-- Ce qui a été compris --}}
            <div class="grid gap-4 xl:grid-cols-[20rem_minmax(0,1fr)]">
                <div class="space-y-4">
                    <div class="rounded-2xl bg-white p-5 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                        <p class="text-xs font-bold uppercase tracking-wide text-gray-500">Tournoi</p>
                        <p class="ms-titre mt-1 text-xl text-gray-950 dark:text-white">{{ $a['tournoi']['nom'] ?? ($t?->nom ?? '—') }}</p>
                        <dl class="mt-3 space-y-1.5 text-sm">
                            @foreach (['Édition' => isset($a['tournoi']['numero_edition']) ? $a['tournoi']['numero_edition'].'e' : null, 'Organisateur' => $a['tournoi']['organisateur'] ?? null,
                                'Ville' => $a['tournoi']['ville'] ?? null, 'Dates' => collect([$libelleMois($a['tournoi']['date_debut'] ?? null), $libelleMois($a['tournoi']['date_fin'] ?? null)])->filter()->implode(' → ') ?: null,
                                'Format' => isset($a['tournoi']['format_competition']) ? ($a['tournoi']['format_competition'] === 'elimination' ? 'Élimination directe' : 'Poules puis phase finale') : null,
                                'Qualifiés / poule' => $a['tournoi']['nbr_equipe_qualifie_poule'] ?? null] as $l => $v)
                                <div class="flex justify-between gap-3"><dt class="text-gray-500">{{ $l }}</dt><dd class="text-right font-medium text-gray-950 dark:text-white">{{ $v ?? '—' }}</dd></div>
                            @endforeach
                        </dl>
                    </div>
                    @foreach ($a['poules'] as $poule => $equipes)
                        <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                            <p class="flex items-center justify-between bg-[#000A67] px-4 py-2 text-white"><span class="ms-titre text-lg">{{ $poule }}</span><span class="text-xs text-white/70">{{ count($equipes) }} équipes</span></p>
                            <p class="flex flex-wrap gap-1.5 p-3">
                                @foreach ($equipes as $e)<span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-800 dark:bg-white/10 dark:text-gray-100">{{ $e }}</span>@endforeach
                            </p>
                        </div>
                    @endforeach
                    @if ($a['sansPoule'])
                        <p class="text-sm text-gray-500">Directement en phase finale : {{ implode(', ', $a['sansPoule']) }}</p>
                    @endif
                </div>

                <div class="space-y-4">
                    @forelse ($a['blocs'] as $b)
                        <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                            <p class="flex items-center justify-between gap-2 border-b border-gray-100 px-4 py-2.5 dark:border-white/5">
                                <span class="font-semibold text-gray-950 dark:text-white">{{ $b['titre'] }}</span>
                                <span class="text-xs text-gray-500">{{ count($b['matchs']) }} match(s)</span>
                            </p>
                            <ul class="divide-y divide-gray-100 dark:divide-white/5">
                                @foreach ($b['matchs'] as $x)
                                    @php
                                        $connu = $x['sd'] !== null;
                                        $nbButs = count($x['buts'] ?? []);
                                        $total = $connu && ! $x['forfait'] ? $x['sd'] + $x['se'] : 0;
                                        $enErreur = isset($erreurs[$x['ligne']]);
                                    @endphp
                                    <li @class(['grid grid-cols-[3rem_minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-x-3 gap-y-1 px-4 py-2.5 text-sm sm:grid-cols-[3rem_minmax(0,1fr)_auto_minmax(0,1fr)_9rem_8rem]', 'bg-danger-50/60 dark:bg-danger-500/5' => $enErreur])>
                                        <button type="button" x-on:click="allerLigne({{ $x['ligne'] }})" class="font-mono text-[11px] text-gray-400 hover:text-primary-600" title="Aller à la ligne">L{{ $x['ligne'] }}</button>
                                        <span class="truncate text-right font-semibold text-gray-950 dark:text-white">{{ $x['a'] }}</span>
                                        <span @class(['rounded-md px-2 py-0.5 text-center font-bold tabular-nums', 'bg-[#000A67] text-white' => $connu, 'bg-gray-100 text-gray-500 dark:bg-white/10' => ! $connu])>
                                            {{ $connu ? $x['sd'].' - '.$x['se'] : '? - ?' }}
                                        </span>
                                        <span class="truncate font-semibold text-gray-950 dark:text-white">{{ $x['b'] }}</span>
                                        <span class="col-span-2 text-xs text-gray-500 sm:col-span-1">
                                            {{ $x['date'] ? \Illuminate\Support\Carbon::parse($x['date'])->translatedFormat(strlen($x['date']) > 10 ? 'j M · H\hi' : 'j M Y') : 'sans date' }}
                                            @if ($x['td'] !== null)<span class="block font-semibold text-gray-700 dark:text-gray-300">tab {{ $x['td'] }}-{{ $x['te'] }}</span>@endif
                                            @if ($x['forfait'])<span class="block font-semibold text-danger-600">forfait</span>@endif
                                        </span>
                                        <span class="col-span-2 sm:col-span-1 sm:text-right">
                                            @if ($total)
                                                <span @class(['inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset',
                                                    'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-500/10 dark:text-success-400' => $nbButs >= $total,
                                                    'bg-warning-50 text-warning-700 ring-warning-600/20 dark:bg-warning-500/10 dark:text-warning-400' => $nbButs < $total])
                                                    title="{{ collect($x['buts'] ?? [])->map(fn ($v) => $v['joueur'].($v['minute'] ? ' '.$v['minute']."'" : '').($v['type'] !== 'normal' ? ' ('.$v['type'].')' : ''))->implode(', ') }}">
                                                    Buteurs {{ min($nbButs, $total) }}/{{ $total }}
                                                </span>
                                            @elseif ($connu && ! $x['forfait'])
                                                <span class="text-[11px] text-gray-400">0-0</span>
                                            @endif
                                            @if (count($x['cartons'] ?? []))<span class="ms-1 inline-flex items-center gap-0.5 text-[11px] text-gray-500" title="Cartons"><span class="inline-block h-3 w-2 rounded-[2px] bg-yellow-400"></span>{{ count($x['cartons']) }}</span>@endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @empty
                        <div class="rounded-2xl border-2 border-dashed border-gray-200 p-8 text-center text-sm text-gray-500 dark:border-white/10">Aucun match dans la fiche (section === MATCHS ===).</div>
                    @endforelse
                </div>
            </div>
        </section>
    @endif
</div>
