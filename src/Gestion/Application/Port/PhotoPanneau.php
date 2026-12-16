<?php

namespace App\Gestion\Application\Port;

/** Photo d'identification d'un panneau (vignette du catalogue, partagée avec le site public). */
interface PhotoPanneau
{
    /** Remplace la photo principale du panneau ; renvoie son chemin relatif à uploads/ (ex. media_deeps/gf-001.jpg). */
    public function definir(int $panneauId, string $cheminTemporaire, string $extension): string;
}
