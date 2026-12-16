<?php

namespace App\Gestion\Infrastructure\Catalogue;

use App\Gestion\Application\Port\PanneauCatalogue;
use App\Gestion\Application\Port\PanneauInfo;
use Doctrine\DBAL\Connection;

/** Lit le catalogue des panneaux du site public (tables legacy) sans en dépendre dans le domaine. */
final class DbalPanneauCatalogue implements PanneauCatalogue
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function trouverParReference(string $reference): ?PanneauInfo
    {
        $id = $this->db->fetchOne('SELECT id FROM panneau WHERE UPPER(REPLACE(code, \' \', \'\')) = :c', ['c' => strtoupper(str_replace(' ', '', $reference))]);

        return $id ? $this->trouver((int) $id) : null;
    }

    public function trouver(int $panneauId): ?PanneauInfo
    {
        $r = $this->db->fetchAssociative(
            'SELECT p.id, p.code, p.localisation, p.commune, p.surface, p.tarif_mensuel, t.dimension AS format, i.libelle AS eclairage
               FROM panneau p
               LEFT JOIN taille t ON t.id = p.taille_id
               LEFT JOIN illumination i ON i.id = p.illumination_id
              WHERE p.id = :id',
            ['id' => $panneauId],
        );
        if (!$r) {
            return null;
        }
        $lieu = trim(implode(' — ', array_filter([$r['commune'], $r['localisation']])));

        return new PanneauInfo((int) $r['id'], (string) $r['code'], $lieu !== '' ? $lieu : null, $r['format'], $r['eclairage'],
            $r['surface'] !== null ? (float) $r['surface'] : null, $r['tarif_mensuel'] !== null ? (int) round((float) $r['tarif_mensuel']) : null);
    }
}
