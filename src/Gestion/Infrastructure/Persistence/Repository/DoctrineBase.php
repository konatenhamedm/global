<?php

namespace App\Gestion\Infrastructure\Persistence\Repository;

use App\Gestion\Domain\Exception\NotFoundException;
use Doctrine\ORM\EntityManagerInterface;

/** Socle commun des adaptateurs Doctrine des dépôts du domaine. */
abstract class DoctrineBase
{
    public function __construct(protected readonly EntityManagerInterface $em)
    {
    }

    /** @return class-string */
    abstract protected function classe(): string;

    abstract protected function libelle(): string;

    public function save(object $e): void
    {
        $this->em->persist($e);
        $this->em->flush();
    }

    public function get(int $id): object
    {
        return $this->em->find($this->classe(), $id) ?? throw NotFoundException::of($this->libelle(), $id);
    }

    /** Numéro lisible PREFIXE-AAAA-NNNN, incrémenté à partir du plus grand existant de l'année. */
    protected function numeroSuivant(string $champ, string $prefixe, \DateTimeImmutable $now): string
    {
        $base = sprintf('%s-%s-', $prefixe, $now->format('Y'));
        $max = $this->em->createQueryBuilder()
            ->select(sprintf('MAX(e.%s)', $champ))
            ->from($this->classe(), 'e')
            ->where(sprintf('LOWER(e.%s) LIKE LOWER(:p)', $champ))
            ->setParameter('p', $base.'%')
            ->getQuery()->getSingleScalarResult();
        $n = $max ? (int) substr((string) $max, strlen($base)) : 0;

        return $base.str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
    }

    /** @return array{items:list<object>, count:int} */
    protected function paginer(\Doctrine\ORM\QueryBuilder $qb, int $page, int $taille): array
    {
        $taille = max(1, min(200, $taille));
        $qb->setFirstResult((max(1, $page) - 1) * $taille)->setMaxResults($taille);
        $pager = new \Doctrine\ORM\Tools\Pagination\Paginator($qb, fetchJoinCollection: false);

        return ['items' => iterator_to_array($pager->getIterator(), false), 'count' => count($pager)];
    }
}
