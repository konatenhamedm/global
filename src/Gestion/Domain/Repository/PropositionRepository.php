<?php

namespace App\Gestion\Domain\Repository;

use App\Gestion\Domain\Model\PropositionCommerciale;

interface PropositionRepository
{
    public function save(PropositionCommerciale $e): void;

    /** @throws \App\Gestion\Domain\Exception\NotFoundException */
    public function get(int $id): PropositionCommerciale;

    public function prochaineReference(\DateTimeImmutable $now): string;

    /** @param array{q?:string,statut?:string,clientId?:int} $filtres @return array{items:list<PropositionCommerciale>, count:int} */
    public function rechercher(array $filtres, int $page, int $taille): array;
}
