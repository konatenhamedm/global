<?php

namespace App\Gestion\Domain\Service;

/**
 * Règles de calcul des proformas Global Outdoor Systems (gabarits Excel/PDF fournis) :
 *   Location : HT − remise → TVA 18 % + TSP 3 % → TTC
 *   Impression : HT → TVA 18 % → TTC            (pas de TSP)
 *   Pose / dépose : HT (lignes libres) → TVA 18 %
 * Tous les montants sont des entiers en F CFA, arrondis à l'unité (demi supérieur).
 */
final class CalculateurProforma
{
    public const TVA = 0.18;
    public const TSP = 0.03;

    /**
     * @param list<array{libelle:string, prixUnitaire:int, quantite:float|int}> $lignes
     * @return array{lignes:list<array{libelle:string,prixUnitaire:int,quantite:float|int,total:int}>, totalHt:int, remise:int, htApresRemise:int, tva:int, tsp:int, ttc:int}
     */
    public function location(array $lignes, float $remisePct = 0.0): array
    {
        return $this->bloc($lignes, $remisePct, true);
    }

    /** @param list<array{libelle:string, prixUnitaire:int, quantite:float|int}> $lignes */
    public function impression(array $lignes, float $remisePct = 0.0): array
    {
        return $this->bloc($lignes, $remisePct, false);
    }

    /**
     * Impression avec ajustements en montant (ex. « 1 pose & dépose déjà facturée », remise commerciale) déduits du HT avant TVA.
     *
     * @param list<array{libelle:string, prixUnitaire:int, quantite:float|int}> $lignes
     * @param list<array{libelle:string, montant:int}> $ajustements montants positifs = déductions
     */
    public function impressionAjustee(array $lignes, array $ajustements): array
    {
        $b = $this->bloc($lignes, 0.0, false);
        $deduit = array_sum(array_column($ajustements, 'montant'));
        $ht = max(0, $b['totalHt'] - $deduit);
        $tva = self::arrondi($ht * self::TVA);

        return ['ajustements' => $ajustements, 'remise' => $deduit, 'htApresRemise' => $ht, 'tva' => $tva, 'ttc' => $ht + $tva] + $b;
    }

    /** @param list<array{libelle:string, prixUnitaire:int, quantite:float|int}> $lignes */
    public function pose(array $lignes): array
    {
        return $this->bloc($lignes, 0.0, false);
    }

    /**
     * Taxes ODP + TM : (ODP + TM mensuels) × nombre de faces × campagnes, par ville (proforma « Taxes »).
     *
     * @param list<array{ville:string, odp:int, tm:int, faces:int}> $villes
     * @return array{villes:list<array{ville:string,odp:int,tm:int,faces:int,parFace:int,total:int}>, total:int}
     */
    public function taxes(array $villes, int $campagnes = 1, float $mois = 1.0): array
    {
        $out = [];
        $total = 0;
        foreach ($villes as $v) {
            $parFace = $v['odp'] + $v['tm'];
            $t = self::arrondi($parFace * $v['faces'] * $campagnes * $mois);
            $out[] = $v + ['parFace' => $parFace, 'total' => $t];
            $total += $t;
        }

        return ['villes' => $out, 'total' => $total];
    }

    /**
     * @param array{totalHt:int, tva:int, tsp:int, ttc:int} ...$blocs
     */
    public function totalGeneral(array ...$blocs): int
    {
        return array_sum(array_column($blocs, 'ttc'));
    }

    private function bloc(array $lignes, float $remisePct, bool $tsp): array
    {
        $detail = [];
        $totalHt = 0;
        foreach ($lignes as $l) {
            $t = self::arrondi($l['prixUnitaire'] * $l['quantite']);
            $detail[] = $l + ['total' => $t];
            $totalHt += $t;
        }
        $remise = self::arrondi($totalHt * $remisePct / 100);
        $ht = $totalHt - $remise;
        $tva = self::arrondi($ht * self::TVA);
        $taxeTsp = $tsp ? self::arrondi($ht * self::TSP) : 0;

        return ['lignes' => $detail, 'totalHt' => $totalHt, 'remise' => $remise, 'htApresRemise' => $ht, 'tva' => $tva, 'tsp' => $taxeTsp, 'ttc' => $ht + $tva + $taxeTsp];
    }

    public static function arrondi(float|int $v): int
    {
        return (int) round($v, 0, PHP_ROUND_HALF_UP);
    }
}
