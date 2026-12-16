<?php

namespace App\Gestion\Infrastructure\Query;

use App\Gestion\Application\Query\ConsultationParc;
use App\Gestion\Domain\Service\CalculateurOccupation;
use App\Gestion\Domain\Service\CalculateurRentabilite;
use App\Gestion\Infrastructure\Catalogue\DbalClientCatalogue;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Lecture du parc : état des faces à une date (occupé = contrat SIGNE, réservé = EN_ATTENTE de signature),
 * taux d'occupation par réseau, faces disponibles et recherche de clients.
 */
final class DbalConsultationParc implements ConsultationParc
{
    private const NON_CLASSE = 'NON_CLASSE';

    public function __construct(private readonly Connection $db)
    {
    }

    public function occupation(\DateTimeImmutable $jour): array
    {
        $rows = $this->db->fetchAllAssociative(
            'SELECT p.id, f.reseau FROM panneau p LEFT JOIN gestion_fiche_panneau f ON f.panneau_id = p.id WHERE p.actif = :a',
            ['a' => true],
        );
        $etat = $this->etatsAuJour($jour);
        $agg = [];
        foreach ($rows as $r) {
            $c = $r['reseau'] ?: self::NON_CLASSE;
            $agg[$c] ??= ['total' => 0, 'occupes' => 0, 'reserves' => 0];
            ++$agg[$c]['total'];
            $e = $etat[(int) $r['id']] ?? null;
            if ($e === 'SIGNE') {
                ++$agg[$c]['occupes'];
            } elseif ($e === 'EN_ATTENTE') {
                ++$agg[$c]['reserves'];
            }
        }
        $calc = new CalculateurOccupation();
        $out = [];
        $tot = ['total' => 0, 'occupes' => 0, 'reserves' => 0];
        $libelles = ['NON_CLASSE' => 'Non classé'];
        $ordre = [];
        foreach ($this->db->fetchAllAssociative('SELECT code, libelle FROM gestion_reseau ORDER BY ordre, libelle') as $r) {
            $libelles[$r['code']] = $r['libelle'];
            $ordre[] = $r['code'];
        }
        foreach ([...$ordre, self::NON_CLASSE, ...array_diff(array_keys($agg), $ordre, [self::NON_CLASSE])] as $c) {
            if (!isset($agg[$c])) {
                continue;
            }
            $a = $agg[$c];
            $out[] = ['reseau' => $c, 'libelle' => $libelles[$c] ?? $c] + $a + ['libres' => $a['total'] - $a['occupes'] - $a['reserves'], 'taux' => $calc->taux($a['occupes'] + $a['reserves'], $a['total'])];
            foreach ($tot as $k => $_) {
                $tot[$k] += $a[$k];
            }
        }

        return ['parReseau' => $out, 'total' => $tot + ['libres' => $tot['total'] - $tot['occupes'] - $tot['reserves'], 'taux' => $calc->taux($tot['occupes'] + $tot['reserves'], $tot['total'])]];
    }

    public function panneaux(?string $q, ?string $reseau, ?string $etat, \DateTimeImmutable $jour, int $page, int $taille): array
    {
        $where = ['p.actif = :actif'];
        $params = ['actif' => true];
        if ($q) {
            $where[] = '(LOWER(p.code) LIKE LOWER(:q) OR LOWER(p.commune) LIKE LOWER(:q) OR LOWER(p.localisation) LIKE LOWER(:q))';
            $params['q'] = '%'.$q.'%';
        }
        if ($reseau === self::NON_CLASSE) {
            $where[] = 'f.reseau IS NULL';
        } elseif ($reseau) {
            $where[] = 'f.reseau = :cat';
            $params['cat'] = $reseau;
        }
        $sql = 'SELECT p.id, p.code, p.commune, vi.path AS vignette_path, vi.alt AS vignette_alt, p.localisation, p.tarif_mensuel, p.surface, p.taille_id, p.illumination_id, p.gps_lat, p.gps_long, t.dimension AS format, i.libelle AS eclairage,
                       f.reseau, rs.libelle AS reseau_libelle, f.tarif_mensuel_ht, f.loyer_landlord_mensuel, f.taxe_odp_mensuelle, f.taxe_municipale_par_m2, f.surface_m2,
                       f.electricite_mensuelle, f.taxe_fonciere_mensuelle
                  FROM panneau p
                  LEFT JOIN param_fichier vi ON vi.id = p.vignette_id
                  LEFT JOIN gestion_fiche_panneau f ON f.panneau_id = p.id
                  LEFT JOIN gestion_reseau rs ON rs.code = f.reseau
                  LEFT JOIN taille t ON t.id = p.taille_id
                  LEFT JOIN illumination i ON i.id = p.illumination_id
                 WHERE '.implode(' AND ', $where).' ORDER BY p.code';
        $rows = $this->db->fetchAllAssociative($sql, $params);
        $etats = $this->etatsAuJour($jour);
        $calc = new CalculateurRentabilite();
        $items = [];
        foreach ($rows as $r) {
            $e = $etats[(int) $r['id']] ?? null;
            $etatPanneau = $e === 'SIGNE' ? 'OCCUPE' : ($e === 'EN_ATTENTE' ? 'RESERVE' : 'LIBRE');
            if ($etat && $etat !== $etatPanneau) {
                continue;
            }
            $items[] = [
                'id' => (int) $r['id'], 'reference' => $r['code'], 'commune' => $r['commune'], 'localisation' => $r['localisation'],
                'format' => $r['format'], 'eclairage' => $r['eclairage'], 'reseau' => $r['reseau'], 'reseauLibelle' => $r['reseau_libelle'],
                'etat' => $etatPanneau, 'tailleId' => $r['taille_id'] !== null ? (int) $r['taille_id'] : null, 'illuminationId' => $r['illumination_id'] !== null ? (int) $r['illumination_id'] : null,
                'gpsLat' => $r['gps_lat'], 'gpsLong' => $r['gps_long'],
                'photo' => self::cheminPhoto($r['vignette_path'], $r['vignette_alt']),
                'tarifMensuelHt' => (int) ($r['tarif_mensuel_ht'] ?: round((float) $r['tarif_mensuel'])),
                'fiche' => $r['reseau'] ? [
                    'loyerLandlordMensuel' => (int) $r['loyer_landlord_mensuel'], 'taxeOdpMensuelle' => (int) $r['taxe_odp_mensuelle'],
                    'taxeMunicipaleParM2' => (float) $r['taxe_municipale_par_m2'], 'surfaceM2' => (float) $r['surface_m2'],
                    'electriciteMensuelle' => (int) $r['electricite_mensuelle'], 'taxeFonciereMensuelle' => (int) $r['taxe_fonciere_mensuelle'],
                    'coutMensuel' => (int) $r['loyer_landlord_mensuel'] + (int) $r['taxe_odp_mensuelle'] + (int) $r['electricite_mensuelle'] + (int) $r['taxe_fonciere_mensuelle']
                        + $calc->taxeMunicipaleMensuelle((float) $r['surface_m2'], (float) $r['taxe_municipale_par_m2']),
                ] : null,
            ];
        }
        $taille = max(1, min(200, $taille));
        $pageItems = array_slice($items, (max(1, $page) - 1) * $taille, $taille);

        return ['count' => count($items), 'results' => $this->avecFaces($pageItems)];
    }

    /**
     * @param list<array<string,mixed>> $items
     * @return list<array<string,mixed>>
     */
    private function avecFaces(array $items): array
    {
        if (!$items) {
            return $items;
        }
        $rows = $this->db->fetchAllAssociative(
            'SELECT id, panneau_id, num_face, code, prix, etat, legende FROM face WHERE panneau_id IN (?) ORDER BY id',
            [array_column($items, 'id')],
            [\Doctrine\DBAL\ArrayParameterType::INTEGER],
        );
        $parPanneau = [];
        foreach ($rows as $r) {
            $parPanneau[(int) $r['panneau_id']][] = ['id' => (int) $r['id'], 'code' => $r['code'], 'numFace' => $r['num_face'], 'prix' => (int) round((float) $r['prix']), 'etat' => $r['etat'], 'legende' => $r['legende']];
        }

        return array_map(fn ($it) => $it + ['faces' => $parPanneau[$it['id']] ?? []], $items);
    }

    public function periodesOccupation(\DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        $rows = $this->db->fetchAllAssociative(
            "SELECT l.panneau_id, p.code, p.commune, f.reseau, c.id AS contrat_id, c.numero, c.client_nom, c.marque, c.statut, l.date_debut, l.date_fin
               FROM gestion_contrat_ligne l
               JOIN gestion_contrat_location c ON c.id = l.contrat_id
               JOIN panneau p ON p.id = l.panneau_id
               LEFT JOIN gestion_fiche_panneau f ON f.panneau_id = p.id
              WHERE c.statut IN ('SIGNE','EN_ATTENTE') AND l.date_debut <= :fin AND l.date_fin >= :debut
              ORDER BY p.code, l.date_debut",
            ['debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')],
        );

        return array_map(fn ($r) => [
            'panneauId' => (int) $r['panneau_id'], 'reference' => $r['code'], 'commune' => $r['commune'], 'reseau' => $r['reseau'],
            'contratId' => (int) $r['contrat_id'], 'numero' => $r['numero'], 'clientNom' => $r['client_nom'], 'marque' => $r['marque'], 'statut' => $r['statut'],
            'dateDebut' => substr((string) $r['date_debut'], 0, 10), 'dateFin' => substr((string) $r['date_fin'], 0, 10),
        ], $rows);
    }

    public function panneauxDisponibles(\DateTimeImmutable $jour, ?string $reseau): array
    {
        $res = $this->panneaux(null, $reseau, 'LIBRE', $jour, 1, 10000)['results'];
        if (!$res) {
            return [];
        }
        return $res;
    }

    public function clients(?string $q, int $limite = 30, ?int $id = null): array
    {
        $sql = 'SELECT c.id, c.nom, c.prenoms, c.denomination, c.entreprise, c.email, c.adresse, p.contact,
                       (SELECT COUNT(*) FROM gestion_contrat_location k WHERE k.client_id = c.id) AS nb_contrats
                  FROM client c JOIN personne p ON p.id = c.id';
        $where = [];
        $params = [];
        if ($id) {
            $where[] = 'c.id = :id';
            $params['id'] = $id;
        }
        if ($q) {
            $where[] = '(LOWER(c.nom) LIKE LOWER(:q) OR LOWER(c.prenoms) LIKE LOWER(:q) OR LOWER(c.denomination) LIKE LOWER(:q) OR LOWER(c.entreprise) LIKE LOWER(:q) OR LOWER(c.email) LIKE LOWER(:q))';
            $params['q'] = '%'.$q.'%';
        }
        if ($where) {
            $sql .= ' WHERE '.implode(' AND ', $where);
        }
        $sql .= ' ORDER BY c.id DESC LIMIT '.max(1, min(500, $limite));

        return array_map(fn ($r) => [
            'id' => (int) $r['id'], 'nom' => DbalClientCatalogue::nom($r), 'entreprise' => $r['entreprise'] ?: $r['denomination'], 'contactNom' => trim(($r['nom'] ?? '').' '.($r['prenoms'] ?? '')) ?: null,
            'contact' => $r['contact'], 'email' => $r['email'], 'adresse' => $r['adresse'], 'nombreContrats' => (int) $r['nb_contrats'],
        ], $this->db->fetchAllAssociative($sql, $params));
    }

    /** @return array<int,string> panneau_id => SIGNE|EN_ATTENTE (SIGNE l'emporte) */
    private function etatsAuJour(\DateTimeImmutable $jour): array
    {
        $rows = $this->db->fetchAllAssociative(
            "SELECT l.panneau_id, c.statut FROM gestion_contrat_ligne l JOIN gestion_contrat_location c ON c.id = l.contrat_id
              WHERE c.statut IN ('SIGNE','EN_ATTENTE') AND l.date_debut <= :j AND l.date_fin >= :j",
            ['j' => $jour->format('Y-m-d')],
        );
        $out = [];
        foreach ($rows as $r) {
            $id = (int) $r['panneau_id'];
            if (($out[$id] ?? null) !== 'SIGNE') {
                $out[$id] = $r['statut'];
            }
        }

        return $out;
    }

    public function photos(int $panneauId): array
    {
        $rows = $this->db->fetchAllAssociative(
            'SELECT fa.num_face, fa.legende,
                    f1.path AS p1, f1.alt AS a1, f2.path AS p2, f2.alt AS a2, f3.path AS p3, f3.alt AS a3, f4.path AS p4, f4.alt AS a4
               FROM face fa
               LEFT JOIN param_fichier f1 ON f1.id = fa.image_principale_id
               LEFT JOIN param_fichier f2 ON f2.id = fa.image_secondaire1_id
               LEFT JOIN param_fichier f3 ON f3.id = fa.image_secondaire2_id
               LEFT JOIN param_fichier f4 ON f4.id = fa.image_secondaire3_id
              WHERE fa.panneau_id = :id ORDER BY fa.num_face',
            ['id' => $panneauId],
        );
        $vignette = $this->db->fetchAssociative('SELECT fi.path, fi.alt FROM panneau p JOIN param_fichier fi ON fi.id = p.vignette_id WHERE p.id = :id', ['id' => $panneauId]);
        $out = [];
        if ($vignette && ($c = self::cheminPhoto($vignette['path'], $vignette['alt']))) {
            $out[] = ['photo' => $c, 'legende' => 'Photo principale du panneau'];
        }
        foreach ($rows as $r) {
            foreach ([1 => 'principale', 2 => 'secondaire', 3 => 'secondaire', 4 => 'secondaire'] as $i => $type) {
                if ($c = self::cheminPhoto($r['p'.$i], $r['a'.$i])) {
                    $out[] = ['photo' => $c, 'legende' => trim(sprintf('Face %s — %s%s', $r['num_face'], $type, $r['legende'] && $i === 1 ? ' · '.$r['legende'] : ''))];
                }
            }
        }

        return $out;
    }

    /** Chemin relatif au dossier public `uploads/` (ex. media_deeps/photo.jpg), ou null. */
    private static function cheminPhoto(?string $path, ?string $alt): ?string
    {
        return $alt ? trim((string) $path, '/').'/'.$alt : null;
    }
}
