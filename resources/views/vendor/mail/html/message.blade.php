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
**Mondialito Sports** · Promotion et organisation de tournois · Toumodi, Côte d’Ivoire<br>
[Le site]({{ url('/') }}) · [Actualités]({{ url('/actualites') }}) · [Nous contacter]({{ url('/contact') }})<br>
<span style="font-size:11.5px;color:#94a3b8;">Vous recevez cet e-mail suite à une action sur votre compte Mondialito Sports.</span>
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
