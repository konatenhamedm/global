<?php

namespace App\Gestion\Domain\Enum;

enum CibleRelance: string
{
    case CONTRAT = 'CONTRAT';
    case PROPOSITION = 'PROPOSITION';
    case RAPPORT_POSE = 'RAPPORT_POSE';
}
