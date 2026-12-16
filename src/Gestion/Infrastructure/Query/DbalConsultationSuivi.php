<?php

namespace App\Gestion\Infrastructure\Query;

use App\Gestion\Application\Query\ConsultationSuivi;
use App\Gestion\Domain\Service\PolitiqueRelance;
use Doctrine\DBAL\Connection;

/** Lecture du suivi opérationnel : relances à faire, planning des poses et compteurs d'activité. */
final class DbalConsultationSuivi implements ConsultationSuivi
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function alertes(\DateTimeImmutable $maintenant, int $delaiRelanceJours): array
    {
        $politique = new PolitiqueRelance($delaiRelanceJours);
        $last = [];
        foreach ($this->db->fetchAllAssociative('SELECT cible, cible_id, MAX(date_relance) AS derniere, COUNT(*) AS n FROM gestion_relance GROUP BY cible, cible_id') as $r) {
            $last[$r['cible'].':'.$r['cible_id']] = [new \DateTimeImmutable($r['derniere']), (int) $r['n']];
        }
        $out = [];
        $relancables = [
            ['CONTRAT', 'Contrat à faire signer', "SELECT id, numero AS ref, client_nom, client_id, envoye_le AS depuis FROM gestion_contrat_location WHERE statut = 'EN_ATTENTE'"],
            ['PROPOSITION', 'Proposition sans réponse', "SELECT id, reference AS ref, client_nom, client_id, envoye_le AS depuis FROM gestion_proposition WHERE statut = 'EN_ATTENTE'"],
            ['RAPPORT_POSE', 'Rapport de pose à faire valider', 'SELECT id, numero AS ref, client_nom, client_id, envoye_le AS depuis FROM gestion_rapport_pose WHERE envoye_le IS NOT NULL AND valide_le IS NULL'],
        ];
        foreach ($relancables as [$type, $libelle, $sql]) {
            foreach ($this->db->fetchAllAssociative($sql) as $r) {
                $depuis = new \DateTimeImmutable($r['depuis'] ?? $maintenant->format('c'));
                [$derniere, $nb] = $last[$type.':'.$r['id']] ?? [null, 0];
                if ($politique->estARelancer($maintenant, $depuis, $derniere)) {
                    $ech = $politique->prochaineEcheance($depuis, $derniere);
                    $out[] = ['type' => $type, 'libelle' => $libelle, 'id' => (int) $r['id'], 'reference' => $r['ref'], 'clientId' => (int) $r['client_id'], 'clientNom' => $r['client_nom'],
                        'depuis' => $depuis->format('Y-m-d'), 'echeance' => $ech->format('Y-m-d'), 'joursRetard' => (int) $ech->diff($maintenant)->days, 'derniereRelance' => $derniere?->format('Y-m-d'), 'nbRelances' => $nb];
                }
            }
        }
        $horizon = $maintenant->modify('+7 days')->format('Y-m-d');
        foreach ($this->db->fetchAllAssociative("SELECT id, numero, client_nom, client_id, panneau_reference, date_retrait_prevue FROM gestion_commande_impression WHERE statut_pose = 'POSEE' AND date_retrait_prevue IS NOT NULL AND date_retrait_prevue <= :h ORDER BY date_retrait_prevue", ['h' => $horizon]) as $r) {
            $ech = new \DateTimeImmutable($r['date_retrait_prevue']);
            $out[] = ['type' => 'RETRAIT', 'libelle' => 'Visuel à retirer', 'id' => (int) $r['id'], 'reference' => $r['numero'].' · '.$r['panneau_reference'], 'clientId' => (int) $r['client_id'], 'clientNom' => $r['client_nom'],
                'depuis' => null, 'echeance' => $ech->format('Y-m-d'), 'joursRetard' => $ech < $maintenant->setTime(0, 0) ? (int) $ech->diff($maintenant)->days : 0, 'derniereRelance' => null, 'nbRelances' => 0];
        }
        usort($out, fn ($a, $b) => $b['joursRetard'] <=> $a['joursRetard'] ?: strcmp($a['echeance'], $b['echeance']));

        return $out;
    }

    public function planningPoses(\DateTimeImmutable $du, \DateTimeImmutable $au): array
    {
        $rows = $this->db->fetchAllAssociative(
            "SELECT id, numero, client_nom, panneau_reference, statut_pose, date_pose_prevue, date_retrait_prevue, date_pose_reelle, date_retrait_reel
               FROM gestion_commande_impression
              WHERE (date_pose_prevue BETWEEN :d AND :a) OR (date_retrait_prevue BETWEEN :d AND :a)
              ORDER BY COALESCE(date_pose_prevue, date_retrait_prevue)",
            ['d' => $du->format('Y-m-d'), 'a' => $au->format('Y-m-d')],
        );

        return array_map(fn ($r) => [
            'id' => (int) $r['id'], 'numero' => $r['numero'], 'clientNom' => $r['client_nom'], 'panneau' => $r['panneau_reference'], 'statutPose' => $r['statut_pose'],
            'datePosePrevue' => $r['date_pose_prevue'], 'dateRetraitPrevue' => $r['date_retrait_prevue'], 'datePoseReelle' => $r['date_pose_reelle'], 'dateRetraitReel' => $r['date_retrait_reel'],
        ], $rows);
    }

    public function compteurs(): array
    {
        $n = fn (string $sql): int => (int) $this->db->fetchOne($sql);

        return [
            'contratsEnAttente' => $n("SELECT COUNT(*) FROM gestion_contrat_location WHERE statut = 'EN_ATTENTE'"),
            'contratsImpayes' => $n("SELECT COUNT(*) FROM gestion_contrat_location WHERE statut_paiement <> 'PAYE' AND statut = 'SIGNE'"),
            'propositionsEnAttente' => $n("SELECT COUNT(*) FROM gestion_proposition WHERE statut = 'EN_ATTENTE'"),
            'posesAPlanifier' => $n("SELECT COUNT(*) FROM gestion_commande_impression WHERE statut_pose = 'A_PLANIFIER'"),
            'rapportsEnAttente' => $n('SELECT COUNT(*) FROM gestion_rapport_pose WHERE envoye_le IS NOT NULL AND valide_le IS NULL'),
        ];
    }
}
