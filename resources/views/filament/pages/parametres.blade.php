<x-filament-panels::page>
    <form wire:submit="enregistrer" class="grid gap-6">
        {{ $this->form }}
        <div>
            <x-filament::button type="submit" icon="heroicon-o-check">Enregistrer</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
