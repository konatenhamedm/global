<?php

namespace App\Gestion\Domain\Repository;

use App\Gestion\Domain\Model\RapportPose;

interface RapportPoseRepository
{
    public function save(RapportPose $e): void;

    /** @throws \App\Gestion\Domain\Exception\NotFoundException */
    public function get(int $id): RapportPose;

    public function prochainNumero(\DateTimeImmutable $now): string;

    /** @param array{q?:string,etat?:string,clientId?:int} $filtres etat: A_ENVOYER|ATTENTE_VALIDATION|VALIDE @return array{items:list<RapportPose>, count:int} */
    public function rechercher(array $filtres, int $page, int $taille): array;
}
