<?php

namespace App\Gestion\Domain\Enum;

/** Les trois prises de vue exigées par panneau dans le rapport de pose. */
enum TypePhoto: string
{
    case PRES = 'PRES';
    case MI_CHEMIN = 'MI_CHEMIN';
    case LOIN = 'LOIN';

    public function libelle(): string
    {
        return match ($this) {
            self::PRES => 'Photo de près',
            self::MI_CHEMIN => 'Photo à mi-chemin',
            self::LOIN => 'Photo de loin',
        };
    }
}
