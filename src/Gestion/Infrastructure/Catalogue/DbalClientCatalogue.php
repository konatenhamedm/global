<?php

namespace App\Gestion\Infrastructure\Catalogue;

use App\Gestion\Application\Port\ClientCatalogue;
use App\Gestion\Application\Port\ClientInfo;
use Doctrine\DBAL\Connection;

final class DbalClientCatalogue implements ClientCatalogue
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function trouver(int $clientId): ?ClientInfo
    {
        $r = $this->db->fetchAssociative(
            'SELECT c.id, c.nom, c.prenoms, c.denomination, c.entreprise, c.email, p.contact
               FROM client c JOIN personne p ON p.id = c.id WHERE c.id = :id',
            ['id' => $clientId],
        );

        return $r ? new ClientInfo((int) $r['id'], self::nom($r), $r['contact'], $r['email']) : null;
    }

    /** @param array<string,mixed> $r */
    public static function nom(array $r): string
    {
        $nom = $r['denomination'] ?: ($r['entreprise'] ?: trim(($r['nom'] ?? '').' '.($r['prenoms'] ?? '')));

        return $nom !== '' ? (string) $nom : 'Client #'.$r['id'];
    }
}
