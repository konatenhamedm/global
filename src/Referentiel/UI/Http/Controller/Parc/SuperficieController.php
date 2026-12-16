<?php

namespace App\Referentiel\UI\Http\Controller\Parc;

use App\Entity\Superficie;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Superficie » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/superficie')]
#[OA\Tag(name: 'superficie')]
final class SuperficieController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Superficie::class;
    }
}
