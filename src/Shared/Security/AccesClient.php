<?php

namespace App\Shared\Security;

use App\Entity\Client;
use App\Entity\Commande;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Propriété des données d'un client : un client connecté (compte créé depuis le site, rôle ROLE_USER) ne voit et ne modifie
 * que SA fiche et SES commandes ; l'équipe (ROLE_COMMERCIAL et plus) accède à tout.
 */
final class AccesClient
{
    public function __construct(private readonly Security $security)
    {
    }

    public function estEquipe(): bool
    {
        return $this->security->isGranted('ROLE_COMMERCIAL');
    }

    public function utilisateur(): ?User
    {
        $u = $this->security->getUser();

        return $u instanceof User ? $u : null;
    }

    /** Fiche client rattachée au compte connecté (null pour un compte d'équipe ou un compte sans fiche). */
    public function clientCourant(): ?Client
    {
        $p = $this->utilisateur()?->getPersonne();

        return $p instanceof Client ? $p : null;
    }

    public function peutAccederAuClient(Client|int|string|null $client): bool
    {
        if ($this->estEquipe()) {
            return true;
        }
        $id = $client instanceof Client ? $client->getId() : (is_numeric($client) ? (int) $client : null);
        $mien = $this->clientCourant()?->getId();

        return $id !== null && $mien !== null && $id === $mien;
    }

    /** @throws AccessDeniedException */
    public function exigerClient(Client|int|string|null $client): void
    {
        if (!$this->peutAccederAuClient($client)) {
            throw new AccessDeniedException('Cette ressource appartient à un autre client.');
        }
    }

    /** @throws AccessDeniedException */
    public function exigerCommande(?Commande $commande): void
    {
        if ($commande !== null) {
            $this->exigerClient($commande->getClient());
        }
    }
}
