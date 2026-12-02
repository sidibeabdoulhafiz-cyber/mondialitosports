<?php

namespace App\Support\Editions;

use App\Models\Croisement;
use App\Models\Tournoi;
use App\Models\Ville;
use App\Services\ArchiveTournoi;

/**
 * 9e édition du Tournoi Mondialito (Toumodi, août 2026), reconstituée d'après les affiches officielles :
 * programme de la phase de groupes, demi-finales, croisements et mur des champions (vainqueur : Tiassalé).
 * Les scores ne figurent pas sur les affiches : les matchs sont enregistrés sans score, à compléter dans
 * « Éditions passées ». Créée en brouillon (invisible) ; ne fait rien si l'édition existe déjà.
 */
class Edition9
{
    public const POULES = [
        'A' => ['Taabo', 'GNV', "N'Guessanbako", 'Les 10 Pros'],
        'B' => ['Kohkô', 'Kokcity', 'Laspalmas', 'Toumodikro'],
        'C' => ['Oumé', 'Chicago', 'Denguele', 'Moubarack'],
        'D' => ['UJSB', 'EP2SO', 'Favelas', 'Tiassalé'],
    ];

    /** [poule, date, heure, équipe 1, équipe 2] */
    public const MATCHS = [
        ['A', '2026-08-02', '15:30', 'Taabo', 'GNV'], ['A', '2026-08-02', '16:30', "N'Guessanbako", 'Les 10 Pros'],
        ['B', '2026-08-03', '15:30', 'Kohkô', 'Kokcity'], ['B', '2026-08-03', '16:30', 'Laspalmas', 'Toumodikro'],
        ['C', '2026-08-04', '15:30', 'Oumé', 'Chicago'], ['C', '2026-08-04', '16:30', 'Denguele', 'Moubarack'],
        ['D', '2026-08-05', '15:30', 'UJSB', 'EP2SO'], ['D', '2026-08-05', '16:30', 'Favelas', 'Tiassalé'],
        ['C', '2026-08-08', '15:30', 'Chicago', 'Denguele'], ['C', '2026-08-08', '16:30', 'Moubarack', 'Oumé'],
        ['B', '2026-08-09', '15:30', 'Kohkô', 'Toumodikro'], ['B', '2026-08-09', '16:30', 'Laspalmas', 'Kokcity'],
        ['A', '2026-08-11', '15:30', 'Taabo', "N'Guessanbako"], ['A', '2026-08-11', '16:30', 'GNV', 'Les 10 Pros'],
        ['D', '2026-08-12', '15:30', 'UJSB', 'Favelas'], ['D', '2026-08-12', '16:30', 'Tiassalé', 'EP2SO'],
        ['C', '2026-08-15', '15:30', 'Moubarack', 'Chicago'], ['C', '2026-08-15', '16:30', 'Oumé', 'Denguele'],
        ['A', '2026-08-16', '15:30', 'GNV', "N'Guessanbako"], ['A', '2026-08-16', '16:30', 'Taabo', 'Les 10 Pros'],
        ['B', '2026-08-18', '15:30', 'Toumodikro', 'Kokcity'], ['B', '2026-08-18', '16:30', 'Kohkô', 'Laspalmas'],
        ['D', '2026-08-19', '15:30', 'EP2SO', 'Favelas'], ['D', '2026-08-19', '16:30', 'UJSB', 'Tiassalé'],
    ];

    /** Tableau final (ordre du tableau) : [phase, date, équipe 1, équipe 2, vainqueur] — d'après l'affiche « Croisements ». */
    public const TABLEAU = [
        ['quart_finale', null, 'Kokcity', 'Taabo', 'Kokcity'],
        ['quart_finale', null, 'Chicago', 'Tiassalé', 'Tiassalé'],
        ['quart_finale', null, 'GNV', 'Toumodikro', 'GNV'],
        ['quart_finale', null, 'Favelas', 'Oumé', 'Favelas'],   // « Djekanou » sur l'affiche, avec le logo d'Oumé
        ['demi_finale', '2026-08-29 16:00', 'Tiassalé', 'Kokcity', 'Tiassalé'],
        ['demi_finale', '2026-08-30 16:00', 'Favelas', 'GNV', 'Favelas'],
        ['finale', null, 'Tiassalé', 'Favelas', 'Tiassalé'],
    ];

    public static function creer(): ?Tournoi
    {
        if (Tournoi::where('est_archive', true)->where('numero_edition', 9)->exists()) {
            return null;
        }
        $s = app(ArchiveTournoi::class);
        $t = $s->creer(['nom' => 'Tournoi Mondialito Toumodi 2026', 'numero_edition' => 9, 'date_debut' => '2026-08-02', 'date_fin' => '2026-08-30',
            'ville_id' => Ville::trouverOuCreer('Toumodi')->getKey(), 'format_competition' => 'poules',
            'description' => '9e édition du Tournoi Mondialito à Toumodi (Krou), du 2 au 30 août 2026 : 16 équipes, 4 poules, puis quarts, demi-finales et finale. #StopÀLImmigrationClandestine']);
        $t->forceFill(['tirage_at' => '2026-07-27 09:00:00', 'tirage_lieu' => 'Toumodi, Ministère des Sports (quartier Rombo, près de l’Hôtel 4 Anges)',
            'max_equipe' => 16, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2])->save();

        $equipes = [];
        foreach (self::POULES as $lettre => $noms) {
            $poule = $s->poule($t, $lettre);
            foreach ($noms as $nom) {
                $equipes[$nom] = $s->equipe($t, $nom, $poule);
            }
        }
        foreach (self::MATCHS as [$lettre, $jour, $heure, $a, $b]) {
            $s->match($t, ['phase' => 'groupes', 'poule_id' => $equipes[$a]->poule_id, 'equipe_domicile_id' => $equipes[$a]->id,
                'equipe_exterieur_id' => $equipes[$b]->id, 'date' => $jour.' '.$heure]);
        }
        foreach (self::TABLEAU as [$phase, $date, $a, $b, $vainqueur]) {
            $f = $s->match($t, ['phase' => $phase, 'equipe_domicile_id' => $equipes[$a]->id, 'equipe_exterieur_id' => $equipes[$b]->id, 'date' => $date]);
            Croisement::where('fixture_id', $f->id)->update(['gagnant_id' => $equipes[$vainqueur]->id]);
        }
        $s->finaliser($t);
        $t->forceFill(['champion_id' => $equipes['Tiassalé']->id, 'date_fin' => '2026-08-30'])->save();

        return $t;
    }
}
