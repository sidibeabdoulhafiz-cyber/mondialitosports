<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Votes et distinctions</flux:heading>
            <flux:text class="mt-1 max-w-2xl">Gratuit : une voix par compte. Payant : les voix sont comptées quand vous validez le paiement Wave dans « Paiements ».</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="nouvelle">Nouveau vote</flux:button>
    </div>

    @if ($votes->isEmpty())
        <flux:card class="py-12 text-center">
            <flux:heading>Aucun vote</flux:heading>
            <flux:text class="mt-1">Exemples : meilleur joueur, meilleur buteur, meilleur gardien, trophée du fair-play.</flux:text>
        </flux:card>
    @else
        <div class="grid gap-3">
            @foreach ($votes as $v)
                <flux:card class="flex flex-col gap-4 p-4 lg:flex-row lg:items-center" wire:key="v-{{ $v->id }}">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:heading class="truncate">{{ $v->titre }}</flux:heading>
                            @if (! $v->est_publie)
                                <flux:badge size="sm">Brouillon</flux:badge>
                            @else
                                <flux:badge size="sm" :color="['ouvert' => 'green', 'a_venir' => 'amber', 'clos' => 'zinc'][$v->etat()]">{{ ['ouvert' => 'Ouvert', 'a_venir' => 'Programmé', 'clos' => 'Clos'][$v->etat()] }}</flux:badge>
                            @endif
                        </div>
                        <flux:text class="mt-1 text-sm">
                            {{ $v->tournoi?->nom ?? 'Sans tournoi' }} — {{ $v->estGratuit() ? 'Gratuit' : $v->prixFormate().' la voix' }}
                            — {{ $v->candidats_count }} candidats — {{ (int) $v->voix }} voix comptées
                        </flux:text>
                    </div>
                    <div class="flex shrink-0 flex-wrap gap-2">
                        <flux:button size="sm" wire:click="candidats({{ $v->id }})">Candidats et résultats</flux:button>
                        <flux:button size="sm" wire:click="modifier({{ $v->id }})">Modifier</flux:button>
                        <flux:button size="sm" variant="ghost" wire:click="publier({{ $v->id }})">{{ $v->est_publie ? 'Dépublier' : 'Publier' }}</flux:button>
                        @if ($v->est_publie && $v->etat() === 'ouvert')
                            <flux:button size="sm" variant="ghost" wire:click="cloturer({{ $v->id }})" wire:confirm="Clore le vote maintenant ?">Clore</flux:button>
                        @endif
                        <flux:button size="sm" variant="ghost" icon="arrow-top-right-on-square" :href="route('votes.show', $v)" target="_blank" aria-label="Voir la page publique" />
                    </div>
                </flux:card>
            @endforeach
        </div>
    @endif

    <flux:modal name="vote" class="w-full max-w-xl">
        <form wire:submit="enregistrer" class="space-y-5">
            <flux:heading size="lg">{{ $voteId ? 'Modifier le vote' : 'Nouveau vote' }}</flux:heading>
            <flux:input wire:model="titre" label="Titre" placeholder="Ex. : Meilleur joueur — Mondialito Toumodi 2026" maxlength="140" required />
            <flux:select wire:model="tournoi_id" label="Tournoi (facultatif)">
                <flux:select.option value="">Aucun</flux:select.option>
                @foreach ($tournois as $t)<flux:select.option value="{{ $t->id }}">{{ $t->nom }}</flux:select.option>@endforeach
            </flux:select>
            <flux:textarea wire:model="description" label="Présentation (facultatif)" rows="3" maxlength="1000" />
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="prix_voix" type="number" min="0" label="Prix d’une voix (0 = gratuit)" />
                <flux:input wire:model="max_voix_par_achat" type="number" min="1" label="Voix max. par achat" />
                <flux:input wire:model="debut_at" type="datetime-local" label="Ouverture (vide = dès la publication)" />
                <flux:input wire:model="fin_at" type="datetime-local" label="Clôture (facultatif)" />
            </div>
            <flux:switch wire:model="resultats_publics" label="Afficher les résultats en direct sur le site" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="candidats" class="w-full max-w-2xl">
        @if ($ouvert)
            <flux:heading size="lg">{{ $ouvert->titre }}</flux:heading>
            <div class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-800">
                @forelse ($listeCandidats as $c)
                    <div class="flex items-center gap-3 py-2" wire:key="cand-{{ $c->id }}">
                        @if ($c->photo)<img src="{{ asset('storage/'.$c->photo) }}" alt="" class="size-10 rounded-lg object-cover">@else<span class="grid size-10 place-items-center rounded-lg bg-zinc-100 text-xs font-bold">{{ $c->initiales() }}</span>@endif
                        <div class="min-w-0 flex-1"><p class="text-sm font-medium">{{ $c->nom }}</p>@if ($c->precision)<flux:text class="text-xs">{{ $c->precision }}</flux:text>@endif</div>
                        <span class="text-sm font-bold tabular-nums">{{ $totaux[$c->id] ?? 0 }} voix</span>
                        <flux:button size="xs" variant="ghost" icon="trash" wire:click="retirerCandidat({{ $c->id }})" wire:confirm="Retirer ce candidat ?" aria-label="Retirer" />
                    </div>
                @empty
                    <flux:text class="py-4">Aucun candidat pour l’instant.</flux:text>
                @endforelse
            </div>
            <form wire:submit="ajouterCandidat" class="mt-5 space-y-3 rounded-xl bg-zinc-50 p-4 dark:bg-zinc-800">
                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:input wire:model="cNom" label="Nom du candidat" placeholder="Ex. : Koffi Yao" />
                    <flux:input wire:model="cPrecision" label="Précision (facultatif)" placeholder="Équipe, poste…" />
                </div>
                <flux:input wire:model="cPhoto" type="file" accept="image/*" label="Photo (facultatif)" />
                <div class="flex justify-end"><flux:button type="submit" variant="primary" size="sm">Ajouter</flux:button></div>
            </form>
        @endif
    </flux:modal>
</div>
