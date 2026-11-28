{{-- Sélecteur du tournoi (mémorisé comme « tournoi en cours de gestion ») --}}
<div class="flex flex-wrap items-end gap-3">
    <label class="block w-full max-w-sm">
        <span class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">Tournoi</span>
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="tournoiId">
                <option value="">Choisir un tournoi…</option>
                @foreach ($this->listeTournois() as $id => $nom)
                    <option value="{{ $id }}">{{ $nom }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </label>
    @isset($slot){{ $slot }}@endisset
</div>
