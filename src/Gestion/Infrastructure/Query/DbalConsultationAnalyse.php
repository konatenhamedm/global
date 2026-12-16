<?php

namespace App\Gestion\Infrastructure\Query;

use App\Gestion\Application\Query\ConsultationAnalyse;
use Doctrine\DBAL\Connection;

/**
 * Analyse d'activité sur une période. Chiffre d'affaires = loyers des contrats signés, au prorata journalier
 * (même règle que « Ventes clients »). Granularité automatique : jour (≤ 31 j), semaine (≤ 120 j), mois au-delà.
 */
final class DbalConsultationAnalyse implements ConsultationAnalyse
{
    private const MAX_JOURS = 800;

    public function __construct(private readonly Connection $db)
    {
    }

    public function analyser(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $reseau, ?int $clientId): array
    {
        $debut = $debut->setTime(0, 0);
        $fin = $fin->setTime(0, 0);
        if ($fin < $debut) {
            [$debut, $fin] = [$fin, $debut];
        }
        if ($debut->diff($fin)->days > self::MAX_JOURS) {
            $debut = $fin->modify('-'.self::MAX_JOURS.' days');
        }
        $jours = (int) $debut->diff($fin)->days + 1;
        $gran = $jours <= 31 ? 'jour' : ($jours <= 120 ? 'semaine' : 'mois');
        $buckets = $this->buckets($debut, $fin, $gran);

        $lignes = $this->lignes($debut, $fin, $reseau, null);
        $lignesClient = $clientId ? array_values(array_filter($lignes, fn ($l) => (int) $l['client_id'] === $clientId)) : $lignes;

        // CA par période / réseau / client
        $ca = array_fill(0, count($buckets), 0.0);
        $parReseau = [];
        $parClient = [];
        $this->ventiler($lignesClient, $debut, $fin, $buckets, $ca, $parReseau, $parClient);
        $total = (int) round(array_sum($ca));

        // Période précédente (même durée, juste avant) pour la comparaison
        $prevFin = $debut->modify('-1 day');
        $prevDebut = $prevFin->modify('-'.($jours - 1).' days');
        $prev = array_fill(0, 1, 0.0);
        $lp = $this->lignes($prevDebut, $prevFin, $reseau, $clientId);
        $bp = [['debut' => $prevDebut, 'fin' => $prevFin, 'label' => '']];
        $pr = $pc = [];
        $this->ventiler($lp, $prevDebut, $prevFin, $bp, $prev, $pr, $pc);

        // Occupation (indépendante du filtre client) : part des faces louées à la fin de chaque période
        $totalFaces = $this->nbFaces($reseau);
        $occ = [];
        foreach ($buckets as $b) {
            $jour = $b['fin'];
            $pris = [];
            foreach ($lignes as $l) {
                if ($l['date_debut'] <= $jour->format('Y-m-d') && $l['date_fin'] >= $jour->format('Y-m-d')) {
                    $pris[$l['panneau_id']] = true;
                }
            }
            $occ[] = ['label' => $b['label'], 'occupes' => count($pris), 'taux' => $totalFaces ? round(count($pris) / $totalFaces * 100, 1) : 0.0];
        }

        $d = $debut->format('Y-m-d 00:00:00');
        $f = $fin->format('Y-m-d 23:59:59');
        $filtreC = $clientId ? ' AND client_id = '.(int) $clientId : '';

        $statuts = $this->db->fetchAllAssociative("SELECT statut, COUNT(*) AS n FROM gestion_contrat_location WHERE created_at BETWEEN :d AND :f{$filtreC} GROUP BY statut", ['d' => $d, 'f' => $f]);
        $signes = (int) $this->db->fetchOne("SELECT COUNT(*) FROM gestion_contrat_location WHERE statut = 'SIGNE' AND signe_le BETWEEN :d AND :f{$filtreC}", ['d' => $d, 'f' => $f]);
        $props = $this->db->fetchAllAssociative("SELECT statut, COUNT(*) AS n, COALESCE(SUM(montant_estime_ht),0) AS m FROM gestion_proposition WHERE created_at BETWEEN :d AND :f{$filtreC} GROUP BY statut", ['d' => $d, 'f' => $f]);
        $imp = $this->db->fetchAllAssociative("SELECT created_at, montant_impression_ht + montant_pose_ht AS m FROM gestion_commande_impression WHERE created_at BETWEEN :d AND :f{$filtreC}", ['d' => $d, 'f' => $f]);
        $impSerie = array_fill(0, count($buckets), 0);
        foreach ($imp as $r) {
            $i = $this->indexDe(new \DateTimeImmutable(substr((string) $r['created_at'], 0, 10)), $buckets);
            if ($i !== null) {
                $impSerie[$i] += (int) $r['m'];
            }
        }

        $accept = $this->n($props, 'ACCEPTEE');
        $refus = $this->n($props, 'REFUSEE');
        arsort($parReseau);
        uasort($parClient, fn ($a, $b) => $b <=> $a);
        $libelles = $this->libellesReseaux();

        return [
            'periode' => ['debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d'), 'jours' => $jours, 'granularite' => $gran],
            'ca' => ['total' => $total, 'precedent' => (int) round($prev[0]), 'variation' => $prev[0] > 0 ? round(($total - $prev[0]) / $prev[0] * 100, 1) : null],
            'serieCa' => array_map(fn ($b, $v, $i) => ['label' => $b['label'], 'ca' => (int) round($v), 'impression' => $impSerie[$i]], $buckets, $ca, array_keys($buckets)),
            'serieOccupation' => $occ,
            'caParReseau' => array_map(fn ($code, $v) => ['reseau' => $code, 'libelle' => $libelles[$code] ?? $code, 'ca' => (int) round($v)], array_keys($parReseau), array_values($parReseau)),
            'topClients' => array_map(fn ($n, $v) => ['client' => $n, 'ca' => (int) round($v)], array_slice(array_keys($parClient), 0, 8), array_slice(array_values($parClient), 0, 8)),
            'contratsParStatut' => array_map(fn ($r) => ['statut' => $r['statut'], 'nombre' => (int) $r['n']], $statuts),
            'propositions' => array_map(fn ($r) => ['statut' => $r['statut'], 'nombre' => (int) $r['n'], 'montant' => (int) $r['m']], $props),
            'indicateurs' => [
                'contratsSignes' => $signes,
                'clientsActifs' => count($parClient),
                'panierMoyen' => $signes ? (int) round($total / max(1, $signes)) : null,
                'caImpression' => array_sum($impSerie),
                'tauxTransformation' => ($accept + $refus) ? round($accept / ($accept + $refus) * 100, 1) : null,
                'tauxOccupationMoyen' => $occ ? round(array_sum(array_column($occ, 'taux')) / count($occ), 1) : 0.0,
                'faces' => $totalFaces,
            ],
        ];
    }

    /** @param list<array<string,mixed>> $rows */
    private function n(array $rows, string $statut): int
    {
        foreach ($rows as $r) {
            if ($r['statut'] === $statut) {
                return (int) $r['n'];
            }
        }

        return 0;
    }

    /** @return list<array<string,mixed>> */
    private function lignes(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $reseau, ?int $clientId): array
    {
        $p = ['d' => $debut->format('Y-m-d'), 'f' => $fin->format('Y-m-d')];
        $w = '';
        if ($reseau) {
            $w .= ' AND f.reseau = :r';
            $p['r'] = $reseau;
        }
        if ($clientId) {
            $w .= ' AND c.client_id = :c';
            $p['c'] = $clientId;
        }

        return $this->db->fetchAllAssociative(
            "SELECT c.client_id, c.client_nom, l.panneau_id, l.loyer_mensuel_ht, l.date_debut, l.date_fin, COALESCE(f.reseau, 'NON_CLASSE') AS reseau
               FROM gestion_contrat_ligne l JOIN gestion_contrat_location c ON c.id = l.contrat_id
               LEFT JOIN gestion_fiche_panneau f ON f.panneau_id = l.panneau_id
              WHERE c.statut = 'SIGNE' AND l.date_debut <= :f AND l.date_fin >= :d".$w,
            $p,
        );
    }

    private function nbFaces(?string $reseau): int
    {
        if ($reseau) {
            return (int) $this->db->fetchOne('SELECT COUNT(*) FROM panneau p JOIN gestion_fiche_panneau f ON f.panneau_id = p.id WHERE p.actif = :a AND f.reseau = :r', ['a' => true, 'r' => $reseau], ['a' => \Doctrine\DBAL\ParameterType::BOOLEAN]);
        }

        return (int) $this->db->fetchOne('SELECT COUNT(*) FROM panneau WHERE actif = :a', ['a' => true], ['a' => \Doctrine\DBAL\ParameterType::BOOLEAN]);
    }

    /** @return array<string,string> */
    private function libellesReseaux(): array
    {
        $o = [];
        foreach ($this->db->fetchAllAssociative('SELECT code, libelle FROM gestion_reseau') as $r) {
            $o[$r['code']] = $r['libelle'];
        }
        $o['NON_CLASSE'] = 'Non classé';

        return $o;
    }

    /** @return list<array{debut:\DateTimeImmutable, fin:\DateTimeImmutable, label:string}> */
    private function buckets(\DateTimeImmutable $debut, \DateTimeImmutable $fin, string $gran): array
    {
        $out = [];
        $c = $debut;
        while ($c <= $fin) {
            if ($gran === 'jour') {
                $e = $c;
                $label = $c->format('d/m');
            } elseif ($gran === 'semaine') {
                $e = min($c->modify('sunday this week'), $fin);
                $label = $c->format('d/m');
            } else {
                $e = min($c->modify('last day of this month'), $fin);
                $label = $c->format('m/Y');
            }
            $out[] = ['debut' => $c, 'fin' => $e, 'label' => $label];
            $c = $e->modify('+1 day');
        }

        return $out;
    }

    /** @param list<array<string,mixed>> $buckets */
    private function indexDe(\DateTimeImmutable $j, array $buckets): ?int
    {
        foreach ($buckets as $i => $b) {
            if ($j >= $b['debut'] && $j <= $b['fin']) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Répartit le loyer journalier de chaque ligne dans les périodes, par réseau et par client.
     *
     * @param list<array<string,mixed>> $lignes @param list<array<string,mixed>> $buckets
     * @param array<int,float> $ca @param array<string,float> $parReseau @param array<string,float> $parClient
     */
    private function ventiler(array $lignes, \DateTimeImmutable $debut, \DateTimeImmutable $fin, array $buckets, array &$ca, array &$parReseau, array &$parClient): void
    {
        foreach ($lignes as $l) {
            $a = max(new \DateTimeImmutable($l['date_debut']), $debut);
            $b = min(new \DateTimeImmutable($l['date_fin']), $fin);
            for ($j = $a; $j <= $b; $j = $j->modify('+1 day')) {
                $v = $l['loyer_mensuel_ht'] / (int) $j->format('t');
                $i = $this->indexDe($j, $buckets);
                if ($i === null) {
                    continue;
                }
                $ca[$i] += $v;
                $parReseau[$l['reseau']] = ($parReseau[$l['reseau']] ?? 0) + $v;
                $parClient[$l['client_nom']] = ($parClient[$l['client_nom']] ?? 0) + $v;
            }
        }
    }
}
