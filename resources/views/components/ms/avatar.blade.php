@props(['user', 'taille' => 'md'])
{{-- Photo de profil, sinon les initiales sur fond navy. --}}
@php
    $classe = ['sm' => 'size-9 text-xs', 'md' => 'size-11 text-sm', 'lg' => 'size-24 text-3xl'][$taille] ?? 'size-11 text-sm';
    $initiales = collect(explode(' ', (string) $user?->name))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('') ?: '?';
@endphp
@if ($user?->photo)
    <img src="{{ asset('storage/'.$user->photo) }}" alt="" {{ $attributes->class("$classe shrink-0 rounded-full object-cover ring-2 ring-white") }}>
@else
    <span {{ $attributes->class("$classe ms-titre grid shrink-0 place-items-center rounded-full bg-ms-navy text-ms-jaune ring-2 ring-white") }} aria-hidden="true">{{ $initiales }}</span>
@endif
