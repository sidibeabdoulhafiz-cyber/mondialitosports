<?php

namespace App\Enums;

enum StatutPaiement: string implements \Filament\Support\Contracts\HasLabel, \Filament\Support\Contracts\HasColor
{
    case EnAttente = 'en_attente';           // créé, en attente du paiement et du justificatif
    case EnVerification = 'en_verification'; // justificatif envoyé, à vérifier par un administrateur
    case Valide = 'valide';
    case Refuse = 'refuse';                  // le client peut renvoyer un justificatif
    case Annule = 'annule';

    public function label(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente de paiement',
            self::EnVerification => 'En cours de vérification',
            self::Valide => 'Paiement validé',
            self::Refuse => 'Justificatif refusé',
            self::Annule => 'Annulé',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EnAttente => 'gray',
            self::EnVerification => 'warning',
            self::Valide => 'success',
            self::Refuse => 'danger',
            self::Annule => 'gray',
        };
    }
}
