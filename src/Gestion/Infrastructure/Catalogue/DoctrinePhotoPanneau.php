<?php

namespace App\Gestion\Infrastructure\Catalogue;

use App\Entity\Fichier;
use App\Entity\Panneau;
use App\Gestion\Application\Port\PhotoPanneau;
use App\Gestion\Domain\Exception\NotFoundException;
use Doctrine\ORM\EntityManagerInterface;

/** Stocke la photo dans uploads/media_deeps (comme le site public) et la lie à la vignette du panneau. */
final class DoctrinePhotoPanneau implements PhotoPanneau
{
    private const DOSSIER = 'media_deeps';

    public function __construct(private readonly EntityManagerInterface $em, private readonly string $uploadsDir)
    {
    }

    public function definir(int $panneauId, string $cheminTemporaire, string $extension): string
    {
        $panneau = $this->em->find(Panneau::class, $panneauId) ?? throw NotFoundException::of('Panneau', $panneauId);
        $dossier = $this->uploadsDir.'/'.self::DOSSIER;
        if (!is_dir($dossier)) {
            mkdir($dossier, 0775, true);
        }
        $nom = sprintf('panneau-%d-%s.%s', $panneauId, bin2hex(random_bytes(4)), $extension);
        if (!copy($cheminTemporaire, $dossier.'/'.$nom)) {
            throw new \RuntimeException('Impossible d\'enregistrer la photo.');
        }

        $ancien = $panneau->getVignette();
        $fichier = (new Fichier())->setAlt($nom)->setPath(self::DOSSIER)->setSize((int) filesize($dossier.'/'.$nom))->setUrl($extension);
        $panneau->setVignette($fichier);
        $this->em->persist($fichier);
        $this->em->flush();
        if ($ancien !== null && $ancien->getAlt() && str_starts_with((string) $ancien->getAlt(), 'panneau-')) { // ne supprime que les photos posées depuis le backoffice
            @unlink($dossier.'/'.$ancien->getAlt());
        }

        return self::DOSSIER.'/'.$nom;
    }
}
