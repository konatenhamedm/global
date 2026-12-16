<?php

namespace App\Referentiel\UI\Http\Controller\Parc;

use App\Entity\Orientation;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Orientation » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/orientation')]
#[OA\Tag(name: 'orientation')]
final class OrientationController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Orientation::class;
    }
}
