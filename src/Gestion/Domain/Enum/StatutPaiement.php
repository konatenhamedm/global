<?php

namespace App\Gestion\Domain\Enum;

enum StatutPaiement: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case PARTIEL = 'PARTIEL';
    case PAYE = 'PAYE';

    public function libelle(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::PARTIEL => 'Partiel',
            self::PAYE => 'Payé',
        };
    }
}
