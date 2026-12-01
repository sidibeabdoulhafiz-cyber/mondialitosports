{{--
    Page d'erreur Mondialito (403, 404, 419, 429, 500, 503…) : autonome (styles intégrés), pour s'afficher
    même quand le site, le style ou la base de données ne répondent pas. Propose toujours des pages qui fonctionnent.
--}}
@php
    $code = (int) ($code ?? 500);
    [$titre, $texte] = match ($code) {
        401 => ['Connexion nécessaire', 'Connectez-vous pour accéder à cette page.'],
        402 => ['Paiement nécessaire', 'Cette page demande un paiement. Retrouvez vos achats dans Mon espace.'],
        403 => ['Accès réservé', 'Cette page n’est pas accessible avec votre compte. Si vous pensez que c’est une erreur, contactez-nous.'],
        404 => ['Page introuvable', 'Cette page n’existe pas ou a été déplacée. Le lien est peut-être ancien.'],
        405 => ['Action impossible', 'Cette action ne peut pas être faite depuis cette page.'],
        410 => ['Page retirée', 'Ce contenu n’est plus disponible.'],
        419 => ['Page expirée', 'Vous êtes resté longtemps sur la page. Rechargez-la, puis recommencez.'],
        429 => ['Trop de tentatives', 'Patientez une minute, puis réessayez.'],
        503 => ['Mise à jour en cours', 'Le site est en cours d’amélioration. Revenez dans quelques minutes.'],
        default => $code >= 500
            ? ['Petit souci de notre côté', 'Une erreur s’est produite. Nous sommes prévenus. Réessayez dans un instant.']
            : ['Page indisponible', 'Cette page n’est pas disponible pour le moment.'],
    };

    // Liens vers des pages qui fonctionnent ; tout est protégé (la base de données peut être en panne)
    $accueil = url('/');
    $tournoi = null;
    $connecte = false;
    try { $connecte = auth()->check(); } catch (\Throwable) {}
    if ($code !== 503) {
        try { $t = \App\Models\Tournoi::actif(); $tournoi = $t ? route('tournois.show', $t) : null; } catch (\Throwable) {}
    }
    $lien = fn (string $nom, string $secours) => rescue(fn () => route($nom), $secours, false);
    $espace = $lien('compte', url('/mon-espace'));
    $connexion = $lien('login', url('/login'));
    $contact = $lien('contact', url('/contact'));
    // Un seul bouton jaune : « Réessayer » ou « Se connecter » s'ils existent, sinon le tournoi, sinon l'accueil
    $dejaPrincipal = in_array($code, [419, 429, 500, 503], true) || $code > 500 || $code === 401 || ($code === 403 && ! $connecte);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $titre }} | Mondialito Sports</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}?v=4" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=4" sizes="48x48">
    <style>
        *{box-sizing:border-box}html,body{margin:0}
        body{min-height:100vh;display:flex;flex-direction:column;background:#000A67;color:#fff;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;-webkit-text-size-adjust:100%}
        main{flex:1;display:flex;align-items:center;justify-content:center;padding:32px 16px}
        .carte{width:100%;max-width:520px;text-align:center}
        .logo{height:52px;width:auto;margin:0 auto 28px;display:block}
        .code{display:inline-block;background:#FEF503;color:#000A67;font-weight:800;border-radius:999px;padding:4px 14px;font-size:14px;letter-spacing:.04em}
        h1{font-size:clamp(28px,7vw,40px);line-height:1.1;margin:16px 0 10px}
        p{color:rgba(255,255,255,.82);font-size:17px;line-height:1.55;margin:0 auto;max-width:420px}
        .boutons{display:grid;gap:10px;margin-top:28px}
        @media(min-width:520px){.boutons{grid-template-columns:1fr 1fr}.boutons .plein{grid-column:1/-1}}
        a,button{display:flex;align-items:center;justify-content:center;gap:8px;min-height:48px;border-radius:999px;font-weight:700;font-size:16px;text-decoration:none;cursor:pointer;border:0;font-family:inherit}
        .principal{background:#FEF503;color:#000A67}.principal:hover{filter:brightness(.95)}
        .secondaire{background:rgba(255,255,255,.1);color:#fff;box-shadow:inset 0 0 0 1px rgba(255,255,255,.3)}.secondaire:hover{background:rgba(255,255,255,.18)}
        a:focus-visible,button:focus-visible{outline:3px solid #FEF503;outline-offset:3px}
        footer{padding:20px 16px;text-align:center;font-size:13px;color:rgba(255,255,255,.6)}footer a{display:inline;min-height:0;color:#fff;font-weight:600}
    </style>
</head>
<body>
<main>
    <div class="carte">
        <img class="logo" src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" width="115" height="52">
        <span class="code">Erreur {{ $code }}</span>
        <h1>{{ $titre }}</h1>
        <p>{{ $texte }}</p>
        <div class="boutons">
            @if (in_array($code, [419, 429, 500, 503], true) || $code > 500)
                <button type="button" class="principal plein" onclick="location.reload()">Réessayer</button>
            @elseif ($code === 401 || ($code === 403 && ! $connecte))
                <a class="principal plein" href="{{ $connexion }}">Se connecter</a>
            @endif
            @if ($tournoi)
                <a class="{{ $dejaPrincipal ? 'secondaire' : 'principal' }}" href="{{ $tournoi }}">Tournoi en cours</a>
            @endif
            <a class="{{ $tournoi || $dejaPrincipal ? 'secondaire' : 'principal' }}" href="{{ $accueil }}">Accueil du site</a>
            @if ($connecte)
                <a class="secondaire" href="{{ $espace }}">Mon espace</a>
            @endif
            <button type="button" class="secondaire" onclick="history.length > 1 ? history.back() : location.assign('{{ $accueil }}')">Page précédente</button>
        </div>
    </div>
</main>
<footer>Besoin d’aide ? <a href="{{ $contact }}">Contactez Mondialito Sports</a></footer>
</body>
</html>
