<?php

namespace App\Referentiel\UI\Http\Controller\Parc;

use App\Entity\Illumination;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Illumination » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/illumination')]
#[OA\Tag(name: 'illumination')]
final class IlluminationController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Illumination::class;
    }
}
