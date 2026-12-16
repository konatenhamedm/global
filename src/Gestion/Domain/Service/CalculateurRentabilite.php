<?php

namespace App\Gestion\Domain\Service;

/** Rentabilité mensuelle d'un panneau et de l'ensemble impression + pose (cahier des charges §2.1/§2.2). */
final class CalculateurRentabilite
{
    /**
     * @param int $revenuMensuelHt location HT du mois
     * @param array{loyerLandlord:int, taxeOdp:int, taxeMunicipale:int, electricite:int, taxeFonciere:int} $couts
     * @return array{revenu:int, couts:int, marge:int, taux:?float}
     */
    public function panneau(int $revenuMensuelHt, array $couts): array
    {
        $total = array_sum($couts);
        $marge = $revenuMensuelHt - $total;

        return ['revenu' => $revenuMensuelHt, 'couts' => $total, 'marge' => $marge, 'taux' => $revenuMensuelHt > 0 ? round($marge / $revenuMensuelHt * 100, 1) : null];
    }

    /**
     * La pose n'entre pas dans le chiffre d'affaires de la commande mais dans son coût de revient.
     *
     * @return array{vente:int, couts:int, marge:int, taux:?float}
     */
    public function impressionEtPose(int $venteImpressionHt, int $coutPose, int $coutProduction = 0): array
    {
        $couts = $coutPose + $coutProduction;
        $marge = $venteImpressionHt - $couts;

        return ['vente' => $venteImpressionHt, 'couts' => $couts, 'marge' => $marge, 'taux' => $venteImpressionHt > 0 ? round($marge / $venteImpressionHt * 100, 1) : null];
    }

    /** Taxe municipale = surface (m²) × tarif communal par m² et par mois. */
    public function taxeMunicipaleMensuelle(float $surfaceM2, float $tarifParM2): int
    {
        return CalculateurProforma::arrondi($surfaceM2 * $tarifParM2);
    }
}
