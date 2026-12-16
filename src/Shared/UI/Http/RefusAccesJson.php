<?php

namespace App\Shared\UI\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Authorization\AccessDeniedHandlerInterface;

/** Refus d'accès (403) de l'API : même enveloppe JSON que les autres erreurs, au lieu d'une page HTML. */
final class RefusAccesJson implements AccessDeniedHandlerInterface
{
    public function handle(Request $request, AccessDeniedException $accessDeniedException): Response
    {
        return new JsonResponse(['code' => 403, 'message' => 'Accès refusé : vous n’avez pas les droits nécessaires.'], 403);
    }
}
