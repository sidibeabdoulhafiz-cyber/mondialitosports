<?php

namespace App\Http\Controllers;

use App\Models\Actualite;
use App\Models\Fixture;
use App\Services\VisuelPartage;
use Illuminate\Support\Str;

/**
 * Visuels de partage (JPEG) : miniature des liens partagés et affiche à télécharger.
 * ?telecharger=1 : téléchargement avec un nom de fichier lisible.
 */
class VisuelController extends Controller
{
    public function match(Fixture $fixture, string $format, VisuelPartage $visuels)
    {
        abort_if($fixture->est_publie === false && ! auth()->user()?->estAdmin(), 404);
        $nom = 'match-'.Str::slug(($fixture->equipeDomicile?->nom ?? 'equipe').'-'.($fixture->equipeExterieur?->nom ?? 'equipe'));

        return $this->repondre($visuels->match($fixture, $format), $nom.'-'.$format);
    }

    /** Résumé du match en PDF (A4) : score, buteurs, cartons, lieu, arbitre. */
    public function resume(Fixture $fixture, \App\Services\ResumeMatch $resume)
    {
        abort_if($fixture->est_publie === false && ! auth()->user()?->estAdmin(), 404);
        abort_unless(($fixture->statut?->value ?? $fixture->statut) === 'termine' || auth()->user()?->estAdmin(), 404);
        $pdf = $resume->pdf($fixture);
        abort_unless($pdf, 503, 'La création du PDF est indisponible sur ce serveur (extension GD).');
        $nom = 'resume-'.Str::slug(($fixture->equipeDomicile?->nom ?? 'equipe').'-'.($fixture->equipeExterieur?->nom ?? 'equipe'));

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => (request()->boolean('telecharger') ? 'attachment' : 'inline').'; filename="mondialito-'.$nom.'.pdf"',
            'Cache-Control' => 'public, max-age=600']);
    }

    public function actualite(Actualite $actualite, string $format, VisuelPartage $visuels)
    {
        abort_unless(Actualite::publiees()->whereKey($actualite->id)->exists() || auth()->user()?->estAdmin(), 404);

        return $this->repondre($visuels->actualite($actualite, $format), 'actualite-'.Str::limit($actualite->slug, 60, '').'-'.$format);
    }

    private function repondre(?string $chemin, string $nom)
    {
        if (! $chemin) {
            return redirect(asset('images/partage-defaut.jpg'));   // GD absent : image de partage par défaut
        }
        $entetes = ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=86400'];

        return request()->boolean('telecharger')
            ? response()->download($chemin, 'mondialito-'.$nom.'.jpg', $entetes)
            : response()->file($chemin, $entetes);
    }
}
