<?php

namespace App\Gestion\Domain\Enum;

enum StatutContrat: string
{
    /** Saisi, pas encore envoyé au client. */
    case BROUILLON = 'BROUILLON';
    /** Envoyé : en attente de signature du client — déclenche des relances. */
    case EN_ATTENTE = 'EN_ATTENTE';
    case SIGNE = 'SIGNE';
    case ANNULE = 'ANNULE';

    public function libelle(): string
    {
        return match ($this) {
            self::BROUILLON => 'Brouillon',
            self::EN_ATTENTE => 'En attente de signature',
            self::SIGNE => 'Signé',
            self::ANNULE => 'Annulé',
        };
    }
}
