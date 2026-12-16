<?php

namespace App\Gestion\UI\Http\Controller\Parametrage;

use App\Gestion\Application\Parametrage\GererReseaux;
use App\Gestion\Domain\Model\Reseau;
use App\Gestion\UI\Http\GestionController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Réseaux commerciaux : lecture pour tout le personnel (listes déroulantes), écriture réservée à la direction. */
#[Route('/api/gestion/parametrage/reseaux')]
#[IsGranted('ROLE_STAFF')]
final class ReseauController extends GestionController
{
    public function __construct(private readonly GererReseaux $reseaux)
    {
    }

    #[Route('', methods: ['GET'])]
    public function lister(): JsonResponse
    {
        return $this->json(array_map($this->vue(...), $this->reseaux->lister()));
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('', methods: ['POST'])]
    public function creer(Request $r): JsonResponse
    {
        $p = $this->payload($r);
        $x = $this->reseaux->creer((string) $p->texte('code', true), (string) $p->texte('libelle', true), $p->texte('description'), $p->entier('paysId'), (int) $p->entier('ordre', false, 0), $r->toArray()['actif'] ?? true);

        return $this->json($this->vue($x), 201);
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/{id<\d+>}', methods: ['PUT'])]
    public function modifier(int $id, Request $r): JsonResponse
    {
        $p = $this->payload($r);
        $x = $this->reseaux->modifier($id, (string) $p->texte('code', true), (string) $p->texte('libelle', true), $p->texte('description'), $p->entier('paysId'), (int) $p->entier('ordre', false, 0), $r->toArray()['actif'] ?? true);

        return $this->json($this->vue($x));
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/{id<\d+>}', methods: ['DELETE'])]
    public function supprimer(int $id): JsonResponse
    {
        $this->reseaux->supprimer($id);

        return $this->json(null, 204);
    }

    private function vue(Reseau $r): array
    {
        return ['id' => $r->id(), 'code' => $r->code(), 'libelle' => $r->libelle(), 'description' => $r->description(), 'paysId' => $r->paysId(),
            'ordre' => $r->ordre(), 'actif' => $r->actif(), 'nombrePanneaux' => $this->reseaux->nombrePanneaux($r->code())];
    }
}
