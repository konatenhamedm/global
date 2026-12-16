<?php

namespace App\Referentiel\UI\Http\Controller\Parc;

use App\Entity\Type;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Type de panneau » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/type')]
#[OA\Tag(name: 'type')]
final class TypeController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Type::class;
    }
}
