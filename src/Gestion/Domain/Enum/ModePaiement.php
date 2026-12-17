<?php

namespace App\Gestion\Domain\Enum;

enum ModePaiement: string
{
    case VIREMENT = 'VIREMENT';
    case CHEQUE = 'CHEQUE';
    case ESPECES = 'ESPECES';
    case MOBILE_MONEY = 'MOBILE_MONEY';
    case AUTRE = 'AUTRE';

    public function libelle(): string
    {
        return match ($this) {
            self::VIREMENT => 'Virement',
            self::CHEQUE => 'Chèque',
            self::ESPECES => 'Espèces',
            self::MOBILE_MONEY => 'Mobile money',
            self::AUTRE => 'Autre',
        };
    }
}
