<?php

namespace App\Filament\Resources\Tournois\Pages;

use App\Filament\Resources\Tournois\TournoiResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTournoi extends CreateRecord
{
    protected static string $resource = TournoiResource::class;

    /**
     * Affiche lue (texte lu dans le navigateur et, si la lecture intelligente est activée, l'image réduite) :
     * les informations trouvées remplissent le formulaire, l'administrateur vérifie puis complète.
     */
    public function lireAffiche(?string $texte, ?string $image = null): array
    {
        $r = app(\App\Services\LectureAffiche::class)->lire($texte, $image);
        $champs = $r['champs'];
        if (! $champs) {
            \Filament\Notifications\Notification::make()->warning()->title('Aucune information lisible sur cette affiche.')
                ->body('Essayez une image plus nette, ou remplissez le formulaire à la main.')->send();

            return [];
        }
        $this->form->fill(array_merge($this->form->getRawState(), $champs));
        $libelles = ['nom' => 'nom', 'description' => 'présentation', 'ville_id' => 'ville', 'date_debut' => 'début', 'date_fin' => 'fin',
            'montant_inscription' => 'frais d’inscription', 'prix_licence' => 'prix de la licence', 'max_equipe' => 'nombre d’équipes',
            'parrain' => 'parrain', 'organisateur' => 'propriétaire', 'tirage_at' => 'tirage au sort', 'tirage_lieu' => 'lieu du tirage'];
        $trouves = array_values(array_intersect_key($libelles, $champs));
        \Filament\Notifications\Notification::make()->success()->title(count($trouves).' information(s) remplie(s) depuis l’affiche')
            ->body(ucfirst(implode(', ', $trouves)).'. Vérifiez-les, puis complétez le reste.')->send();

        return array_keys($champs);
    }

    protected function getRedirectUrl(): string
    {
        return TournoiResource::getUrl('view', ['record' => $this->record]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! empty($data['est_mondialito'])) {
            $data['organisateur'] = null;
        }

        return $data;
    }
}
