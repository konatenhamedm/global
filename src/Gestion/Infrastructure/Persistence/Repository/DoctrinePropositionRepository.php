<?php

namespace App\Gestion\Infrastructure\Persistence\Repository;

use App\Gestion\Domain\Enum\StatutProposition;
use App\Gestion\Domain\Model\PropositionCommerciale;
use App\Gestion\Domain\Repository\PropositionRepository;

final class DoctrinePropositionRepository extends DoctrineBase implements PropositionRepository
{
    protected function classe(): string { return PropositionCommerciale::class; }
    protected function libelle(): string { return 'Proposition'; }
    public function save(object $e): void { parent::save($e); }
    public function get(int $id): PropositionCommerciale { return parent::get($id); }
    public function prochaineReference(\DateTimeImmutable $now): string { return parent::numeroSuivant('reference', 'PROP', $now); }

    public function rechercher(array $filtres, int $page, int $taille): array
    {
        $qb = $this->em->createQueryBuilder()->select('e')->from(PropositionCommerciale::class, 'e')->orderBy('e.id', 'DESC');
        if (!empty($filtres['q'])) {
            $qb->andWhere('LOWER(e.reference) LIKE LOWER(:q) OR LOWER(e.clientNom) LIKE LOWER(:q) OR LOWER(e.objet) LIKE LOWER(:q)')->setParameter('q', '%'.$filtres['q'].'%');
        }
        if (!empty($filtres['statut'])) {
            $qb->andWhere('e.statut = :st')->setParameter('st', StatutProposition::from($filtres['statut']));
        }
        if (!empty($filtres['clientId'])) {
            $qb->andWhere('e.clientId = :c')->setParameter('c', (int) $filtres['clientId']);
        }

        return $this->paginer($qb, $page, $taille);
    }
}
