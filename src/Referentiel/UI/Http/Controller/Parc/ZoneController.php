<?php

namespace App\Referentiel\UI\Http\Controller\Parc;

use App\Entity\Zone;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Zone » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/zone')]
#[OA\Tag(name: 'zone')]
final class ZoneController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Zone::class;
    }

    protected function champs(): array
    {
        return ['libelle', 'code', 'zoom', 'centreLat', 'centreLng'];
    }
}
