<?php

namespace App\Referentiel\UI\Http\Controller\Parc;

use App\Entity\Specification;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Spécification » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/specification')]
#[OA\Tag(name: 'specification')]
final class SpecificationController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Specification::class;
    }
}
