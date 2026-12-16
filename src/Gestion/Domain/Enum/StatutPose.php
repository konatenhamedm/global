<?php

namespace App\Gestion\Domain\Enum;

enum StatutPose: string
{
    case A_PLANIFIER = 'A_PLANIFIER';
    case PLANIFIEE = 'PLANIFIEE';
    case POSEE = 'POSEE';
    case RETIREE = 'RETIREE';

    public function libelle(): string
    {
        return match ($this) {
            self::A_PLANIFIER => 'À planifier',
            self::PLANIFIEE => 'Planifiée',
            self::POSEE => 'Posée',
            self::RETIREE => 'Retirée',
        };
    }
}
