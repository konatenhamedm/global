<?php

namespace App\Referentiel\UI\Http\Controller\Parc;

use App\Entity\Substrat;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Substrat » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/substrat')]
#[OA\Tag(name: 'substrat')]
final class SubstratController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Substrat::class;
    }
}
