<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="robots" content="noindex, nofollow" />

<title>
    {{ filled($title ?? null) ? __($title).' | Mondialito Sports' : 'Mondialito Sports' }}
</title>

<link rel="icon" href="/favicon.ico?v=3" sizes="48x48">
<link rel="icon" href="/favicon.svg?v=3" type="image/svg+xml">
<link rel="icon" href="/favicon-32.png?v=3" type="image/png" sizes="32x32">
<link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3">


@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
