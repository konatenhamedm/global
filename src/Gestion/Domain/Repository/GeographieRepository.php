<?php

namespace App\Gestion\Domain\Repository;

use App\Gestion\Domain\Model\Pays;
use App\Gestion\Domain\Model\Ville;

/** Pays et villes (paramétrage géographique). */
interface GeographieRepository
{
    public function savePays(Pays $p): void;

    public function removePays(Pays $p): void;

    public function getPays(int $id): Pays;

    public function findPaysByCode(string $code): ?Pays;

    /** @return list<Pays> */
    public function allPays(): array;

    public function saveVille(Ville $v): void;

    public function removeVille(Ville $v): void;

    public function getVille(int $id): Ville;

    /** @return list<Ville> */
    public function villes(?int $paysId = null): array;

    public function villeExiste(int $paysId, string $nom, ?int $sauf = null): bool;

    public function nombreVilles(int $paysId): int;

    public function nombreReseaux(int $paysId): int;
}
