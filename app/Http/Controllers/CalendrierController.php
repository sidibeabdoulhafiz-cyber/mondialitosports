<?php

namespace App\Http\Controllers;

use App\Models\Poule;
use App\Models\Tournoi;
use App\Services\AfficheCalendrier;

/** Affiche « Calendrier des matchs de poules » : image (une page) ou PDF (toutes les pages). */
class CalendrierController extends Controller
{
    public function image(Tournoi $tournoi, AfficheCalendrier $affiche)
    {
        [$poule, $pages] = $this->preparer($tournoi, $affiche);
        $n = max(1, min(count($pages), request()->integer('page', 1)));
        abort_unless($pages, 404);
        $nom = $affiche->nomFichier($tournoi, $poule).(count($pages) > 1 ? '-page-'.$n : '').'.jpg';
        $entetes = ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=3600'];

        return request()->boolean('telecharger') ? response()->download($pages[$n - 1], $nom, $entetes) : response()->file($pages[$n - 1], $entetes);
    }

    public function pdf(Tournoi $tournoi, AfficheCalendrier $affiche)
    {
        [$poule] = $this->preparer($tournoi, $affiche);
        $pdf = $affiche->pdf($tournoi, $poule);
        abort_unless($pdf, 404);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => (request()->boolean('telecharger') ? 'attachment' : 'inline').'; filename="'.$affiche->nomFichier($tournoi, $poule).'.pdf"',
        ]);
    }

    private function preparer(Tournoi $tournoi, AfficheCalendrier $affiche): array
    {
        abort_unless($tournoi->estPublic() || auth()->user()?->estAdmin(), 404);
        $poule = request()->filled('poule') ? Poule::where('tournoi_id', $tournoi->id)->findOrFail(request()->integer('poule')) : null;

        return [$poule, $affiche->pages($tournoi, $poule)];
    }
}
