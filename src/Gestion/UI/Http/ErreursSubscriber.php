<?php

namespace App\Gestion\UI\Http;

use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Exception\NotFoundException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/** Format d'erreur unique du backoffice : { detail, code } avec le bon statut HTTP. */
final class ErreursSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onException', 10]];
    }

    public function onException(ExceptionEvent $e): void
    {
        if (!str_starts_with($e->getRequest()->getPathInfo(), '/api/gestion')) {
            return;
        }
        $t = $e->getThrowable();
        $r = match (true) {
            $t instanceof NotFoundException => new JsonResponse(['detail' => $t->getMessage(), 'code' => 'not_found'], 404),
            $t instanceof DomainException => new JsonResponse(['detail' => $t->getMessage(), 'code' => $t->errorCode()], 422),
            $t instanceof \JsonException => new JsonResponse(['detail' => 'Corps JSON invalide.', 'code' => 'json_invalide'], 400),
            $t instanceof HttpExceptionInterface => new JsonResponse(['detail' => $t->getStatusCode() === 403 ? 'Accès refusé pour votre rôle.' : ($t->getMessage() ?: 'Erreur.'), 'code' => 'http_'.$t->getStatusCode()], $t->getStatusCode()),
            default => null,
        };
        if ($r) {
            $e->setResponse($r);
        }
    }
}
