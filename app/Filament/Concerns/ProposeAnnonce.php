<?php

namespace App\Filament\Concerns;

use App\Filament\Support\ChampImage;
use App\Models\Fixture;
use App\Services\AnnonceChangement;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * Pages de modification (tournoi, match) : après « Enregistrer », si une information utile au public a changé
 * (date, heure, lieu…), une fenêtre propose de créer une annonce déjà rédigée. Facultatif : « Non, passer ».
 */
trait ProposeAnnonce
{
    /** Valeurs avant l'enregistrement (pour décrire le changement). */
    protected array $valeursAvant = [];

    /** Annonce préparée après l'enregistrement (titre, texte, dates, lien…). */
    public ?array $annoncePreparee = null;

    protected function beforeSave(): void
    {
        $champs = $this->record instanceof Fixture ? AnnonceChangement::CHAMPS_MATCH : AnnonceChangement::CHAMPS_TOURNOI;
        $this->valeursAvant = collect($champs)->mapWithKeys(fn ($c) => [$c => $this->record->getRawOriginal($c)])->all();
    }

    protected function afterSave(): void
    {
        $this->annoncePreparee = app(AnnonceChangement::class)->preparer($this->record->fresh(), $this->valeursAvant);
        if ($this->annoncePreparee) {
            $this->mountAction('annoncerChangement');
        }
    }

    protected function actionAnnoncerChangement(): Action
    {
        return Action::make('annoncerChangement')->label('Créer une annonce')->icon(Heroicon::OutlinedMegaphone)->color('gray')
            ->visible(fn () => (bool) $this->annoncePreparee)
            ->modalIcon(Heroicon::OutlinedMegaphone)
            ->modalHeading('Voulez-vous créer une annonce pour informer les utilisateurs de cette modification ?')
            ->modalDescription('Tout est déjà rédigé : vérifiez le texte, ajoutez une image si vous voulez, puis validez.')
            ->modalWidth('2xl')
            ->fillForm(fn () => [
                'type' => 'actualite',
                'titre' => $this->annoncePreparee['titre'] ?? '',
                'texte' => $this->annoncePreparee['texte'] ?? '',
                'statut' => 'publie',
            ])
            ->schema(fn () => [
                Text::make(new HtmlString('<span class="font-semibold">Concerne :</span> '.e($this->annoncePreparee['cible'] ?? '')
                    .(! empty($this->annoncePreparee['nouvelle']) ? '<br><span class="font-semibold">Ancienne date :</span> '.e($this->annoncePreparee['ancienne'] ?? 'aucune')
                        .'<br><span class="font-semibold">Nouvelle date :</span> '.e($this->annoncePreparee['nouvelle']) : ''))),
                Radio::make('type')->label('Publier comme')->inline()->required()
                    ->options(['actualite' => 'Actualité (page Actualités)', 'annonce' => 'Annonce (encart sur l’accueil et le tournoi)']),
                TextInput::make('titre')->label('Titre')->required()->maxLength(120),
                Textarea::make('texte')->label('Texte')->required()->rows(4)->maxLength(1000),
                ChampImage::paysage('image', 'actualites')->label('Image (facultative)')
                    ->helperText('Sans image, un visuel aux couleurs Mondialito est créé automatiquement.'),
                Radio::make('statut')->label('Statut')->inline()->required()->options(['publie' => 'Publié', 'brouillon' => 'Brouillon']),
            ])
            ->modalSubmitActionLabel('Oui, créer l’annonce')
            ->modalCancelActionLabel('Non, passer')
            ->action(function (array $data) {
                $cree = app(AnnonceChangement::class)->creer($this->record->fresh(), $data, $this->annoncePreparee);
                $actualite = $cree instanceof \App\Models\Actualite;
                Notification::make()->success()
                    ->title(($actualite ? 'Actualité' : 'Annonce').' '.($data['statut'] === 'publie' ? 'publiée' : 'enregistrée en brouillon').'.')
                    ->actions([
                        Action::make('voir')->label($actualite ? 'Ouvrir l’actualité' : 'Ouvrir les annonces')->url($actualite
                            ? \App\Filament\Resources\Actualites\ActualiteResource::getUrl('edit', ['record' => $cree])
                            : \App\Filament\Resources\Annonces\AnnonceResource::getUrl()),
                    ])->send();
                $this->annoncePreparee = null;
            });
    }
}
