<?php

namespace App\Gestion\Infrastructure\Catalogue;

use App\Entity\Illumination;
use App\Entity\Panneau;
use App\Entity\Taille;
use App\Gestion\Application\Port\EditionPanneau;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Exception\NotFoundException;
use Doctrine\ORM\EntityManagerInterface;

/** Écrit dans les tables du site public (entité Panneau) : le panneau créé ici est visible côté site. */
final class DoctrineEditionPanneau implements EditionPanneau
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function creer(array $d): int
    {
        $p = new Panneau();
        $this->remplir($p, $d);
        $p->setActif(true);
        $p->setDisponible(true);
        $p->setSlug($this->slug($d['reference']));
        $this->em->persist($p);
        $this->em->flush();

        return (int) $p->getId();
    }

    public function modifier(int $panneauId, array $d): void
    {
        $p = $this->em->find(Panneau::class, $panneauId) ?? throw NotFoundException::of('Panneau', $panneauId);
        $this->remplir($p, $d);
        $this->em->flush();
    }

    public function archiver(int $panneauId): void
    {
        $p = $this->em->find(Panneau::class, $panneauId) ?? throw NotFoundException::of('Panneau', $panneauId);
        $p->setActif(false);
        $this->em->flush();
    }

    private function remplir(Panneau $p, array $d): void
    {
        $p->setCode($d['reference']);
        $p->setCommune($d['commune'] ?: null);
        $p->setLocalisation($d['localisation'] ?: null);
        $p->setSurface($d['surfaceM2']);
        $p->setTarifMensuel($d['tarifMensuelHt'] !== null ? (float) $d['tarifMensuelHt'] : null);
        $p->setGpsLat($d['gpsLat'] ?: null);
        $p->setGpsLong($d['gpsLong'] ?: null);
        $p->setTaille($d['tailleId'] ? ($this->em->find(Taille::class, $d['tailleId']) ?? throw new DomainException('Taille inconnue.', 'validation')) : null);
        $p->setIllumination($d['illuminationId'] ? ($this->em->find(Illumination::class, $d['illuminationId']) ?? throw new DomainException('Éclairage inconnu.', 'validation')) : null);
    }

    private function slug(string $reference): string
    {
        $base = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $reference), '-')) ?: 'panneau';
        $slug = $base;
        for ($i = 2; $this->em->getRepository(Panneau::class)->findOneBy(['slug' => $slug]); ++$i) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
