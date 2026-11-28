<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Billetterie</flux:heading>
            <flux:text class="mt-1 max-w-2xl">
                Créez une offre par match ou par pass. Les billets à QR code sont émis dès que vous validez le paiement Wave dans « Paiements ».
            </flux:text>
        </div>
        <div class="flex gap-2">
            <flux:button icon="qr-code" :href="route('billets.controle.index')" target="_blank">Contrôle à l’entrée</flux:button>
            <flux:button variant="primary" icon="plus" wire:click="nouvelle">Nouvelle offre</flux:button>
        </div>
    </div>

    @if ($offres->isEmpty())
        <flux:card class="py-12 text-center">
            <flux:heading>Aucune offre de billets</flux:heading>
            <flux:text class="mt-1">Exemple : « Tribune — finale », 1 000 F CFA, 300 places.</flux:text>
        </flux:card>
    @else
        <div class="grid gap-3">
            @foreach ($offres as $o)
                <flux:card class="flex flex-col gap-4 p-4 lg:flex-row lg:items-center" wire:key="o-{{ $o->id }}">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:heading class="truncate">{{ $o->libelle }}</flux:heading>
                            @if (! $o->est_active)
                                <flux:badge size="sm">Suspendue</flux:badge>
                            @elseif ($o->vente_fin_at && $o->vente_fin_at->isPast())
                                <flux:badge size="sm" color="zinc">Vente terminée</flux:badge>
                            @else
                                <flux:badge size="sm" color="green">En vente</flux:badge>
                            @endif
                        </div>
                        <flux:text class="mt-1 text-sm">
                            {{ $o->tournoi?->nom }}
                            @if ($o->fixture) — {{ $o->fixture->equipeDomicile?->nom ?? '?' }} – {{ $o->fixture->equipeExterieur?->nom ?? '?' }}@endif
                            — {{ $o->prixFormate() }}
                        </flux:text>
                    </div>
                    <dl class="grid grid-cols-3 gap-2 text-center text-sm lg:w-80">
                        <div class="rounded-lg bg-zinc-50 p-2 dark:bg-zinc-800"><dt class="text-xs text-zinc-500">Payés</dt><dd class="font-bold">{{ (int) $o->vendus }}@if ($o->quota) / {{ $o->quota }}@endif</dd></div>
                        <div class="rounded-lg bg-zinc-50 p-2 dark:bg-zinc-800"><dt class="text-xs text-zinc-500">Entrés</dt><dd class="font-bold">{{ $o->entres }}</dd></div>
                        <div class="rounded-lg bg-zinc-50 p-2 dark:bg-zinc-800"><dt class="text-xs text-zinc-500">Recette</dt><dd class="font-bold">{{ number_format((int) $o->recette, 0, ',', ' ') }}</dd></div>
                    </dl>
                    <div class="flex shrink-0 flex-wrap gap-2">
                        <flux:button size="sm" wire:click="voirCommandes({{ $o->id }})">Commandes</flux:button>
                        <flux:button size="sm" wire:click="modifier({{ $o->id }})">Modifier</flux:button>
                        <flux:button size="sm" variant="ghost" wire:click="basculer({{ $o->id }})">{{ $o->est_active ? 'Suspendre' : 'Rouvrir' }}</flux:button>
                        <flux:button size="sm" variant="ghost" icon="arrow-top-right-on-square" :href="route('billetterie.offre', $o)" target="_blank" aria-label="Voir la page publique" />
                    </div>
                </flux:card>
            @endforeach
        </div>
    @endif

    <flux:card class="space-y-4">
        <div>
            <flux:heading>Agents de contrôle</flux:heading>
            <flux:text class="mt-1 text-sm">Ils scannent les billets à l’entrée avec leur téléphone, sans accès au reste de l’administration. La personne crée d’abord son compte sur le site.</flux:text>
        </div>
        @if ($agents->isNotEmpty())
            <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($agents as $a)
                    <li class="flex items-center justify-between gap-3 py-2" wire:key="ag-{{ $a->id }}">
                        <span class="text-sm"><span class="font-medium">{{ $a->name }}</span> — {{ $a->email }}</span>
                        <flux:button size="xs" variant="ghost" wire:click="retirerAgent({{ $a->id }})" wire:confirm="Retirer ce rôle ?">Retirer</flux:button>
                    </li>
                @endforeach
            </ul>
        @endif
        <form wire:submit="ajouterAgent" class="flex flex-wrap items-end gap-2">
            <div class="min-w-64 flex-1"><flux:input wire:model="agentEmail" type="email" label="E-mail du compte" placeholder="agent@exemple.com" /></div>
            <flux:button type="submit">Nommer agent</flux:button>
        </form>
    </flux:card>

    <flux:modal name="offre" class="w-full max-w-xl">
        <form wire:submit="enregistrer" class="space-y-5">
            <flux:heading size="lg">{{ $offreId ? 'Modifier l’offre' : 'Nouvelle offre de billets' }}</flux:heading>

            <flux:select wire:model.live="tournoi_id" label="Tournoi" placeholder="Choisir…">
                @foreach ($tournois as $t)<flux:select.option value="{{ $t->id }}">{{ $t->nom }}</flux:select.option>@endforeach
            </flux:select>
            <flux:select wire:model="fixture_id" label="Match (facultatif : laissez vide pour un pass tournoi)" placeholder="Pass pour tout le tournoi">
                <flux:select.option value="">Pass pour tout le tournoi</flux:select.option>
                @foreach ($matchs as $m)
                    <flux:select.option value="{{ $m->id }}">{{ $m->equipeDomicile?->nom ?? '?' }} – {{ $m->equipeExterieur?->nom ?? '?' }}@if ($m->date_planifie) ({{ $m->date_planifie->format('d/m H\hi') }})@endif</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model="libelle" label="Nom de l’offre" placeholder="Ex. : Tribune — finale" maxlength="120" required />
            <flux:textarea wire:model="description" label="Informations (facultatif)" rows="2" maxlength="500" placeholder="Lieu, heure d’ouverture des portes, conditions…" />
            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input wire:model="prix" type="number" min="0" label="Prix (F CFA)" placeholder="1000" />
                <flux:input wire:model="quota" type="number" min="1" label="Places (vide = illimité)" />
                <flux:input wire:model="max_par_commande" type="number" min="1" max="50" label="Max. par commande" />
            </div>
            <flux:input wire:model="vente_fin_at" type="datetime-local" label="Fin de la vente (facultatif)" />
            <flux:switch wire:model="est_active" label="Vente ouverte" />

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="commandes" class="w-full max-w-3xl">
        <flux:heading size="lg">Commandes</flux:heading>
        <div class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-800">
            @forelse ($commandes as $c)
                @php $p = $c->paiements->sortByDesc('id')->first(); @endphp
                <div class="flex flex-wrap items-center gap-3 py-3" wire:key="c-{{ $c->id }}">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium">{{ $c->titulaire }} — {{ $c->quantite }} billet{{ $c->quantite > 1 ? 's' : '' }}</p>
                        <flux:text class="text-xs">{{ $c->user?->email }} — {{ $c->created_at->format('d/m H\hi') }}@if ($p) — {{ $p->reference }} ({{ $p->statut->label() }})@endif</flux:text>
                    </div>
                    <flux:badge size="sm" :color="['payee' => 'green', 'annulee' => 'zinc'][$c->statut] ?? 'blue'">{{ ['payee' => 'Payée', 'annulee' => 'Annulée'][$c->statut] ?? 'En attente' }}</flux:badge>
                    @if ($c->statut !== 'annulee')
                        <flux:button size="xs" variant="ghost" wire:click="annulerCommande({{ $c->id }})" wire:confirm="Annuler cette commande ? Ses billets ne passeront plus au contrôle.">Annuler</flux:button>
                    @endif
                </div>
            @empty
                <flux:text class="py-8 text-center">Aucune commande pour cette offre.</flux:text>
            @endforelse
        </div>
    </flux:modal>
</div>
