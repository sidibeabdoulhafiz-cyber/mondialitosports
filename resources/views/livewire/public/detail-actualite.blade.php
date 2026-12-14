
<div>

    {{-- En-tête de l'article : titre, puis la photo entière (paysage ou portrait), sans texte par-dessus --}}
    <header class="bg-ms-navy text-white">
        <div class="mx-auto max-w-4xl px-4 pb-8 pt-8 sm:px-6 sm:pt-12 lg:px-8">
            <nav class="flex flex-wrap items-center gap-2 text-sm text-white/70" aria-label="Fil d’Ariane">
                <a wire:navigate href="{{ route('accueil') }}" class="hover:text-white">Accueil</a>
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                <a wire:navigate href="{{ route('actualites') }}" class="hover:text-white">Actualités</a>
                @if($actualite->categorie)
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                    <span class="font-semibold text-ms-jaune">{{ $actualite->categorie }}</span>
                @endif
            </nav>

            <h1 class="font-display mt-4 text-3xl leading-[1.05] sm:text-5xl">{{ $actualite->titre }}</h1>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-4">
                <p class="text-white/75">
                    <time datetime="{{ $actualite->published_at?->toDateString() }}">{{ $actualite->published_at?->translatedFormat('j F Y') }}</time>
                    @if($actualite->auteur) · {{ $actualite->auteur }}@endif
                </p>
                <x-partage theme="sombre" :titre="$actualite->titre" texte="À lire sur Mondialito Sports" />
            </div>
        </div>
        @if ($actualite->image)
            <div class="mx-auto max-w-5xl px-0 sm:px-6 lg:px-8">
                <figure class="relative overflow-hidden bg-ms-navy sm:rounded-t-3xl">
                    <img src="{{ asset('storage/' . $actualite->image) }}" alt="" aria-hidden="true"
                        class="absolute inset-0 size-full scale-110 object-cover opacity-50 blur-2xl">
                    <img src="{{ asset('storage/' . $actualite->image) }}" alt="{{ $actualite->titre }}" fetchpriority="high"
                        class="relative mx-auto max-h-[72vh] w-auto max-w-full object-contain">
                </figure>
            </div>
        @endif
    </header>


    {{-- ══════════════════════
         Corps de l'article + sidebar
    ══════════════════════ --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">

            {{-- Article --}}
            <article class="lg:col-span-2">
                @if($actualite->extrait)
                    <p class="mb-8 text-xl font-medium leading-relaxed text-ms-navy">{{ $actualite->extrait }}</p>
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
                                <img src="{{ asset('storage/' . $autre->image) }}" style="object-position: {{ $autre->position_image }}" alt="" loading="lazy"
                                     class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110">
                                @else
                                <div class="size-full bg-ms-ciel"></div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                @if($autre->categorie)
                                <span class="text-[10px] font-bold" style="color: var(--bleu);">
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