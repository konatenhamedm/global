<?php

namespace App\Gestion\Application\Proforma;

use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Service\CalculateurProforma;

/**
 * Compose un proforma complet (location + impression + pose + taxes) à partir de lignes libres.
 * Structure d'entrée : { client, attention, date, reference, titre, periode, remisePct,
 *   location: [{libelle, prixUnitaire, quantite}], impression: [...], pose: [...], taxes: {villes:[...], campagnes} }
 */
final class CalculerProforma
{
    public function __construct(private readonly CalculateurProforma $calc = new CalculateurProforma())
    {
    }

    /** @param array<string,mixed> $in @return array<string,mixed> */
    public function __invoke(array $in): array
    {
        $remise = (float) ($in['remisePct'] ?? 0);
        if ($remise < 0 || $remise > 100) {
            throw new DomainException('La remise doit être comprise entre 0 et 100 %.', 'remise_invalide');
        }
        $out = $in + ['blocs' => []];
        $blocs = [];
        if (!empty($in['location'])) {
            $blocs['location'] = $this->calc->location($this->lignes($in['location']), $remise);
        }
        if (!empty($in['impression'])) {
            $ajust = array_values(array_filter(array_map(static fn ($a) => is_array($a) && (int) ($a['montant'] ?? 0) > 0 ? ['libelle' => (string) ($a['libelle'] ?? 'Remise'), 'montant' => (int) $a['montant']] : null, (array) ($in['ajustements'] ?? []))));
            $blocs['impression'] = $ajust ? $this->calc->impressionAjustee($this->lignes($in['impression']), $ajust) : $this->calc->impression($this->lignes($in['impression']));
        }
        if (!empty($in['pose'])) {
            $blocs['pose'] = $this->calc->pose($this->lignes($in['pose']));
        }
        if (!$blocs && empty($in['taxes']['villes'])) {
            throw new DomainException('Le proforma est vide : ajoutez au moins une ligne.', 'proforma_vide');
        }
        $out['blocs'] = $blocs;
        $out['totalGeneralTtc'] = $this->calc->totalGeneral(...array_values($blocs));
        if (!empty($in['taxes']['villes'])) {
            $out['taxes'] = $this->calc->taxes($this->villes($in['taxes']['villes']), max(1, (int) ($in['taxes']['campagnes'] ?? 1)), (float) ($in['taxes']['mois'] ?? 1));
            $out['taxes']['campagnes'] = max(1, (int) ($in['taxes']['campagnes'] ?? 1));
            $out['totalGeneralTtc'] += $out['taxes']['total'];
        }

        return $out;
    }

    /** @param array<int,mixed> $rows @return list<array{libelle:string,prixUnitaire:int,quantite:float|int}> */
    private function lignes(array $rows): array
    {
        return array_map(static function ($r) {
            if (!is_array($r) || !isset($r['libelle'], $r['prixUnitaire'], $r['quantite']) || !is_numeric($r['prixUnitaire']) || !is_numeric($r['quantite'])) {
                throw new DomainException('Ligne de proforma invalide (libellé, prix unitaire et quantité requis).', 'ligne_invalide');
            }

            return ['libelle' => (string) $r['libelle'], 'prixUnitaire' => (int) $r['prixUnitaire'], 'quantite' => $r['quantite'] + 0];
        }, array_values($rows));
    }

    /** @param array<int,mixed> $rows */
    private function villes(array $rows): array
    {
        return array_map(static fn ($r) => ['ville' => (string) ($r['ville'] ?? ''), 'odp' => (int) ($r['odp'] ?? 0), 'tm' => (int) ($r['tm'] ?? 0), 'faces' => (int) ($r['faces'] ?? 0)], array_values($rows));
    }
}
