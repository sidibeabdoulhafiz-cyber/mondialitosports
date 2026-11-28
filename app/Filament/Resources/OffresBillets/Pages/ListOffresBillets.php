<?php

namespace App\Filament\Resources\OffresBillets\Pages;

use App\Enums\RoleUser;
use App\Filament\Resources\OffresBillets\OffreBilletResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListOffresBillets extends ListRecords
{
    protected static string $resource = OffreBilletResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('agents')->label('Agents de contrôle')->icon(Heroicon::OutlinedQrCode)->color('gray')
                ->modalHeading('Agents de contrôle à l’entrée')
                ->modalDescription(function () {
                    $agents = User::where('role', RoleUser::Controleur)->orderBy('name')->pluck('name')->implode(', ');

                    return 'Ils scannent les QR codes des billets avec leur téléphone. Actuellement : '.($agents ?: 'aucun').'. Pour retirer un agent : Réglages → Utilisateurs.';
                })
                ->schema([TextInput::make('email')->label('E-mail du compte à nommer agent')->email()->required()
                    ->helperText('La personne doit d’abord créer son compte sur le site.')])
                ->modalSubmitActionLabel('Nommer agent')
                ->action(function (array $data, Action $action) {
                    $u = User::where('email', strtolower(trim($data['email'])))->first();
                    if (! $u) {
                        Notification::make()->danger()->title('Aucun compte avec cet e-mail.')->send();
                        $action->halt();
                    }
                    if ($u->estAdmin()) {
                        Notification::make()->warning()->title('Ce compte est administrateur : il peut déjà contrôler les billets.')->send();

                        return;
                    }
                    $u->forceFill(['role' => RoleUser::Controleur])->save();
                    Notification::make()->success()->title($u->name.' peut maintenant contrôler les billets.')->send();
                }),
            Action::make('controle')->label('Contrôle des billets')->icon(Heroicon::OutlinedCamera)->color('gray')
                ->url(route('billets.controle.index'))->openUrlInNewTab(),
            CreateAction::make()->label('Nouvelle offre'),
        ];
    }
}
