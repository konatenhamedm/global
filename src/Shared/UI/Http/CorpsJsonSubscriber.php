<?php

namespace App\Shared\UI\Http;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Les anciens contrôleurs lisent leurs champs avec $request->get('champ') (formulaire / query), ce qui ne voit pas un corps JSON.
 * Pour toute requête /api avec Content-Type: application/json, les champs du JSON sont rendus lisibles de la même manière :
 * un client (site Next.js) peut donc envoyer du JSON ou un formulaire, indifféremment.
 */
final class CorpsJsonSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['surRequete', 8]];
    }

    public function surRequete(RequestEvent $e): void
    {
        $r = $e->getRequest();
        if (!$e->isMainRequest() || !str_starts_with($r->getPathInfo(), '/api/') || !str_contains((string) $r->headers->get('Content-Type'), 'json')) {
            return;
        }
        $donnees = json_decode($r->getContent(), true);
        if (is_array($donnees) && !array_is_list($donnees)) {
            $r->request->replace($donnees + $r->request->all());
        }
    }
}
