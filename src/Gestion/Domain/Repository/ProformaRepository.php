<?php

namespace App\Gestion\Domain\Repository;

use App\Gestion\Domain\Model\Proforma;

interface ProformaRepository
{
    public function save(object $proforma): void;

    public function get(int $id): Proforma;

    public function supprimer(Proforma $proforma): void;

    public function prochainNumero(\DateTimeImmutable $now): string;

    /** @param array<string,mixed> $filtres q, type, clientId @return array{items:list<Proforma>, count:int} */
    public function rechercher(array $filtres, int $page, int $taille): array;
}
