<?php

namespace App\Referentiel\UI\Http\Controller\Parc;

use App\Entity\Taxe;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Taxe » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/taxe')]
#[OA\Tag(name: 'taxe')]
final class TaxeController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Taxe::class;
    }

    protected function champs(): array
    {
        return ['libelle', 'pourcent'];
    }
}
