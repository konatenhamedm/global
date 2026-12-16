<?php

namespace App\Gestion\Application\Port;

/** Création et modification des clients (fiches du site public). */
interface EditionClient
{
    /** @param array{entreprise:string, contact:?string, email:?string, telephone:?string, adresse:?string} $d */
    public function creer(array $d): int;

    /** @param array{entreprise:string, contact:?string, email:?string, telephone:?string, adresse:?string} $d */
    public function modifier(int $clientId, array $d): void;
}
