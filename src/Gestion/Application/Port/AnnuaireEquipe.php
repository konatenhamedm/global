<?php

namespace App\Gestion\Application\Port;

/** Comptes du personnel Global autorisés dans le backoffice. */
interface AnnuaireEquipe
{
    /** @return list<array{id:int,email:string,nom:string,role:string}> */
    public function lister(): array;

    /** @return array{id:int,email:string,nom:string,role:string} */
    public function creer(string $email, string $nom, string $prenoms, string $motDePasse, string $role): array;

    public function changerRole(int $userId, string $role): void;

    public function reinitialiserMotDePasse(int $userId, string $motDePasse): void;
}
