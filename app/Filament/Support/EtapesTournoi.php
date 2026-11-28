<?php

namespace App\Filament\Support;

use App\Filament\Pages\Classements;
use App\Filament\Pages\PhasesFinales;
use App\Filament\Pages\Poules;
use App\Filament\Resources\Equipes\EquipeResource;
use App\Filament\Resources\Fixtures\FixtureResource;
use App\Models\Tournoi;

/**
 * Où en est un tournoi : 6 étapes (paramétrage → clôture), leurs chiffres et l'outil à ouvrir.
 * Affiché sur la vue d'ensemble du tournoi dans le back-office.
 */
final class EtapesTournoi
{
    public static function compteurs(Tournoi $t): array
    {
        $groupes = fn ($q) => $q->whereHas('phase', fn ($p) => $p->where('type', 'groupes'));
        $finale = fn ($q) => $q->whereHas('phase', fn ($p) => $p->where('type', '!=', 'groupes'));

        return [
            'approuvees' => $t->equipes()->where('statut', 'approuve')->count(),
            'en_attente' => $t->equipes()->where('statut', 'en_attente')->count(),
            'poules' => $t->poules()->count(),
            'sans_poule' => $t->equipes()->where('statut', 'approuve')->whereNull('poule_id')->count(),
            'matchs_poule' => $groupes($t->fixtures())->count(),
            'joues_poule' => $groupes($t->fixtures())->where('statut', 'termine')->count(),
            'matchs_finale' => $finale($t->fixtures())->count(),
            'joues_finale' => $finale($t->fixtures())->where('statut', 'termine')->count(),
            'croisements' => $t->croisements()->count(),
        ];
    }

    /** @return array<int, array{titre:string, detail:string, etat:string, action:?string, url:?string}> */
    public static function pour(Tournoi $t): array
    {
        $c = self::compteurs($t);
        $s = $t->statut->value;
        $q = ['tournoi' => $t->id];
        $filtre = ['filters' => ['tournoi_id' => ['value' => $t->id]]];

        $etapes = [
            ['Paramétrage', $s === 'brouillon' ? 'Brouillon : invisible sur le site.' : ($s === 'annule' ? 'Tournoi annulé.' : 'Publié sur le site.'),
                $s !== 'brouillon', $s === 'brouillon' ? 'Ouvrez les inscriptions depuis le bouton « Statut ».' : null, null],
            ['Inscriptions', $c['approuvees'].' équipe'.($c['approuvees'] > 1 ? 's' : '').' sur '.$t->max_equipe.($c['en_attente'] ? ' · '.$c['en_attente'].' à valider' : ''),
                $c['approuvees'] >= 2 && $c['en_attente'] === 0 && $s !== 'ouvert', $c['en_attente'] ? 'Valider les inscriptions' : null,
                EquipeResource::getUrl('index', $filtre)],
            ['Poules et tirage', $c['poules'] ? $c['poules'].' poule'.($c['poules'] > 1 ? 's' : '').($c['sans_poule'] ? ' · '.$c['sans_poule'].' équipe(s) sans poule' : ' · équipes placées') : 'Aucune poule',
                $c['poules'] > 0 && $c['sans_poule'] === 0, 'Ouvrir les poules', Poules::getUrl($q)],
            ['Matchs de poule', $c['matchs_poule'] ? $c['joues_poule'].' joué(s) sur '.$c['matchs_poule'] : 'Pas encore générés',
                $c['matchs_poule'] > 0 && $c['joues_poule'] === $c['matchs_poule'], $c['matchs_poule'] ? 'Saisir les résultats' : 'Générer les matchs',
                $c['matchs_poule'] ? FixtureResource::getUrl('index', $filtre) : Poules::getUrl($q)],
            ['Phase finale', $c['matchs_finale'] ? $c['joues_finale'].' joué(s) sur '.$c['matchs_finale'] : ($c['croisements'] ? 'Croisements prêts' : 'Après les poules'),
                $s === 'termine' || ($c['matchs_finale'] > 0 && $c['joues_finale'] === $c['matchs_finale']), 'Ouvrir les phases finales', PhasesFinales::getUrl($q)],
            ['Clôture', $s === 'termine' ? 'Tournoi terminé.' : 'Quand la finale est jouée.', $s === 'termine', null, Classements::getUrl($q)],
        ];

        $sortie = [];
        $courant = null;
        foreach ($etapes as $i => [$titre, $detail, $fait, $action, $url]) {
            $etat = $fait ? 'fait' : ($courant === null ? 'en_cours' : 'a_venir');
            if (! $fait && $courant === null) {
                $courant = $i;
            }
            $sortie[] = compact('titre', 'detail', 'etat', 'action', 'url');
        }

        return $sortie;
    }
}
