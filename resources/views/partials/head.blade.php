<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="robots" content="noindex, nofollow" />

<title>
    {{ filled($title ?? null) ? __($title).' | Mondialito Sports' : 'Mondialito Sports' }}
</title>

@include('partials.icones')


@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
