<?php

namespace App\Gestion\Domain\Repository;

use App\Gestion\Domain\Model\CommandeImpression;

interface CommandeImpressionRepository
{
    public function save(CommandeImpression $e): void;

    /** @throws \App\Gestion\Domain\Exception\NotFoundException */
    public function get(int $id): CommandeImpression;

    public function prochainNumero(\DateTimeImmutable $now): string;

    /** @param array{q?:string,statutPose?:string,statutPaiement?:string,clientId?:int,panneauId?:int} $filtres @return array{items:list<CommandeImpression>, count:int} */
    public function rechercher(array $filtres, int $page, int $taille): array;
}
