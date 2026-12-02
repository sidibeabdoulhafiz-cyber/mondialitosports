{{-- Classement d'une poule, mis à jour à chaque score : $lignes (['equipe', 'c']), $qualifiees (ids), $retirer (bouton ✕) --}}
<table class="w-full text-sm">
    <thead class="text-[11px] uppercase tracking-wide text-gray-500">
        <tr><th class="py-1.5 pl-3 text-left font-semibold">#</th><th class="text-left font-semibold">Équipe</th><th class="w-8 text-center font-semibold" title="Joués">J</th><th class="w-10 text-center font-semibold" title="Différence de buts">Diff</th><th class="w-10 pr-2 text-center font-semibold">Pts</th>@if ($retirer ?? false)<th class="w-8"></th>@endif</tr>
    </thead>
    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        @foreach ($lignes as $i => $l)
            @php $q = in_array($l['equipe']->id, $qualifiees, true); @endphp
            <tr @class(['bg-success-50/70 dark:bg-success-500/10' => $q]) wire:key="cl-{{ $l['equipe']->id }}">
                <td class="py-2 pl-3 tabular-nums text-gray-500">{{ $l['c']?->rang ?? $i + 1 }}</td>
                <td class="max-w-0 truncate py-2 font-semibold">{{ $l['equipe']->nom }}@if ($q) <span class="ml-1 inline-block rounded-full bg-success-600 px-2 py-0.5 text-[10px] font-semibold text-white">qualifiée</span>@endif</td>
                <td class="text-center tabular-nums">{{ $l['c']?->joue ?? 0 }}</td>
                <td class="text-center tabular-nums">{{ sprintf('%+d', (int) $l['c']?->difference_but) }}</td>
                <td class="pr-2 text-center font-bold tabular-nums">{{ $l['c']?->points ?? 0 }}</td>
                @if ($retirer ?? false)
                    <td><button type="button" wire:click="retirerEquipe({{ $l['equipe']->id }})" class="rounded p-1 text-gray-400 hover:text-danger-600" title="Retirer"><x-filament::icon icon="heroicon-m-x-mark" class="size-4" /></button></td>
                @endif
            </tr>
        @endforeach
    </tbody>
</table>
