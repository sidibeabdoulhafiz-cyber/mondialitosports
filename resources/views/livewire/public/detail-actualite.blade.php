
<div>

    {{-- ══════════════════════
         Hero article
    ══════════════════════ --}}
    <div class="relative overflow-hidden" style="height: clamp(280px, 45vh, 480px);">
        <img src="{{ asset('storage/' . $actualite->image) }}"
             alt="{{ $actualite->titre }}"
             class="w-full h-full object-cover">
        <div class="absolute inset-0" style="background: linear-gradient(to bottom, rgba(0,10,103,0.3) 0%, rgba(0,10,103,0.88) 100%);"></div>

        <div class="absolute bottom-0 left-0 right-0 pb-8 pt-16">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                {{-- Fil d'Ariane --}}
                <nav class="flex items-center gap-2 text-xs text-slate-300 mb-4">
                    <a wire:navigate href="{{ route('accueil') }}" class="hover:text-white transition-colors">Accueil</a>
                    <span>/</span>
                    <a wire:navigate href="{{ route('actualites') }}" class="hover:text-white transition-colors">Actualités</a>
                    @if($actualite->categorie)
                    <span>/</span>
                    <span style="color: var(--jaune);">{{ $actualite->categorie }}</span>
                    @endif
                </nav>

                <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl tracking-wide text-white leading-tight">
                    {{ $actualite->titre }}
                </h1>

                <div class="flex flex-wrap items-center gap-4 mt-4 text-sm text-slate-300">
                    <span class="flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                        {{ $actualite->published_at?->translatedFormat('d F Y') }}
                    </span>
                    @if($actualite->auteur)
                    <span class="flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                        </svg>
                        {{ $actualite->auteur }}
                    </span>
                    @endif
                </div>
            </div>
        </div>
    </div>


    {{-- ══════════════════════
         Corps de l'article + sidebar
    ══════════════════════ --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">

            {{-- Article --}}
            <article class="lg:col-span-2">
                {{-- Badge catégorie --}}
                @if($actualite->categorie)
                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold tracking-widest uppercase mb-6"
                      style="background: var(--jaune); color: var(--navy);">
                    {{ $actualite->categorie }}
                </span>
                @endif

                {{-- Extrait --}}
                @if($actualite->extrait)
                <p class="text-lg font-medium text-gray-700 leading-relaxed border-l-4 pl-5 mb-8 italic"
                   style="border-color: var(--bleu);">
                    {{ $actualite->extrait }}
                </p>
                @endif

                {{-- Contenu (HTML/Markdown) --}}
                <div class="prose prose-lg max-w-none
                            prose-headings:font-display prose-headings:tracking-wide
                            prose-a:text-blue-700 prose-a:no-underline hover:prose-a:underline
                            prose-img:rounded-xl prose-img:shadow-sm">
                    {!! $actualite->contenu !!}
                </div>

                {{-- Tags / partage --}}
                <div class="mt-12 pt-6 border-t border-gray-100 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <a wire:navigate href="{{ route('actualites') }}"
                       class="inline-flex items-center gap-2 text-sm font-medium transition-all hover:gap-3"
                       style="color: var(--bleu);">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path d="M19 12H5M12 19l-7-7 7-7"/>
                        </svg>
                        Retour aux actualités
                    </a>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-400">Partager :</span>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(request()->url()) }}"
                           target="_blank" rel="noopener"
                           class="w-8 h-8 rounded-full flex items-center justify-center transition-all hover:scale-110 text-white text-sm"
                           style="background: #1877F2;" aria-label="Partager sur Facebook">f</a>
                        <a href="https://twitter.com/intent/tweet?url={{ urlencode(request()->url()) }}&text={{ urlencode($actualite->titre) }}"
                           target="_blank" rel="noopener"
                           class="w-8 h-8 rounded-full flex items-center justify-center transition-all hover:scale-110 text-white text-xs font-bold"
                           style="background: #000000;" aria-label="Partager sur X">𝕏</a>
                    </div>
                </div>
            </article>


            {{-- Sidebar — Autres actualités --}}
            <aside class="lg:col-span-1">
                <div class="sticky top-20">
                    <h2 class="font-display text-xl tracking-wide mb-5" style="color: var(--navy);">
                        À lire aussi
                    </h2>

                    <div class="space-y-4">
                        @foreach($autresActualites as $autre)
                        <a wire:navigate href="{{ route('actualite', $autre->slug) }}"
                           class="group flex gap-3 p-3 rounded-xl border border-gray-100 hover:border-blue-100 hover:bg-blue-50/30 transition-all">
                            <div class="w-16 h-16 rounded-lg overflow-hidden flex-shrink-0">
                                <img src="{{ asset('storage/' . $autre->image) }}"
                                     alt="{{ $autre->titre }}"
                                     class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110">
                            </div>
                            <div class="flex-1 min-w-0">
                                @if($autre->categorie)
                                <span class="text-[10px] font-bold tracking-widest uppercase" style="color: var(--bleu);">
                                    {{ $autre->categorie }}
                                </span>
                                @endif
                                <h3 class="text-sm font-semibold text-gray-800 line-clamp-2 mt-0.5 leading-snug group-hover:text-blue-700 transition-colors">
                                    {{ $autre->titre }}
                                </h3>
                                <p class="text-[11px] text-gray-400 mt-1">
                                    {{ $autre->published_at?->diffForHumans() }}
                                </p>
                            </div>
                        </a>
                        @endforeach
                    </div>

                    {{-- CTA Tournoi --}}
                    <div class="mt-8 rounded-2xl overflow-hidden" style="background: var(--navy);">
                        <div class="p-6">
                            <p class="font-display text-2xl tracking-wide text-white leading-tight mb-2">
                                Rejoignez le Mondialito
                            </p>
                            <p class="text-sm text-slate-300 mb-4">Inscriptions ouvertes pour la 9e édition.</p>
                            <a wire:navigate href="{{ route('tournoi.inscription') }}"
                               class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-bold transition-all hover:scale-105"
                               style="background: var(--jaune); color: var(--navy);">
                                S'inscrire maintenant
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            </aside>

        </div>
    </div>

</div>