<div class="min-h-screen bg-gray-50 p-6 space-y-6">

    {{-- ===== EN-TÊTE ===== --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Gestion du Carousel</h1>
            <p class="text-sm text-gray-500 mt-0.5">Ajoutez, modifiez et ordonnez les slides du carousel.</p>
        </div>

        <flux:modal.trigger name="modal-carousel">
            <flux:button wire:click="resetForm" variant="primary" icon="plus" class="shrink-0">
                Nouvelle slide
            </flux:button>
        </flux:modal.trigger>
    </div>


    {{-- ===== MESSAGE DE SUCCÈS ===== --}}
    @if (session()->has('success'))
        <div
            x-data="{ visible: true }"
            x-show="visible"
            x-init="setTimeout(() => visible = false, 4000)"
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="flex items-center gap-3 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl shadow-sm"
        >
            <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span class="text-sm font-medium">{{ session('success') }}</span>
            <button @click="visible = false" class="ml-auto text-emerald-400 hover:text-emerald-600">✕</button>
        </div>
    @endif


    {{-- ===== BARRE DE RECHERCHE ===== --}}
    <div class="relative">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        <input
            type="text"
            wire:model.live.debounce.300ms="search"
            placeholder="Rechercher une slide..."
            class="w-full pl-10 pr-4 py-2.5 bg-white border border-gray-200 rounded-xl text-sm text-gray-700 placeholder-gray-400 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
        />
    </div>
    {{-- ===== LISTE DES SLIDES ===== --}}
    <div class="grid gap-4">
        @forelse ($slides as $slide)
            <div wire:key="slide-{{ $slide->id }}" class="bg-white border border-gray-100 rounded-2xl shadow-sm hover:shadow-md transition-shadow duration-200 overflow-hidden">
                <div class="flex flex-col sm:flex-row">

                    {{-- Miniature --}}
                    @if ($slide->image)
                        <div class="sm:w-48 sm:shrink-0 relative">
                            <img
                                src="{{ asset('storage/' . $slide->image) }}"
                                alt="{{ $slide->titre }}"
                                class="w-full h-36 sm:h-full object-cover"
                            />
                            {{-- Badge ordre --}}
                            <span class="absolute top-2 left-2 bg-black/60 text-white text-xs font-bold px-2 py-0.5 rounded-lg backdrop-blur-sm">
                                # {{ $slide->ordre }}
                            </span>
                        </div>
                    @else
                        <div class="sm:w-48 sm:shrink-0 h-36 sm:h-auto bg-gradient-to-br from-slate-100 to-indigo-50 flex flex-col items-center justify-center gap-1 relative">
                            <svg class="w-10 h-10 text-indigo-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/>
                            </svg>
                            <span class="text-xs text-indigo-300 font-medium">Aucune image</span>
                            {{-- Badge ordre --}}
                            <span class="absolute top-2 left-2 bg-black/20 text-gray-600 text-xs font-bold px-2 py-0.5 rounded-lg">
                                # {{ $slide->ordre }}
                            </span>
                        </div>
                    @endif

                    {{-- Contenu --}}
                    <div class="flex-1 p-5 flex flex-col sm:flex-row sm:items-center gap-4">
                        <div class="flex-1 min-w-0">

                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <h3 class="font-semibold text-gray-900 truncate">{{ $slide->titre }}</h3>

                                @if ($slide->est_actif)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span>Actif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400 inline-block"></span>Inactif
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center gap-3 text-xs text-gray-400 flex-wrap">
                                @if ($slide->sous_titre)
                                    <span class="text-gray-500 italic">{{ $slide->sous_titre }}</span>
                                @endif
                                @if ($slide->chemin)
                                    <span title="{{ $slide->chemin }}">🔗 <span class="font-mono">{{ Str::limit($slide->chemin, 40) }}</span></span>
                                @endif
                            </div>

                            <div class="mt-2 flex items-center gap-2 text-xs text-gray-400">
                                <span>📅 {{ $slide->created_at->format('d/m/Y') }}</span>
                                <span>·</span>
                                <span>Ordre : <strong class="text-gray-600">{{ $slide->ordre }}</strong></span>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="flex items-center gap-2 shrink-0 flex-wrap">

                            {{-- Toggle actif --}}
                            <flux:button
                                wire:click="toggleActif({{ $slide->id }})"
                                variant="ghost"
                                size="sm"
                                class="{{ $slide->est_actif ? 'text-amber-500 hover:bg-amber-50' : 'text-emerald-600 hover:bg-emerald-50' }}"
                                title="{{ $slide->est_actif ? 'Désactiver' : 'Activer' }}"
                            >
                                {{ $slide->est_actif ? '⏸ Désactiver' : '▶ Activer' }}
                            </flux:button>

                            {{-- Modifier --}}
                            <flux:modal.trigger name="modal-carousel">
                                <flux:button
                                    wire:click="edit({{ $slide->id }})"
                                    variant="ghost"
                                    size="sm"
                                    class="text-blue-600 hover:bg-blue-50"
                                >
                                    ✏ Modifier
                                </flux:button>
                            </flux:modal.trigger>

                            {{-- Supprimer --}}
                            <flux:button
                                wire:click="delete({{ $slide->id }})"
                                wire:confirm="Êtes-vous sûr de vouloir supprimer cette slide ? Cette action est irréversible."
                                variant="ghost"
                                size="sm"
                                class="text-red-500 hover:bg-red-50"
                            >
                                🗑 Supprimer
                            </flux:button>
                        </div>
                    </div>
                </div>
            </div>

        @empty
            <div class="flex flex-col items-center justify-center py-16 text-center bg-white border border-dashed border-gray-200 rounded-2xl">
                <svg class="w-12 h-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/>
                </svg>
                <p class="text-gray-500 font-medium">Aucune slide trouvée</p>
                <p class="text-sm text-gray-400 mt-1">
                    @if ($search)
                        Aucun résultat pour « {{ $search }} »
                    @else
                        Commencez par créer votre première slide de carousel.
                    @endif
                </p>
            </div>
        @endforelse

    </div>


    {{-- ===== PAGINATION ===== --}}
    @if ($slides->hasPages())
        <div class="mt-2">{{ $slides->links() }}</div>
    @endif


    {{-- ============================================================
         MODAL — Création / Édition
    ============================================================= --}}
    <flux:modal name="modal-carousel" class="md:w-[680px]">
        <div class="space-y-5">

            {{-- En-tête --}}
            <div>
                <flux:heading size="lg">
                    {{ $isEdit ? 'Modifier la slide' : 'Nouvelle slide' }}
                </flux:heading>
                <flux:subheading>
                    {{ $isEdit ? 'Mettez à jour les informations de la slide.' : 'Remplissez les informations pour ajouter une slide au carousel.' }}
                </flux:subheading>
            </div>

            <flux:separator />

            {{-- Titre --}}
            <flux:field>
                <flux:label>Titre <span class="text-red-500">*</span></flux:label>
                <flux:input
                    wire:model.live.debounce.400ms="titre"
                    placeholder="Ex : Bienvenue sur notre plateforme..."
                    type="text"
                />
                @error('titre') <flux:error>{{ $message }}</flux:error> @enderror
            </flux:field>

            {{-- Sous-titre --}}
            <flux:field>
                <flux:label>Sous-titre</flux:label>
                <flux:input
                    wire:model="sous_titre"
                    placeholder="Ex : Découvrez nos services..."
                    type="text"
                />
                @error('sous_titre') <flux:error>{{ $message }}</flux:error> @enderror
            </flux:field>

            {{-- Lien (chemin) --}}
            <flux:field>
                <flux:label>Lien (chemin)</flux:label>
                <flux:input
                    wire:model="chemin"
                    placeholder="Ex : /nos-services ou https://..."
                    type="text"
                />
                @error('chemin') <flux:error>{{ $message }}</flux:error> @enderror
            </flux:field>

            {{-- Ordre --}}
            <flux:field>
                <flux:label>Ordre d'affichage <span class="text-red-500">*</span></flux:label>
                <flux:input
                    wire:model="ordre"
                    type="number"
                    min="0"
                    placeholder="0"
                    class="w-32"
                />
                <flux:description>Les slides sont affichées par ordre croissant (0 = première).</flux:description>
                @error('ordre') <flux:error>{{ $message }}</flux:error> @enderror
            </flux:field>

            {{-- Image --}}
            <flux:field>
                <flux:label>Image</flux:label>

                {{-- Image existante (mode édition) --}}
                @if ($isEdit && $image && !$newImage)
                    <div class="mb-3 relative inline-block">
                        <img
                            src="{{ asset('storage/' . $image) }}"
                            alt="Image actuelle"
                            class="h-36 w-auto rounded-xl border border-gray-200 object-cover shadow-sm"
                        />
                        <span class="absolute -top-2 -right-2 bg-blue-500 text-white text-xs px-2 py-0.5 rounded-full shadow">
                            Actuelle
                        </span>
                    </div>
                @endif

                {{-- Aperçu nouvelle image --}}
                @if ($newImage)
                    <div class="mb-3 relative inline-block">
                        <img
                            src="{{ $newImage->temporaryUrl() }}"
                            alt="Aperçu"
                            class="h-36 w-auto rounded-xl border-2 border-emerald-300 object-cover shadow-sm"
                        />
                        <span class="absolute -top-2 -right-2 bg-emerald-500 text-white text-xs px-2 py-0.5 rounded-full shadow">
                            Aperçu
                        </span>
                    </div>
                @endif

                {{-- Zone upload --}}
                <label
                    for="newImage"
                    class="flex flex-col items-center justify-center gap-2 w-full border-2 border-dashed border-gray-200 rounded-xl p-6 cursor-pointer hover:border-blue-400 hover:bg-blue-50/50 transition-colors group"
                >
                    <svg class="w-7 h-7 text-gray-300 group-hover:text-blue-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <div class="text-center">
                        <span class="text-sm font-medium text-gray-500 group-hover:text-blue-600">
                            {{ $newImage ? 'Changer l\'image' : 'Cliquez ou glissez une image ici' }}
                        </span>
                        <p class="text-xs text-gray-400 mt-0.5">PNG, JPG, WEBP — max. 2 Mo</p>
                    </div>
                    <input id="newImage" type="file" wire:model="newImage" accept="image/*" class="sr-only" />
                </label>

                @error('newImage') <flux:error>{{ $message }}</flux:error> @enderror

                <div wire:loading wire:target="newImage" class="flex items-center gap-2 text-xs text-blue-500 mt-1">
                    <svg class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                    </svg>
                    Téléchargement en cours...
                </div>
            </flux:field>

            {{-- Statut --}}
            <flux:field>
                <flux:label>Statut</flux:label>
                <div class="flex gap-6 mt-1">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="radio" wire:model="est_actif" value="0" class="mt-0.5 w-4 h-4 text-gray-400 border-gray-300 focus:ring-gray-300" />
                        <div>
                            <span class="text-sm font-medium text-gray-700">Inactif</span>
                            <p class="text-xs text-gray-400">Non visible dans le carousel</p>
                        </div>
                    </label>
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="radio" wire:model="est_actif" value="1" class="mt-0.5 w-4 h-4 text-emerald-500 border-gray-300 focus:ring-emerald-400" />
                        <div>
                            <span class="text-sm font-medium text-gray-700">Actif</span>
                            <p class="text-xs text-gray-400">Visible dans le carousel public</p>
                        </div>
                    </label>
                </div>
            </flux:field>

            <flux:separator />

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-3">
                <flux:modal.close>
                    <flux:button variant="ghost" wire:click="resetForm">
                        Annuler
                    </flux:button>
                </flux:modal.close>

                @if ($isEdit)
                    <flux:button wire:click="update" wire:loading.attr="disabled" variant="primary">
                        <span wire:loading.remove wire:target="update">✓ Enregistrer les modifications</span>
                        <span wire:loading wire:target="update">Enregistrement...</span>
                    </flux:button>
                @else
                    <flux:button wire:click="store" wire:loading.attr="disabled" variant="primary">
                        <span wire:loading.remove wire:target="store">+ Créer la slide</span>
                        <span wire:loading wire:target="store">Création...</span>
                    </flux:button>
                @endif
            </div>

        </div>
    </flux:modal>

</div>