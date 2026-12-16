<?php

namespace App\Gestion\Infrastructure\Query;

use App\Gestion\Application\Query\ConsultationFinance;
use App\Gestion\Domain\Service\CalculateurRentabilite;
use Doctrine\DBAL\Connection;

/**
 * Lecture financière : chiffre d'affaires, rentabilité par panneau, prévisions de ventes.
 * Seuls les contrats SIGNE comptent ; un mois partiel est proratisé au nombre de jours couverts.
 */
final class DbalConsultationFinance implements ConsultationFinance
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function rentabilite(string $mois, ?string $reseau): array
    {
        $debut = new \DateTimeImmutable($mois.'-01');
        $fin = $debut->modify('last day of this month');
        $jours = (int) $fin->format('j');
        $lignes = $this->db->fetchAllAssociative(
            "SELECT l.panneau_id, l.loyer_mensuel_ht, l.date_debut, l.date_fin
               FROM gestion_contrat_ligne l JOIN gestion_contrat_location c ON c.id = l.contrat_id
              WHERE c.statut = 'SIGNE' AND l.date_debut <= :fin AND l.date_fin >= :debut",
            ['debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')],
        );
        $revenus = [];
        foreach ($lignes as $l) {
            $revenus[(int) $l['panneau_id']] = ($revenus[(int) $l['panneau_id']] ?? 0) + (int) round($l['loyer_mensuel_ht'] * $this->joursCouverts($l, $debut, $fin) / $jours);
        }
        $params = [];
        $filtre = '';
        if ($reseau) {
            $filtre = ' AND f.reseau = :cat';
            $params['cat'] = $reseau;
        }
        $fiches = $this->db->fetchAllAssociative(
            'SELECT f.*, p.commune, rs.libelle AS reseau_libelle FROM gestion_fiche_panneau f JOIN panneau p ON p.id = f.panneau_id LEFT JOIN gestion_reseau rs ON rs.code = f.reseau WHERE 1=1'.$filtre.' ORDER BY f.reference',
            $params,
        );
        $calc = new CalculateurRentabilite();
        $out = [];
        $tot = ['revenu' => 0, 'couts' => 0, 'marge' => 0];
        foreach ($fiches as $f) {
            $couts = [
                'loyerLandlord' => (int) $f['loyer_landlord_mensuel'], 'taxeOdp' => (int) $f['taxe_odp_mensuelle'],
                'taxeMunicipale' => $calc->taxeMunicipaleMensuelle((float) $f['surface_m2'], (float) $f['taxe_municipale_par_m2']),
                'electricite' => (int) $f['electricite_mensuelle'], 'taxeFonciere' => (int) $f['taxe_fonciere_mensuelle'],
            ];
            $r = $calc->panneau($revenus[(int) $f['panneau_id']] ?? 0, $couts);
            $out[] = ['panneauId' => (int) $f['panneau_id'], 'reference' => $f['reference'], 'commune' => $f['commune'], 'reseau' => $f['reseau'], 'reseauLibelle' => $f['reseau_libelle'], 'detailCouts' => $couts] + $r;
            foreach ($tot as $k => $_) {
                $tot[$k] += $r[$k === 'couts' ? 'couts' : $k];
            }
        }
        $tot['taux'] = $tot['revenu'] > 0 ? round($tot['marge'] / $tot['revenu'] * 100, 1) : null;

        return ['mois' => $mois, 'lignes' => $out, 'totaux' => $tot];
    }

    public function ventes(int $annee, ?int $clientId): array
    {
        $params = ['debut' => $annee.'-01-01', 'fin' => $annee.'-12-31'];
        $filtre = '';
        if ($clientId) {
            $filtre = ' AND c.client_id = :cl';
            $params['cl'] = $clientId;
        }
        $lignes = $this->db->fetchAllAssociative(
            "SELECT c.client_id, c.client_nom, c.id AS contrat_id, c.numero, l.loyer_mensuel_ht, l.date_debut, l.date_fin
               FROM gestion_contrat_ligne l JOIN gestion_contrat_location c ON c.id = l.contrat_id
              WHERE c.statut = 'SIGNE' AND l.date_debut <= :fin AND l.date_fin >= :debut".$filtre.' ORDER BY c.client_nom',
            $params,
        );
        $clients = [];
        $totaux = array_fill(0, 12, 0);
        foreach ($lignes as $l) {
            $cid = (int) $l['client_id'];
            $clients[$cid] ??= ['clientId' => $cid, 'clientNom' => $l['client_nom'], 'mois' => array_fill(0, 12, 0), 'total' => 0, 'contrats' => []];
            $clients[$cid]['contrats'][$l['numero']] = (int) $l['contrat_id'];
            for ($m = 1; $m <= 12; ++$m) {
                $d = new \DateTimeImmutable(sprintf('%d-%02d-01', $annee, $m));
                $f = $d->modify('last day of this month');
                $v = (int) round($l['loyer_mensuel_ht'] * $this->joursCouverts($l, $d, $f) / (int) $f->format('j'));
                $clients[$cid]['mois'][$m - 1] += $v;
                $clients[$cid]['total'] += $v;
                $totaux[$m - 1] += $v;
            }
        }
        foreach ($clients as &$c) {
            $c['contrats'] = array_map(fn ($num, $id) => ['id' => $id, 'numero' => $num], array_keys($c['contrats']), array_values($c['contrats']));
        }

        return ['annee' => $annee, 'clients' => array_values($clients), 'totauxMensuels' => $totaux, 'total' => array_sum($totaux)];
    }

    public function previsions(): array
    {
        $rows = $this->db->fetchAllAssociative('SELECT statut, COUNT(*) AS n, COALESCE(SUM(montant_estime_ht),0) AS montant, COALESCE(SUM(montant_estime_ht * probabilite / 100.0),0) AS pondere FROM gestion_proposition GROUP BY statut');
        $par = ['EN_ATTENTE' => [0, 0], 'ACCEPTEE' => [0, 0], 'REFUSEE' => [0, 0]];
        $potentielle = 0;
        foreach ($rows as $r) {
            $par[$r['statut']] = [(int) $r['n'], (int) $r['montant']];
            if ($r['statut'] === 'EN_ATTENTE') {
                $potentielle = (int) round((float) $r['pondere']);
            }
        }
        $decidees = $par['ACCEPTEE'][0] + $par['REFUSEE'][0];

        return ['prevision' => [
            'enAttente' => ['nombre' => $par['EN_ATTENTE'][0], 'montant' => $par['EN_ATTENTE'][1]],
            'acceptees' => ['nombre' => $par['ACCEPTEE'][0], 'montant' => $par['ACCEPTEE'][1]],
            'refusees' => ['nombre' => $par['REFUSEE'][0], 'montant' => $par['REFUSEE'][1]],
            'ventePotentielle' => $potentielle,
            'tauxTransformation' => $decidees ? round($par['ACCEPTEE'][0] / $decidees * 100, 1) : null,
        ]];
    }

    /** @param array<string,mixed> $l */
    private function joursCouverts(array $l, \DateTimeImmutable $debut, \DateTimeImmutable $fin): int
    {
        $a = max(new \DateTimeImmutable($l['date_debut']), $debut);
        $b = min(new \DateTimeImmutable($l['date_fin']), $fin);

        return $b < $a ? 0 : (int) $a->diff($b)->days + 1;
    }
}
