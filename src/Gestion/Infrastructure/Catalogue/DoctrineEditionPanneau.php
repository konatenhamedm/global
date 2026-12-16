<?php

namespace App\Gestion\Infrastructure\Catalogue;

use App\Entity\Face;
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
        $this->synchroniserFaces($p, $d['faces'] ?? null);
        $this->em->flush();

        return (int) $p->getId();
    }

    public function modifier(int $panneauId, array $d): void
    {
        $p = $this->em->find(Panneau::class, $panneauId) ?? throw NotFoundException::of('Panneau', $panneauId);
        $this->remplir($p, $d);
        $this->synchroniserFaces($p, $d['faces'] ?? null);
        $this->em->flush();
    }

    /**
     * Aligne les faces du panneau sur la liste reçue (null = ne pas toucher). Une face déjà utilisée dans une commande ne peut pas être supprimée.
     *
     * @param list<array{id:?int, numFace:string, prix:int, etat:string, legende:?string}>|null $faces
     */
    private function synchroniserFaces(Panneau $p, ?array $faces): void
    {
        if ($faces === null) {
            return;
        }
        $existantes = [];
        foreach ($p->getFaces() as $f) {
            $existantes[$f->getId()] = $f;
        }
        $gardees = [];
        foreach ($faces as $i => $d) {
            $face = $d['id'] !== null ? ($existantes[$d['id']] ?? throw new DomainException('Face inconnue pour ce panneau.', 'validation')) : new Face();
            $lettre = chr(65 + $i % 26).($i >= 26 ? intdiv($i, 26) : '');
            $face->setNumFace($d['numFace'])->setPrix((string) $d['prix'])->setEtat($d['etat'])->setLegende($d['legende']);
            if ($face->getCode() === null || $d['id'] === null) {
                $face->setCode($p->getCode().'-'.$lettre);
            }
            if ($d['id'] === null) {
                $p->addFace($face);
                $this->em->persist($face);
            } else {
                $gardees[$d['id']] = true;
            }
        }
        foreach ($existantes as $id => $f) {
            if (isset($gardees[$id])) {
                continue;
            }
            if (!$f->getLignes()->isEmpty()) {
                throw new DomainException(sprintf('La face « %s » est liée à des commandes : elle ne peut pas être supprimée.', $f->getNumFace()), 'face_utilisee');
            }
            $p->removeFace($f);
        }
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
