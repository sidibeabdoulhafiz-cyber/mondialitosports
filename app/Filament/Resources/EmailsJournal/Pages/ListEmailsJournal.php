<?php

namespace App\Filament\Resources\EmailsJournal\Pages;

use App\Filament\Resources\EmailsJournal\EmailJournalResource;
use Filament\Resources\Pages\ListRecords;

class ListEmailsJournal extends ListRecords
{
    protected static string $resource = EmailJournalResource::class;

    public function getSubheading(): ?string
    {
        return 'E-mails remis par le site au service d’envoi (Brevo), et échecs avec leur cause. La délivrance finale et les ouvertures se suivent dans le tableau de bord Brevo. Les réponses des destinataires arrivent dans la boîte '.config('mondialito.email').' : Brevo n’est pas une boîte de réception.';
    }
}
