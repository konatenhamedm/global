<?php

namespace App\Referentiel\UI\Http\Controller\Personne;

use App\Entity\TypeClient;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Type de client » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/typeclient')]
#[OA\Tag(name: 'typeclient')]
final class TypeClientController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return TypeClient::class;
    }
}
