<?php

namespace App\Gestion\Application\Port;

/** Utilisateur courant (injecté par la couche UI, sans dépendance à Symfony Security dans les cas d'usage). */
final readonly class Utilisateur
{
    /** @param list<string> $roles */
    public function __construct(public int $id, public string $email, public string $nom, public array $roles)
    {
    }
}
