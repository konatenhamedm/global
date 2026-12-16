<?php

namespace App\Gestion\UI\Http\Controller\Administration;

use App\Gestion\UI\Http\GestionController;
use App\Gestion\Application\Equipe\GererEquipe;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/gestion/equipe')]
#[IsGranted('ROLE_DIRECTION')]
final class EquipeController extends GestionController
{
    public function __construct(private readonly GererEquipe $equipe)
    {
    }

    #[Route('', methods: ['GET'])]
    public function lister(): JsonResponse
    {
        return $this->json(['roles' => GererEquipe::ROLES, 'membres' => $this->equipe->lister()]);
    }

    #[Route('', methods: ['POST'])]
    public function creer(Request $r): JsonResponse
    {
        $p = $this->payload($r);

        return $this->json($this->equipe->creer((string) $p->texte('email', true), (string) $p->texte('nom', true), (string) $p->texte('prenoms'), (string) $p->texte('motDePasse', true), (string) $p->texte('role', true)), 201);
    }

    #[Route('/{id<\d+>}/role', methods: ['PATCH'])]
    public function role(int $id, Request $r): JsonResponse
    {
        $this->equipe->changerRole($id, (string) $this->payload($r)->texte('role', true), $this->utilisateur()->id);

        return $this->json(['ok' => true]);
    }

    #[Route('/{id<\d+>}/mot-de-passe', methods: ['POST'])]
    public function motDePasse(int $id, Request $r): JsonResponse
    {
        $this->equipe->reinitialiserMotDePasse($id, (string) $this->payload($r)->texte('motDePasse', true));

        return $this->json(['ok' => true]);
    }
}
