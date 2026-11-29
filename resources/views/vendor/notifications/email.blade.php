<x-mail::message>
{{-- Titre --}}
@if (! empty($greeting))
# {{ $greeting }}
@else
@if ($level === 'error')
# Un problème est survenu
@else
# Bonjour,
@endif
@endif

{{-- Lignes avant le bouton --}}
@foreach ($introLines as $line)
{{ $line }}

@endforeach

{{-- Bouton --}}
@isset($actionText)
<x-mail::button :url="$actionUrl" :color="match ($level) { 'success', 'error' => $level, default => 'primary' }">
{{ $actionText }}
</x-mail::button>
@endisset

{{-- Lignes après le bouton --}}
@foreach ($outroLines as $line)
{{ $line }}

@endforeach

{{-- Signature : jamais « Laravel », quel que soit APP_NAME --}}
@if (! empty($salutation))
{{ $salutation }}
@else
À bientôt,<br>
**L’équipe Mondialito Sports**
@endif

{{-- Lien de secours --}}
@isset($actionText)
<x-slot:subcopy>
Si le bouton « {{ $actionText }} » ne fonctionne pas, copiez ce lien dans votre navigateur :
<span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endisset
</x-mail::message>
