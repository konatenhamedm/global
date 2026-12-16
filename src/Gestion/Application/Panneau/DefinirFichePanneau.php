<?php

namespace App\Gestion\Application\Panneau;

use App\Gestion\Application\Port\PanneauCatalogue;
use App\Gestion\Domain\Exception\NotFoundException;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Model\FichePanneau;
use App\Gestion\Domain\Repository\FichePanneauRepository;
use App\Gestion\Domain\Repository\ReseauRepository;

/** Renseigne (création ou mise à jour) réseau et coûts d'un panneau. */
final class DefinirFichePanneau
{
    public function __construct(private readonly FichePanneauRepository $fiches, private readonly PanneauCatalogue $panneaux, private readonly ReseauRepository $reseaux)
    {
    }

    public function __invoke(int $panneauId, string $reseau, int $loyerLandlord, int $taxeOdp, float $tmParM2, ?float $surfaceM2, int $electricite, int $taxeFonciere, int $tarifMensuelHt): FichePanneau
    {
        $p = $this->panneaux->trouver($panneauId) ?? throw NotFoundException::of('Panneau', $panneauId);
        $reseau = $this->reseaux->findByCode($reseau)?->code() ?? throw new DomainException(sprintf('Réseau « %s » inconnu : créez-le d\'abord dans le paramétrage.', $reseau), 'reseau_inconnu');
        $surface = $surfaceM2 ?? $p->surfaceM2 ?? 0.0;
        $fiche = $this->fiches->findByPanneauId($panneauId);
        if ($fiche) {
            $fiche->mettreAJour($reseau, $loyerLandlord, $taxeOdp, $tmParM2, $surface, $electricite, $taxeFonciere, $tarifMensuelHt);
        } else {
            $fiche = new FichePanneau($panneauId, $p->reference, $reseau, $loyerLandlord, $taxeOdp, $tmParM2, $surface, $electricite, $taxeFonciere, $tarifMensuelHt);
        }
        $this->fiches->save($fiche);

        return $fiche;
    }
}
