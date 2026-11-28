<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Annonces</flux:heading>
            <flux:text class="mt-1 max-w-2xl">
                Encarts pour les autres tournois, événements sportifs et partenaires. Ils s’affichent discrètement sur le site (signalés « Annonces »), à part des actualités.
            </flux:text>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="nouvelle">Nouvelle annonce</flux:button>
    </div>

    @if ($annonces->isEmpty())
        <flux:card class="py-12 text-center">
            <flux:heading>Aucune annonce pour l’instant</flux:heading>
            <flux:text class="mt-1">Publiez par exemple un autre tournoi de la région, un gala ou une journée de détection.</flux:text>
        </flux:card>
    @else
        <div class="grid gap-3">
            @foreach ($annonces as $a)
                <flux:card class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center" wire:key="an-{{ $a->id }}">
                    <div class="h-20 w-full shrink-0 overflow-hidden rounded-lg bg-[#000A67] sm:w-32">
                        @if ($a->image)<img src="{{ asset('storage/'.$a->image) }}" alt="" class="size-full object-cover">@endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:heading class="truncate">{{ $a->titre }}</flux:heading>
                            @if ($a->est_en_ligne)
                                <flux:badge color="green" size="sm">En ligne</flux:badge>
                            @elseif (! $a->est_active)
                                <flux:badge size="sm">Masquée</flux:badge>
                            @elseif ($a->fin_at && $a->fin_at->lt(today()))
                                <flux:badge color="zinc" size="sm">Terminée</flux:badge>
                            @else
                                <flux:badge color="amber" size="sm">Programmée</flux:badge>
                            @endif
                        </div>
                        <flux:text class="mt-1 text-sm">
                            {{ collect($a->emplacements)->map(fn ($e) => \App\Models\Annonce::EMPLACEMENTS[$e] ?? $e)->implode(' · ') }}
                            @if ($a->debut_at || $a->fin_at)
                                — du {{ $a->debut_at?->format('d/m/Y') ?? '…' }} au {{ $a->fin_at?->format('d/m/Y') ?? '…' }}
                            @endif
                        </flux:text>
                        <flux:text class="text-sm">{{ $a->clics }} clic{{ $a->clics > 1 ? 's' : '' }}@if ($a->annonceur) — {{ $a->annonceur }}@endif</flux:text>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <flux:button size="sm" wire:click="modifier({{ $a->id }})">Modifier</flux:button>
                        <flux:button size="sm" variant="ghost" wire:click="basculer({{ $a->id }})">{{ $a->est_active ? 'Masquer' : 'Afficher' }}</flux:button>
                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="supprimer({{ $a->id }})"
                            wire:confirm="Supprimer définitivement cette annonce ?" aria-label="Supprimer" />
                    </div>
                </flux:card>
            @endforeach
        </div>
    @endif

    <flux:modal name="annonce" class="w-full max-w-xl">
        <form wire:submit="enregistrer" class="space-y-5">
            <flux:heading size="lg">{{ $annonceId ? 'Modifier l’annonce' : 'Nouvelle annonce' }}</flux:heading>

            <flux:input wire:model="titre" label="Titre" maxlength="90" placeholder="Ex. : Coupe des vétérans de Yamoussoukro" required />
            <flux:textarea wire:model="texte" label="Texte court (facultatif)" rows="2" maxlength="220" placeholder="Dates, lieu, conditions… en une ou deux phrases." />
            <flux:input wire:model="annonceur" label="Annonceur (facultatif)" placeholder="Ex. : Ligue régionale, Mairie de Toumodi, Partenaire" />

            <div class="grid gap-4 sm:grid-cols-[1fr_160px]">
                <flux:input wire:model="lien" type="url" label="Lien (facultatif)" placeholder="https://…" />
                <flux:input wire:model="libelle_bouton" label="Texte du bouton" placeholder="En savoir plus" maxlength="30" />
            </div>

            <flux:checkbox.group wire:model="emplacements" label="Où l’afficher ?">
                @foreach (\App\Models\Annonce::EMPLACEMENTS as $cle => $libelle)
                    <flux:checkbox value="{{ $cle }}" label="{{ $libelle }}" />
                @endforeach
            </flux:checkbox.group>

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input wire:model="debut_at" type="date" label="Début (facultatif)" />
                <flux:input wire:model="fin_at" type="date" label="Fin (facultatif)" />
                <flux:input wire:model="ordre" type="number" min="0" label="Ordre" />
            </div>

            <flux:field>
                <flux:label>Image (facultatif, format paysage conseillé)</flux:label>
                <input type="file" wire:model="image" accept="image/*" class="block w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-2">
                @if ($image)
                    <img src="{{ $image->temporaryUrl() }}" alt="" class="mt-2 h-24 rounded-lg object-cover">
                @elseif ($imageActuelle)
                    <img src="{{ asset('storage/'.$imageActuelle) }}" alt="" class="mt-2 h-24 rounded-lg object-cover">
                @endif
                <flux:error name="image" />
            </flux:field>

            <flux:checkbox wire:model="est_active" label="Afficher sur le site" />

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ $annonceId ? 'Enregistrer' : 'Publier l’annonce' }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
