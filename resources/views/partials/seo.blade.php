{{-- Référencement & aperçus de partage (WhatsApp, Facebook, X…) --}}
@php
    $seoTitre = filled($title ?? null) ? $title : \App\Support\Seo::SITE.', le média qui fait vivre le sport';
    $seoDescription = \App\Support\Seo::description();
    $seoImage = \App\Support\Seo::image();
    $seoUrl = url()->current();
@endphp
<meta name="description" content="{{ $seoDescription }}">
<link rel="canonical" href="{{ $seoUrl }}">
<meta name="robots" content="{{ \App\Support\Seo::indexable() ? 'index, follow, max-image-preview:large' : 'noindex, nofollow' }}">
<meta name="theme-color" content="#000A67">
<link rel="alternate" type="application/rss+xml" title="Mondialito Sports | Actualités" href="{{ route('actualites.flux') }}">

<meta property="og:site_name" content="{{ \App\Support\Seo::SITE }}">
<meta property="og:locale" content="fr_FR">
<meta property="og:type" content="{{ \App\Support\Seo::type() }}">
<meta property="og:title" content="{{ $seoTitre }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoUrl }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta property="og:image:alt" content="{{ $seoTitre }}">
@if ($taille = \App\Support\Seo::tailleImage())
<meta property="og:image:width" content="{{ $taille[0] }}">
<meta property="og:image:height" content="{{ $taille[1] }}">
<meta property="og:image:type" content="image/jpeg">
@endif

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitre }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">

<link rel="icon" href="/favicon.ico?v=4" sizes="any">
<link rel="icon" href="/favicon.svg?v=4" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png?v=4">

@foreach (\App\Support\Seo::blocsJsonLd() as $bloc)
<script type="application/ld+json">{!! json_encode($bloc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endforeach
