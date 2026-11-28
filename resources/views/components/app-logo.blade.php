@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand name="Mondialito Sports" {{ $attributes }}>
        <x-slot name="logo" class="flex size-8 items-center justify-center rounded-md bg-[#000A67]">
            <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="h-5 w-auto">
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="Mondialito Sports" {{ $attributes }}>
        <x-slot name="logo" class="flex size-8 items-center justify-center rounded-md bg-[#000A67]">
            <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="h-5 w-auto">
        </x-slot>
    </flux:brand>
@endif
