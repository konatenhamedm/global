<?php

namespace App\Gestion\Application\Panneau;

use App\Gestion\Application\Port\EditionPanneau;
use App\Gestion\Application\Port\PanneauCatalogue;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Exception\NotFoundException;

/** Création / modification d'un panneau et rattachement à son réseau, depuis le backoffice. */
final class EnregistrerPanneau
{
    public function __construct(
        private readonly EditionPanneau $edition,
        private readonly PanneauCatalogue $catalogue,
        private readonly DefinirFichePanneau $definirFiche,
    ) {
    }

    /**
     * @param array{reference:string, commune:?string, localisation:?string, tailleId:?int, illuminationId:?int, surfaceM2:?float, tarifMensuelHt:?int, gpsLat:?string, gpsLong:?string, faces?:?list<array{id:?int, numFace:string, prix:int, etat:string, legende:?string}>} $d
     * @param array{loyerLandlord:int, taxeOdp:int, tmParM2:float, electricite:int, taxeFonciere:int} $couts
     */
    public function __invoke(?int $panneauId, string $reseau, array $d, array $couts = ['loyerLandlord' => 0, 'taxeOdp' => 0, 'tmParM2' => 0.0, 'electricite' => 0, 'taxeFonciere' => 0]): int
    {
        $d['reference'] = trim($d['reference']);
        if ($d['reference'] === '') {
            throw new DomainException('La référence du panneau est obligatoire.', 'validation');
        }
        $existant = $this->catalogue->trouverParReference($d['reference']);
        if ($existant && $existant->id !== $panneauId) {
            throw new DomainException(sprintf('La référence « %s » est déjà utilisée.', $d['reference']), 'reference_prise');
        }
        if ($panneauId !== null) {
            $this->catalogue->trouver($panneauId) ?? throw NotFoundException::of('Panneau', $panneauId);
            $this->edition->modifier($panneauId, $d);
        } else {
            $panneauId = $this->edition->creer($d);
        }
        $existante = $couts;
        ($this->definirFiche)($panneauId, $reseau, $existante['loyerLandlord'], $existante['taxeOdp'], $existante['tmParM2'], $d['surfaceM2'], $existante['electricite'], $existante['taxeFonciere'], (int) ($d['tarifMensuelHt'] ?? 0));

        return $panneauId;
    }

    public function archiver(int $panneauId): void
    {
        $this->catalogue->trouver($panneauId) ?? throw NotFoundException::of('Panneau', $panneauId);
        $this->edition->archiver($panneauId);
    }
}
