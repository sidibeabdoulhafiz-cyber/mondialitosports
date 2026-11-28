<div class="space-y-6">
    <div>
        <flux:heading size="xl">Paiements</flux:heading>
        <flux:text class="mt-1 max-w-2xl">Vérifiez chaque justificatif dans votre application Wave Business (même numéro de transaction, même montant) avant de valider.</flux:text>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach (['en_verification' => 'À vérifier', 'en_attente' => 'En attente du client', 'valide' => 'Validés', 'refuse' => 'Refusés', 'tous' => 'Tous'] as $cle => $libelle)
            <flux:button size="sm" :variant="$statut === $cle ? 'primary' : 'outline'" wire:click="filtrer('{{ $cle }}')">
                {{ $libelle }}@if ($cle !== 'tous' && ($compte[$cle] ?? 0)) ({{ $compte[$cle] }})@endif
            </flux:button>
        @endforeach
    </div>

    <flux:card class="p-0">
        @forelse ($paiements as $p)
            <button type="button" wire:click="ouvrir({{ $p->id }})" class="flex w-full flex-wrap items-center gap-3 border-b border-zinc-100 px-4 py-3 text-left last:border-0 hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800/50">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $p->payable?->libellePaiement() ?? 'Élément supprimé' }}</p>
                    <flux:text class="text-xs">{{ $p->reference }} — {{ $p->user?->name }}@if ($p->soumis_at) — envoyé {{ $p->soumis_at->diffForHumans() }}@endif</flux:text>
                </div>
                <span class="text-sm font-bold tabular-nums">{{ $p->montantFormate() }}</span>
                @php $c = ['en_verification' => 'blue', 'valide' => 'green', 'refuse' => 'amber', 'en_attente' => 'zinc', 'annule' => 'zinc'][$p->statut->value]; @endphp
                <flux:badge :color="$c" size="sm">{{ $p->statut->label() }}</flux:badge>
            </button>
        @empty
            <flux:text class="px-4 py-10 text-center">Aucun paiement dans cette liste.</flux:text>
        @endforelse
    </flux:card>
    {{ $paiements->links() }}

    <flux:modal name="paiement" class="w-full max-w-2xl">
        @if ($ouvert)
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ $ouvert->payable?->libellePaiement() }}</flux:heading>
                    <flux:text>{{ $ouvert->reference }} — {{ $ouvert->user?->name }} ({{ $ouvert->user?->email }})</flux:text>
                </div>

                <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                    <div class="rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800"><dt class="text-xs text-zinc-500">Montant attendu</dt><dd class="font-bold">{{ $ouvert->montantFormate() }}</dd></div>
                    <div class="rounded-lg p-3 {{ $ouvert->montant_declare && $ouvert->montant_declare !== $ouvert->montant_attendu ? 'bg-red-50 text-red-800' : 'bg-zinc-50 dark:bg-zinc-800' }}"><dt class="text-xs text-zinc-500">Montant du reçu</dt><dd class="font-bold">{{ $ouvert->montant_declare ? $ouvert->montantFormate($ouvert->montant_declare) : '—' }}</dd></div>
                    <div class="col-span-2 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800"><dt class="text-xs text-zinc-500">N° de transaction</dt><dd class="break-all font-mono font-bold">{{ $ouvert->transaction_id ?? '—' }}</dd></div>
                    <div class="col-span-2 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800 sm:col-span-4"><dt class="text-xs text-zinc-500">Numéro Wave du client</dt><dd class="font-bold">{{ $ouvert->telephone ?? '—' }}</dd></div>
                </dl>

                @if ($ouvert->capture_path)
                    <a href="{{ route('admin.paiements.capture', $ouvert) }}" target="_blank" class="block overflow-hidden rounded-xl ring-1 ring-zinc-200">
                        <img src="{{ route('admin.paiements.capture', $ouvert) }}" alt="Capture du reçu Wave" class="max-h-[50vh] w-full object-contain bg-zinc-100">
                    </a>
                @endif

                @if ($ouvert->statut->value === 'en_verification')
                    <flux:textarea wire:model="motif" label="Motif en cas de refus (envoyé au client)" rows="2" placeholder="Ex. : transaction introuvable dans Wave, montant différent…" />
                    @error('motif')<flux:error name="motif" />@enderror
                    @error('paiement')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    <div class="flex flex-wrap justify-end gap-2">
                        <flux:button variant="ghost" wire:click="refuser">Refuser le justificatif</flux:button>
                        <flux:button variant="primary" wire:click="valider" wire:confirm="Avez-vous retrouvé cette transaction dans Wave Business ?">Valider le paiement</flux:button>
                    </div>
                @elseif ($ouvert->verifie_at)
                    <flux:text>{{ $ouvert->statut->label() }} par {{ $ouvert->verificateur?->name }} le {{ $ouvert->verifie_at->translatedFormat('j F Y à H:i') }}@if ($ouvert->motif_refus) — motif : {{ $ouvert->motif_refus }}@endif</flux:text>
                @endif
            </div>
        @endif
    </flux:modal>
</div>
