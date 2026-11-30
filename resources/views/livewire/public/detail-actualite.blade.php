
<div>

    {{-- ══════════════════════
         Hero article
    ══════════════════════ --}}
    <div class="relative overflow-hidden" style="height: clamp(280px, 45vh, 480px);">
        @if ($actualite->image)
        <img src="{{ asset('storage/' . $actualite->image) }}"
             alt="{{ $actualite->titre }}"
             class="w-full h-full object-cover">
        @else
        <div class="w-full h-full" style="background: linear-gradient(135deg, var(--bleu), var(--navy));"></div>
        @endif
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

                <h1 class="font-display text-2xl sm:text-3xl lg:text-4xl tracking-wide text-white leading-tight">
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

                <div class="mt-6">
                    <x-partage theme="sombre" :titre="$actualite->titre" texte="À lire sur Mondialito Sports" />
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
                    {!! $actualite->contenu_html !!}
                </div>

                @if ($actualite->liste_mots_cles)
                    <div class="mt-8 flex flex-wrap items-center gap-2" aria-label="Sujets de l’article">
                        <span class="text-sm text-ms-gris">Sujets :</span>
                        @foreach ($actualite->liste_mots_cles as $mot)
                            <a href="{{ route('actualites.sujet', \Illuminate\Support\Str::slug($mot)) }}" wire:navigate rel="tag"
                                class="ms-focus rounded-full bg-ms-ciel px-3 py-1 text-sm font-medium text-ms-navy hover:bg-ms-bleu hover:text-white">{{ $mot }}</a>
                        @endforeach
                    </div>
                @endif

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
                    <div class="flex flex-wrap items-center gap-2">
                        <x-partage :titre="$actualite->titre" texte="À lire sur Mondialito Sports" />
                        <a href="{{ route('visuels.actualite', [$actualite->id, 'affiche', 'telecharger' => 1, 'v' => substr(md5((string) $actualite->updated_at), 0, 8)]) }}" class="ms-focus inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-4 text-sm font-semibold text-ms-navy ring-1 ring-ms-ligne hover:bg-ms-fond">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/></svg>
                            Télécharger le visuel
                        </a>
                    </div>
                </div>
            </article>


            {{-- Sidebar · Autres actualités --}}
            <aside class="lg:col-span-1">
                <div class="sticky top-20">
                    <h2 class="font-display text-xl tracking-wide mb-5" style="color: var(--navy);">
                        À lire aussi
                    </h2>

                    <div class="space-y-4">
                        @foreach($autresActualites as $autre)
                        <a wire:navigate href="{{ route('actualites.show', $autre->slug) }}"
                           class="group flex gap-3 p-3 rounded-xl border border-gray-100 hover:border-blue-100 hover:bg-blue-50/30 transition-all">
                            <div class="w-16 h-16 rounded-lg overflow-hidden flex-shrink-0">
                                @if ($autre->image)
                                <img src="{{ asset('storage/' . $autre->image) }}" alt="" loading="lazy"
                                     class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110">
                                @else
                                <div class="size-full bg-ms-ciel"></div>
                                @endif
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

                    <div class="mt-8">
                        <livewire:public.fenetre-tournoi format="compact" />
                    </div>
                    <x-ms.annonces emplacement="actualites" format="colonne" class="mt-8" />
                </div>
            </aside>

        </div>
    </div>

</div>