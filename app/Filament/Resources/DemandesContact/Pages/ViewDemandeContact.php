<?php

namespace App\Filament\Resources\DemandesContact\Pages;

use App\Filament\Resources\DemandesContact\DemandeContactResource;
use App\Models\DemandeContact;
use App\Models\User;
use App\Services\ContactService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewDemandeContact extends ViewRecord
{
    protected static string $resource = DemandeContactResource::class;

    public function getTitle(): string
    {
        return 'Demande '.$this->getRecord()->reference;
    }

    private function service(): ContactService
    {
        return app(ContactService::class);
    }

    protected function getHeaderActions(): array
    {
        /** @var DemandeContact $d */
        $d = $this->getRecord();

        return [
            Action::make('repondre')->label('Répondre')->icon(Heroicon::OutlinedPaperAirplane)->color('primary')
                ->modalHeading(fn () => 'Répondre à '.$d->nom)
                ->modalDescription(fn () => 'Envoyé à '.$d->email.' avec la référence '.$d->reference.'. Sa réponse arrivera à '.config('mondialito.email').'.')
                ->schema([
                    Textarea::make('texte')->label('Message')->required()->rows(8)->maxLength(5000),
                    FileUpload::make('piece')->label('Pièce jointe (facultative)')->disk('local')->directory('contact-envoi')->storeFiles(false)
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                        ->maxSize(5120)->helperText('PDF, image, Word ou Excel, 5 Mo au plus.'),
                ])
                ->action(function (array $data) use ($d) {
                    $ok = $this->service()->repondre($d, auth()->user(), $data['texte'], $data['piece'] ?? null);
                    $ok ? Notification::make()->success()->title('Réponse envoyée à '.$d->email.'.')->send()
                        : Notification::make()->danger()->title('La réponse n’a pas pu partir.')->body('Elle est gardée dans l’historique ; voyez le journal des e-mails pour l’erreur.')->persistent()->send();
                    $this->refreshFormData([]);
                }),
            Action::make('note')->label('Note interne')->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                ->modalDescription('Visible seulement par l’administration.')
                ->schema([Textarea::make('note')->label('Note')->required()->rows(4)->maxLength(5000)])
                ->action(function (array $data) use ($d) {
                    $this->service()->noter($d, auth()->user(), $data['note']);
                    Notification::make()->success()->title('Note ajoutée.')->send();
                }),
            Action::make('statut')->label('Statut')->icon(Heroicon::OutlinedFlag)->color('gray')
                ->fillForm(fn () => ['statut' => $d->statut])
                ->schema([Select::make('statut')->options(DemandeContact::STATUTS)->required()->native(false)])
                ->action(function (array $data) use ($d) {
                    $this->service()->changerStatut($d, auth()->user(), $data['statut']);
                    Notification::make()->success()->title('Statut : '.$d->fresh()->libelleStatut().'.')->send();
                }),
            Action::make('assigner')->label('Assigner')->icon(Heroicon::OutlinedUserCircle)->color('gray')
                ->fillForm(fn () => ['assigne_a' => $d->assigne_a])
                ->schema([Select::make('assigne_a')->label('Suivie par')->placeholder('Personne')
                    ->options(fn () => User::where('role', 'admin')->orderBy('name')->pluck('name', 'id'))->native(false)])
                ->action(function (array $data) use ($d) {
                    $this->service()->assigner($d, auth()->user(), filled($data['assigne_a'] ?? null) ? (int) $data['assigne_a'] : null);
                    Notification::make()->success()->title('Assignation enregistrée.')->send();
                }),
        ];
    }
}
