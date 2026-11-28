{{-- Matchs d'une même journée, sous un intitulé « Samedi 14 décembre » --}}
@props(['jour', 'matchs'])
@php $d = $jour === 'sans-date' ? null : \Illuminate\Support\Carbon::parse($jour); @endphp
<div>
    <h4 class="mb-2 flex items-baseline gap-2 text-sm font-semibold">
        @if ($d)
            <span>{{ $d->isToday() ? 'Aujourd’hui' : ($d->isTomorrow() ? 'Demain' : ($d->isYesterday() ? 'Hier' : ucfirst($d->translatedFormat('l')))) }}</span>
            <span class="font-normal text-ms-gris">{{ $d->translatedFormat('j F') }}</span>
        @else
            <span>Date à confirmer</span>
        @endif
    </h4>
    <div class="grid gap-3">
        @foreach ($matchs as $m)
            <x-ms.carte-match :match="$m" wire:key="m-{{ $m->id }}" />
        @endforeach
    </div>
</div>
