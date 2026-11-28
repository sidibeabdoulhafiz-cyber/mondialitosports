<div class="min-h-screen bg-gray-50 p-6 space-y-6">

    {{-- ===== EN-TÊTE ===== --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Gestion des Actualités</h1>
            <p class="text-sm text-gray-500 mt-0.5">Créez, modifiez et publiez vos actualités.</p>
        </div>

        {{-- IMPORTANT : flux:modal.trigger wraps le bouton pour l'ouverture --}}
        <flux:modal.trigger name="modal-actualite">
            <flux:button wire:click="resetForm" variant="primary" icon="plus" class="shrink-0">
                Nouvelle actualité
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
            placeholder="Rechercher une actualité..."
            class="w-full pl-10 pr-4 py-2.5 bg-white border border-gray-200 rounded-xl text-sm text-gray-700 placeholder-gray-400 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
        />
    </div>

    {{-- ===== LISTE DES ACTUALITÉS ===== --}}
    <div class="grid gap-4">

        @forelse ($actualites as $actu)
            <div wire:key="actu-{{ $actu->id }}" class="bg-white border border-gray-100 rounded-2xl shadow-sm hover:shadow-md transition-shadow duration-200 overflow-hidden">
                <div class="flex flex-col sm:flex-row">

                    {{-- Miniature --}}
                    @if ($actu->image)
                        <div class="sm:w-40 sm:shrink-0">
                            <img src="{{ asset('storage/' . $actu->image) }}" alt="{{ $actu->titre }}" class="w-full h-32 sm:h-full object-cover"/>
                        </div>
                    @else
                        <div class="sm:w-40 sm:shrink-0 h-32 sm:h-auto bg-gradient-to-br from-slate-100 to-blue-50 flex items-center justify-center">
                            <svg class="w-10 h-10 text-blue-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                    @endif

                    {{-- Contenu --}}
                    <div class="flex-1 p-5 flex flex-col sm:flex-row sm:items-center gap-4">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <h3 class="font-semibold text-gray-900 truncate">{{ $actu->titre }}</h3>
                                @if ($actu->est_publie)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span>Publié
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 inline-block"></span>Brouillon
                                    </span>
                                @endif
                            </div>
                            <div class="flex items-center gap-3 text-xs text-gray-400 flex-wrap">
                                @if ($actu->categorie)
                                    <span>🏷 {{ $actu->categorie }}</span>
                                @endif
                                <span>📅 {{ $actu->created_at->format('d/m/Y') }}</span>
                            </div>
                            <p class="mt-2 text-sm text-gray-500 line-clamp-2">
                                {{ Str::limit(strip_tags($actu->contenu), 120) }}
                            </p>
                        </div>

                        {{-- Actions --}}
                        <div class="flex items-center gap-2 shrink-0">

                            {{-- MODIFIER : trigger wraps le bouton, wire:click pré-remplit avant ouverture --}}
                            <flux:modal.trigger name="modal-actualite">
                                <flux:button
                                    wire:click="edit({{ $actu->id }})"
                                    variant="ghost"
                                    size="sm"
                                    class="text-blue-600 hover:bg-blue-50"
                                >
                                    ✏ Modifier
                                </flux:button>
                            </flux:modal.trigger>

                            <flux:button
                                wire:click="delete({{ $actu->id }})"
                                wire:confirm="Êtes-vous sûr de vouloir supprimer cette actualité ? Cette action est irréversible."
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 12h6m-6-4h6"/>
                </svg>
                <p class="text-gray-500 font-medium">Aucune actualité trouvée</p>
                <p class="text-sm text-gray-400 mt-1">
                    @if ($search)
                        Aucun résultat pour « {{ $search }} »
                    @else
                        Commencez par créer votre première actualité.
                    @endif
                </p>
            </div>
        @endforelse

    </div>

    {{-- ===== PAGINATION ===== --}}
    @if ($actualites->hasPages())
        <div class="mt-2">{{ $actualites->links() }}</div>
    @endif


    {{-- ============================================================
         MODAL FLUX
         - name doit correspondre exactement au trigger
         - flux:modal.close ferme proprement
    ============================================================= --}}
    <flux:modal name="modal-actualite" class="md:w-[680px]">
        <div class="space-y-5">

            {{-- En-tête --}}
            <div>
                <flux:heading size="lg">
                    {{ $isEdit ? 'Modifier l\'actualité' : 'Nouvelle actualité' }}
                </flux:heading>
                <flux:subheading>
                    {{ $isEdit ? 'Mettez à jour les informations ci-dessous.' : 'Remplissez les informations pour publier une actualité.' }}
                </flux:subheading>
            </div>

            <flux:separator />

            {{-- Titre --}}
            <flux:field>
                <flux:label>Titre <span class="text-red-500">*</span></flux:label>
                <flux:input
                    wire:model.live.debounce.400ms="titre"
                    placeholder="Ex : Inauguration du nouveau bâtiment..."
                    type="text"
                />
                @error('titre') <flux:error>{{ $message }}</flux:error> @enderror
            </flux:field>

            {{-- Slug auto --}}
            @if ($slug)
                <p class="text-xs text-gray-400 font-mono -mt-3 ml-1 truncate">🔗 /{{ $slug }}</p>
            @endif

            {{-- Catégorie --}}
            <flux:field>
                <flux:label>Catégorie</flux:label>
                <flux:input
                    wire:model="categorie"
                    placeholder="Ex : Événements, Formation, Annonces..."
                    type="text"
                />
                @error('categorie') <flux:error>{{ $message }}</flux:error> @enderror
            </flux:field>

            {{-- Résumé (description affichée par Google et lors des partages) --}}
            <flux:field>
                <flux:label>Résumé <span class="text-xs font-normal text-zinc-500">(conseillé — 1 à 2 phrases, affiché sur Google et WhatsApp)</span></flux:label>
                <flux:textarea wire:model="resume" rows="2" maxlength="300"
                    placeholder="Ex. : Les Lions de Cocody remportent la finale du Mondialito Toumodi 2026 face au FC Yopougon (2-1) devant 3 000 supporters." />
                @error('resume') <flux:error>{{ $message }}</flux:error> @enderror
            </flux:field>

            {{-- Contenu --}}
            <flux:field>
                <flux:label>Contenu <span class="text-red-500">*</span></flux:label>
                <flux:textarea
                    wire:model="contenu"
                    placeholder="Rédigez le contenu de l'actualité..."
                    rows="10"
                />
                <flux:description>
                    Mise en forme : laissez une ligne vide entre deux paragraphes · <code>## Intertitre</code> · <code>**texte en gras**</code> · <code>- élément de liste</code>.
                    Citez les noms d'équipes, de joueurs, de lieux : ce sont les mots que les gens tapent sur Google.
                </flux:description>
                @error('contenu') <flux:error>{{ $message }}</flux:error> @enderror
            </flux:field>

            {{-- Mots-clés (pages « sujet » et référencement) --}}
            <flux:field>
                <flux:label>Mots-clés <span class="text-xs font-normal text-zinc-500">(séparés par des virgules, 10 maximum)</span></flux:label>
                <flux:input wire:model="mots_cles" placeholder="Ex. : Mondialito, Toumodi, finale, Lions de Cocody, maracana" />
                <flux:description>Chaque mot-clé crée une page qui regroupe les articles sur ce sujet.</flux:description>
                @error('mots_cles') <flux:error>{{ $message }}</flux:error> @enderror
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
                            class="h-32 w-auto rounded-xl border border-gray-200 object-cover shadow-sm"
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
                            class="h-32 w-auto rounded-xl border-2 border-emerald-300 object-cover shadow-sm"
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
                <flux:label>Statut de publication</flux:label>
                <div class="flex gap-6 mt-1">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="radio" wire:model="est_publie" value="0" class="mt-0.5 w-4 h-4 text-amber-500 border-gray-300 focus:ring-amber-400" />
                        <div>
                            <span class="text-sm font-medium text-gray-700">Brouillon</span>
                            <p class="text-xs text-gray-400">Non visible par le public</p>
                        </div>
                    </label>
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="radio" wire:model="est_publie" value="1" class="mt-0.5 w-4 h-4 text-emerald-500 border-gray-300 focus:ring-emerald-400" />
                        <div>
                            <span class="text-sm font-medium text-gray-700">Publié</span>
                            <p class="text-xs text-gray-400">Visible par tout le monde</p>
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
                        <span wire:loading.remove wire:target="store">+ Créer l'actualité</span>
                        <span wire:loading wire:target="store">Création...</span>
                    </flux:button>
                @endif
            </div>

        </div>
    </flux:modal>
</div>