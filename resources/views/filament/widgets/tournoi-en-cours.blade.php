<x-filament-widgets::widget>
    <x-filament::section>
        @if ($tournoi)
            <x-slot name="heading">{{ $tournoi->nom }}</x-slot>
            <x-slot name="description">{{ $tournoi->statut->label() }}@if ($tournoi->date_debut) · du {{ $tournoi->date_debut->format('d/m') }} au {{ $tournoi->date_fin?->format('d/m/Y') }}@endif</x-slot>
            <x-slot name="afterHeader">
                <x-filament::button tag="a" :href="$urlTournoi" size="sm" color="gray">Ouvrir le tournoi</x-filament::button>
            </x-slot>
            @include('filament.tournois.liste-etapes', ['etapes' => $etapes])
        @else
            <x-slot name="heading">Aucun tournoi en cours</x-slot>
            <p class="text-sm text-gray-500 dark:text-gray-400">Créez un tournoi : il reste en brouillon, invisible sur le site, jusqu’à l’ouverture des inscriptions.</p>
            <x-filament::button tag="a" :href="$urlNouveau" class="mt-4" icon="heroicon-o-plus">Nouveau tournoi</x-filament::button>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
