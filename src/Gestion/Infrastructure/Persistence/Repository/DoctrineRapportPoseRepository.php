<?php

namespace App\Gestion\Infrastructure\Persistence\Repository;

use App\Gestion\Domain\Model\RapportPose;
use App\Gestion\Domain\Repository\RapportPoseRepository;

final class DoctrineRapportPoseRepository extends DoctrineBase implements RapportPoseRepository
{
    protected function classe(): string { return RapportPose::class; }
    protected function libelle(): string { return 'Rapport de pose'; }
    public function save(object $e): void { parent::save($e); }
    public function get(int $id): RapportPose { return parent::get($id); }
    public function prochainNumero(\DateTimeImmutable $now): string { return parent::numeroSuivant('numero', 'RP', $now); }

    public function rechercher(array $filtres, int $page, int $taille): array
    {
        $qb = $this->em->createQueryBuilder()->select('e')->from(RapportPose::class, 'e')->orderBy('e.id', 'DESC');
        if (!empty($filtres['q'])) {
            $qb->andWhere('LOWER(e.numero) LIKE LOWER(:q) OR LOWER(e.clientNom) LIKE LOWER(:q)')->setParameter('q', '%'.$filtres['q'].'%');
        }
        match ($filtres['etat'] ?? null) {
            'A_ENVOYER' => $qb->andWhere('e.envoyeLe IS NULL'),
            'ATTENTE_VALIDATION' => $qb->andWhere('e.envoyeLe IS NOT NULL AND e.valideLe IS NULL'),
            'VALIDE' => $qb->andWhere('e.valideLe IS NOT NULL'),
            default => null,
        };
        if (!empty($filtres['clientId'])) {
            $qb->andWhere('e.clientId = :c')->setParameter('c', (int) $filtres['clientId']);
        }

        return $this->paginer($qb, $page, $taille);
    }
}
