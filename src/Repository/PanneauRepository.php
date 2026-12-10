<?php

namespace App\Repository;

use App\Entity\Panneau;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Panneau>
 */
class PanneauRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Panneau::class);
    }
    public function add(Panneau $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Panneau $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return Panneau[]
     */
    public function findAllWithRelations(?bool $actif = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.faces', 'f')->addSelect('f')
            ->leftJoin('f.lignes', 'fl')->addSelect('fl')
            ->leftJoin('p.type', 't')->addSelect('t')
            ->leftJoin('p.sousType', 'st')->addSelect('st')
            ->leftJoin('p.taille', 'ta')->addSelect('ta')
            ->leftJoin('p.illumination', 'il')->addSelect('il')
            ->leftJoin('p.localite', 'lo')->addSelect('lo')
            ->leftJoin('p.superficie', 'su')->addSelect('su')
            ->leftJoin('p.orientation', 'or_')->addSelect('or_')
            ->leftJoin('p.substrat', 'sb')->addSelect('sb')
            ->leftJoin('p.specification', 'sp')->addSelect('sp')
            ->leftJoin('p.zone', 'z')->addSelect('z')
            ->leftJoin('p.vignette', 'v')->addSelect('v')
            ->orderBy('p.id', 'ASC');

        if ($actif !== null) {
            $qb->andWhere('p.actif = :actif')
                ->setParameter('actif', $actif);
        }

        return $qb->getQuery()->getResult();
    }

    public function findOneByCodeOrSlug(string $codeOrSlug): ?Panneau
    {
        $trimmed = trim($codeOrSlug);
        if ($trimmed === '') {
            return null;
        }

        $panneau = $this->findOneBy(['code' => $trimmed]);
        if ($panneau !== null) {
            return $panneau;
        }

        $panneau = $this->createQueryBuilder('p')
            ->andWhere('LOWER(p.code) = :lowerCode')
            ->setParameter('lowerCode', mb_strtolower($trimmed))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        if ($panneau !== null) {
            return $panneau;
        }

        $slug = Panneau::slugify($trimmed);
        if ($slug !== null) {
            $panneau = $this->findOneBy(['slug' => $slug]);
            if ($panneau !== null) {
                return $panneau;
            }

            foreach ($this->findAll() as $candidate) {
                if ($candidate->getSlug() === $slug) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    public function generateUniqueSlug(string $baseText, ?int $excludeId = null): string
    {
        $baseSlug = Panneau::slugify($baseText) ?? ('panneau-' . uniqid());
        $slug = $baseSlug;
        $counter = 2;

        while (true) {
            $qb = $this->createQueryBuilder('p')
                ->select('COUNT(p.id)')
                ->andWhere('p.slug = :slug')
                ->setParameter('slug', $slug);

            if ($excludeId !== null) {
                $qb->andWhere('p.id != :excludeId')
                    ->setParameter('excludeId', $excludeId);
            }

            $count = (int) $qb->getQuery()->getSingleScalarResult();
            if ($count === 0) {
                return $slug;
            }

            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
    }
//    /**
//     * @return Panneau[] Returns an array of Panneau objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('p.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Panneau
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
