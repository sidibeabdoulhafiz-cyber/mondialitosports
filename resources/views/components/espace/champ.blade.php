@props(['nom', 'libelle', 'aide' => null, 'type' => 'text'])
@php $erreur = $errors->first($nom); $id = 'c-'.$nom; @endphp
<div>
    <label for="{{ $id }}" class="text-sm font-semibold">{{ $libelle }}</label>
    <input id="{{ $id }}" type="{{ $type }}" wire:model="{{ $nom }}" @if ($erreur) aria-invalid="true" @endif
        {{ $attributes->class(['mt-1.5 block min-h-12 w-full rounded-2xl border bg-white px-4 text-base transition focus:border-ms-bleu focus:outline-none focus:ring-4 focus:ring-ms-bleu/15',
            'border-red-400' => $erreur, 'border-ms-ligne' => ! $erreur]) }}>
    @if ($erreur)<p class="mt-1.5 text-sm font-medium text-red-600">{{ $erreur }}</p>@elseif ($aide)<p class="mt-1.5 text-xs text-ms-gris">{{ $aide }}</p>@endif
</div>
