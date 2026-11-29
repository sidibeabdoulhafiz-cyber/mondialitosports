<x-mail::layout>
{{-- En-tête --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
Mondialito Sports
</x-mail::header>
</x-slot:header>

{{-- Contenu --}}
{!! $slot !!}

{{-- Sous-texte --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Pied de page --}}
<x-slot:footer>
<x-mail::footer>
Vous recevez cet e-mail suite à une action sur votre compte Mondialito Sports.
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
