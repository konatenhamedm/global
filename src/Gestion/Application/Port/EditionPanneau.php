<?php

namespace App\Gestion\Application\Port;

/** Création et modification des panneaux du catalogue (partagé avec le site public). */
interface EditionPanneau
{
    /** @param array{reference:string, commune:?string, localisation:?string, tailleId:?int, illuminationId:?int, surfaceM2:?float, tarifMensuelHt:?int, gpsLat:?string, gpsLong:?string, faces?:?list<array{id:?int, numFace:string, prix:int, etat:string, legende:?string}>} $d */
    public function creer(array $d): int;

    /** @param array{reference:string, commune:?string, localisation:?string, tailleId:?int, illuminationId:?int, surfaceM2:?float, tarifMensuelHt:?int, gpsLat:?string, gpsLong:?string, faces?:?list<array{id:?int, numFace:string, prix:int, etat:string, legende:?string}>} $d */
    public function modifier(int $panneauId, array $d): void;

    /** Retire le panneau du catalogue actif (il reste en base pour l'historique des contrats). */
    public function archiver(int $panneauId): void;
}
