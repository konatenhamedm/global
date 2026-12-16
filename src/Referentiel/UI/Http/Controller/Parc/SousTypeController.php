<?php

namespace App\Referentiel\UI\Http\Controller\Parc;

use App\Entity\SousType;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Sous-type de panneau » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/soustype')]
#[OA\Tag(name: 'soustype')]
final class SousTypeController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return SousType::class;
    }
}
