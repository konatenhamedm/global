<?php

namespace App\Gestion\Application\Client;

use App\Gestion\Application\Port\ClientCatalogue;
use App\Gestion\Application\Port\EditionClient;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Exception\NotFoundException;

/** Création / modification d'un client depuis le backoffice. */
final class EnregistrerClient
{
    public function __construct(private readonly EditionClient $edition, private readonly ClientCatalogue $clients)
    {
    }

    /** @param array{entreprise:string, contact:?string, email:?string, telephone:?string, adresse:?string} $d */
    public function __invoke(?int $clientId, array $d): int
    {
        $d['entreprise'] = trim($d['entreprise']);
        if ($d['entreprise'] === '') {
            throw new DomainException('Le nom du client (entreprise) est obligatoire.', 'validation');
        }
        if (!empty($d['email']) && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Adresse e-mail invalide.', 'validation');
        }
        if ($clientId === null) {
            return $this->edition->creer($d);
        }
        $this->clients->trouver($clientId) ?? throw NotFoundException::of('Client', $clientId);
        $this->edition->modifier($clientId, $d);

        return $clientId;
    }
}
