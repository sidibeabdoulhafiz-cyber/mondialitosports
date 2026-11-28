
<div>

    {{-- ══════════════════════
         Header de page
    ══════════════════════ --}}
    <div class="py-12" style="background: var(--navy);">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if ($libelleSujet)
                <nav class="mb-2 text-sm text-white/70" aria-label="Fil d’Ariane"><a href="{{ route('actualites') }}" wire:navigate class="hover:text-white">Actualités</a> / Sujet</nav>
                <h1 class="font-display text-3xl sm:text-4xl tracking-wide text-white">{{ $libelleSujet }}</h1>
                <p class="mt-2 text-white/75">{{ $actualites->total() }} article{{ $actualites->total() > 1 ? 's' : '' }} sur ce sujet</p>
            @else
                <h1 class="font-display text-3xl sm:text-4xl tracking-wide text-white">Actualités</h1>
                <p class="mt-2 text-white/75">Résultats, annonces et temps forts du football à Toumodi.</p>
            @endif
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        {{-- ══════════════════════
             Barre de filtres
        ══════════════════════ --}}
        <div class="flex flex-col sm:flex-row gap-4 mb-10">

            {{-- Recherche --}}
            <div class="relative flex-1">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
                     fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                </svg>
                <input
                    type="text"
                    wire:model.live.debounce.400ms="recherche"
                    placeholder="Rechercher un article…"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 transition-all"
                    style="focus-ring-color: var(--bleu);"
                >
            </div>

            {{-- Filtre catégorie --}}
            @if($categories->isNotEmpty())
            <div class="flex flex-wrap gap-2 items-center">
                <button
                    wire:click="$set('categorie', '')"
                    class="px-3 py-2 rounded-lg text-xs font-semibold tracking-wide uppercase transition-all
                           {{ $categorie === '' ? 'text-white shadow' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                    @if($categorie === '') style="background: var(--navy);" @endif
                >
                    Tous
                </button>
                @foreach($categories as $cat)
                <button
                    wire:click="$set('categorie', {{ \Illuminate\Support\Js::from($cat) }})"
                    class="px-3 py-2 rounded-lg text-xs font-semibold tracking-wide uppercase transition-all
                           {{ $categorie === $cat ? 'text-white shadow' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                    @if($categorie === $cat) style="background: var(--navy);" @endif
                >
                    {{ $cat }}
                </button>
                @endforeach
            </div>
            @endif
        </div>


        {{-- ══════════════════════
             Grille d'articles
        ══════════════════════ --}}
        <div wire:loading.class="opacity-50 transition-opacity">

            @if($actualites->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($actualites as $actu)
                <a wire:navigate href="{{ route('actualites.show', $actu->slug) }}"
                   class="group bg-white rounded-2xl overflow-hidden border border-gray-100 hover:shadow-md transition-all flex flex-col">

                    {{-- Image --}}
                    <div class="relative overflow-hidden h-52">
                        @if ($actu->image)
                        <img src="{{ asset('storage/' . $actu->image) }}" alt="" loading="lazy"
                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                        @else
                        <div class="grid size-full place-items-center bg-ms-ciel"><img src="{{ asset('images/logo-noir.png') }}" alt="" class="w-1/3 opacity-20"></div>
                        @endif
                        @if($actu->categorie)
                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[10px] font-bold tracking-widest uppercase"
                              style="background: var(--jaune); color: var(--navy);">
                            {{ $actu->categorie }}
                        </span>
                        @endif
                    </div>

                    {{-- Corps --}}
                    <div class="p-5 flex-1 flex flex-col">
                        <p class="text-xs text-gray-400 mb-2">
                            {{ $actu->published_at?->translatedFormat('d F Y') }}
                        </p>
                        <h2 class="font-semibold text-gray-900 leading-snug mb-2 line-clamp-2 group-hover:text-blue-700 transition-colors flex-1">
                            {{ $actu->titre }}
                        </h2>
                        @if($actu->extrait)
                        <p class="text-sm text-gray-500 line-clamp-2 leading-relaxed">{{ $actu->extrait }}</p>
                        @endif

                        <div class="mt-4 flex items-center gap-1.5 text-xs font-semibold transition-all group-hover:gap-2.5"
                             style="color: var(--bleu);">
                            Lire la suite
                            <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path d="M5 12h14M12 5l7 7-7 7"/>
                            </svg>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>

            {{-- Pagination --}}
            <div class="mt-12">
                {{ $actualites->links() }}
            </div>

            @else
            {{-- État vide --}}
            <div class="py-20 text-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4"
                     style="background: #F7F8FA;">
                    <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2z"/>
                    </svg>
                </div>
                <p class="text-gray-500 font-medium">Aucun article trouvé</p>
                <p class="text-gray-400 text-sm mt-1">Modifiez vos critères de recherche.</p>
                @if($recherche || $categorie)
                <button wire:click="$set('recherche', ''); $set('categorie', '')"
                        class="mt-4 text-sm font-medium transition-colors"
                        style="color: var(--bleu);">
                    Réinitialiser les filtres
                </button>
                @endif
            </div>
            @endif

        </div>
        <x-ms.annonces emplacement="actualites" class="!pb-0" />
</div>
</div>