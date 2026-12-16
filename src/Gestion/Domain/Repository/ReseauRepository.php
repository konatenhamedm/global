<?php

namespace App\Gestion\Domain\Repository;

use App\Gestion\Domain\Model\Reseau;

interface ReseauRepository
{
    public function save(Reseau $r): void;

    public function remove(Reseau $r): void;

    public function get(int $id): Reseau;

    public function findByCode(string $code): ?Reseau;

    /** @return list<Reseau> triés par ordre puis libellé */
    public function all(): array;

    /** Nombre de fiches panneau rattachées au réseau. */
    public function nombrePanneaux(string $code): int;
}
