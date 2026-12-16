<?php

namespace App\Gestion\Infrastructure\Document;

/**
 * Modèle d'affichage d'un proforma, commun au rendu PDF et au rendu Excel : les deux produisent exactement les mêmes lignes.
 * Reproduit la structure des gabarits Global Outdoor Systems (location & impression, location seule, impression seule, taxes ODP/TM).
 *
 * Types : LOCATION_IMPRESSION · LOCATION · IMPRESSION · TAXES
 */
final class ProformaVue
{
    public const TYPES = ['LOCATION_IMPRESSION', 'LOCATION', 'IMPRESSION', 'TAXES'];

    public static function n(int|float $v): string
    {
        return number_format((int) round($v), 0, '.', ',');
    }

    public static function dateFr(?string $iso): string
    {
        $t = $iso ? strtotime($iso) : false;

        return $t ? date('d/m/Y', $t) : date('d/m/Y');
    }

    /** @param array<string,mixed> $p résultat de CalculerProforma @param array<string,mixed> $soc profil société @return array<string,mixed> */
    public static function construire(array $p, array $soc, bool $signer): array
    {
        $type = in_array($p['type'] ?? null, self::TYPES, true) ? $p['type'] : self::deviner($p);
        $b = $p['blocs'] ?? [];
        $nbBlocs = count($b);
        $ref = trim((string) ($p['reference'] ?? ''));
        $periode = trim((string) ($p['periode'] ?? ''));
        $nbFaces = self::nbFaces($p);

        [$titreDefaut, $suffixe] = match ($type) {
            'TAXES' => ['PROFORMA CAMPAGNE TAXES ODP & TM'.($nbFaces ? ' - '.$nbFaces.' PANNEAUX' : ''), 'Taxes'],
            'IMPRESSION' => ['PROFORMA IMPRESSION DE VISUEL', 'Impression de visuel'],
            'LOCATION' => ['PROFORMA LOCATION DE SITE'.($nbFaces > 1 ? 'S' : ''), 'LOCATION'],
            default => ['PROFORMA LOCATION'.($nbFaces ? ' DE '.$nbFaces.' SITES' : '').' & IMPRESSION DE VISUELS', 'LOCATION & IMPRESSION'],
        };
        $rows = [];
        $n = 0;
        if (isset($b['location'])) {
            $loc = $b['location'];
            $rows[] = ['k' => 'bar', 't' => (string) ($p['locationTitre'] ?? 'LOCATION DE SITES'.($periode ? ' - '.$periode : ''))];
            $sites = (array) ($p['sites'] ?? []);
            $prixUnique = count($loc['lignes']) === 1 ? self::n($loc['lignes'][0]['prixUnitaire']).' F CFA HT /Face/ mois' : null;
            if ($sites) {
                foreach ($sites as $g) {
                    if (!empty($g['reseau'])) {
                        $rows[] = ['k' => 'sub', 't' => (string) $g['reseau']];
                    }
                    $rows[] = ['k' => 'sites', 'villes' => array_map(static fn ($v) => ['ville' => mb_strtoupper((string) ($v['ville'] ?? '')), 'refs' => array_map(static fn ($r) => trim(($r['reference'] ?? '').'  '.($r['emplacement'] ?? '')), (array) ($v['refs'] ?? []))], (array) ($g['villes'] ?? [])), 'droite' => $type === 'LOCATION' || !empty($p['afficherPrixFace']) ? $prixUnique : null];
                }
            } else {
                $rows[] = ['k' => 'detail', 'l' => array_map(static fn ($l) => (string) $l['libelle'], $loc['lignes']), 'r' => array_map(static fn ($l) => self::n($l['prixUnitaire']).' F CFA × '.$l['quantite'], $loc['lignes'])];
            }
            $rows[] = ['k' => 'ligne', 'l' => 'TOTAL HT LOCATION'.($nbFaces ? ' POUR '.$nbFaces.' FACE'.($nbFaces > 1 ? 'S' : '') : ''), 'v' => self::n($loc['totalHt']), 's' => 'b'];
            if ($loc['remise'] > 0) {
                $pct = $loc['totalHt'] ? rtrim(rtrim(number_format($loc['remise'] / $loc['totalHt'] * 100, 2, '.', ''), '0'), '.') : '0';
                $rows[] = ['k' => 'ligne', 'l' => 'Remise commerciale '.$pct.'%', 'v' => self::n($loc['remise']), 's' => 'i'];
                $rows[] = ['k' => 'ligne', 'l' => 'Total HT après remise commerciale '.$pct.'%', 'v' => self::n($loc['htApresRemise']), 's' => 'bi'];
            }
            $rows[] = ['k' => 'ligne', 'l' => 'TVA 18%', 'v' => self::n($loc['tva']), 's' => 'i'];
            $rows[] = ['k' => 'ligne', 'l' => 'TSP 3%', 'v' => self::n($loc['tsp']), 's' => 'i'];
            ++$n;
            $rows[] = $nbBlocs > 1 || $type === 'LOCATION_IMPRESSION' ? ['k' => 'total', 'l' => 'SOUS-TOTAL '.$n.' LOCATION TTC', 'v' => self::n($loc['ttc']), 'tone' => 'blue'] : ['k' => 'total', 'l' => 'GRAND TOTAL TTC', 'v' => self::n($loc['ttc']), 'tone' => 'none'];
        }
        if (isset($b['impression'])) {
            $imp = $b['impression'];
            $seul = $type === 'IMPRESSION';
            $rows[] = ['k' => 'bar', 't' => $seul ? 'IMPRESSION DE VISUEL' : 'IMPRESSION DE VISUELS'.(empty($p['impressionTitre']) ? '' : ' - '.$p['impressionTitre'])];
            if ($seul && !empty($p['impressionDescription'])) {
                $rows[] = ['k' => 'detail', 'l' => array_values(array_filter(array_map('trim', explode("\n", (string) $p['impressionDescription'])))), 'r' => [self::n($imp['totalHt']).' F CFA']];
            } else {
                $rows[] = ['k' => 'detail', 'l' => array_map(static fn ($l) => $l['libelle'], $imp['lignes']), 'r' => array_map(static fn ($l) => self::n($l['prixUnitaire']).' F CFA'.($l['quantite'] > 1 ? ' / unité' : ''), $imp['lignes'])];
            }
            $rows[] = ['k' => 'ligne', 'l' => $seul ? 'TOTAL HT' : 'TOTAL HT Impression', 'v' => self::n($imp['totalHt']), 's' => 'b'];
            foreach ($imp['ajustements'] ?? [] as $a) {
                $rows[] = ['k' => 'ligne', 'l' => (string) $a['libelle'], 'v' => '-'.self::n($a['montant']), 's' => 'i'];
            }
            if (!empty($imp['ajustements'])) {
                $rows[] = ['k' => 'ligne', 'l' => 'Total HT', 'v' => self::n($imp['htApresRemise']), 's' => 'bi'];
            }
            $rows[] = ['k' => 'ligne', 'l' => 'TVA 18%', 'v' => self::n($imp['tva']), 's' => 'i'];
            ++$n;
            $rows[] = $nbBlocs > 1 ? ['k' => 'total', 'l' => 'SOUS-TOTAL '.$n.' IMPRESSION TTC', 'v' => self::n($imp['ttc']), 'tone' => 'salmon'] : ['k' => 'total', 'l' => 'TOTAL TTC IMPRESSION', 'v' => self::n($imp['ttc']), 'tone' => 'salmon'];
        }
        if (isset($b['pose'])) {
            $pose = $b['pose'];
            $rows[] = ['k' => 'bar', 't' => (string) ($p['poseTitre'] ?? 'POSE / DEPOSE DE VISUELS')];
            $rows[] = ['k' => 'detail', 'l' => array_values(array_filter(array_map('trim', explode("\n", (string) ($p['poseDescription'] ?? ''))))), 'r' => array_map(static fn ($l) => self::n($l['prixUnitaire']).' F CFA '.$l['libelle'].' x '.$l['quantite'], $pose['lignes']), 'align' => 'right'];
            $rows[] = ['k' => 'ligne', 'l' => 'Total HT Pose /Dépose', 'v' => self::n($pose['totalHt']), 's' => 'b'];
            $rows[] = ['k' => 'ligne', 'l' => 'TVA 18%', 'v' => self::n($pose['tva']), 's' => 'i'];
            ++$n;
            $rows[] = ['k' => 'total', 'l' => 'SOUS-TOTAL '.$n.' POSE TTC', 'v' => self::n($pose['ttc']), 'tone' => 'cream'];
        }
        if ($nbBlocs > 1) {
            $rows[] = ['k' => 'grand', 'l' => 'TOTAL GENERAL TTC', 'v' => self::n($p['totalGeneralTtc'] ?? 0)];
        }
        $rows[] = ['k' => 'info', 'l' => 'Règlement', 'v' => (string) ($p['reglement'] ?? $soc['reglement'])];
        if (!empty($p['interetsRetard'] ?? $soc['interetsRetard']) && $type !== 'TAXES') {
            $rows[] = ['k' => 'info', 'l' => 'Intérêts de retard', 'v' => (string) ($p['interetsRetard'] ?? $soc['interetsRetard'])];
        }

        $taxes = null;
        if ($type === 'TAXES' && !empty($p['taxes'])) {
            $c = (int) ($p['taxes']['campagnes'] ?? 1);
            $taxes = [
                'titre' => (string) ($p['taxesTitre'] ?? 'TAXES ODP & TM/ ville'.($c > 1 ? ' - '.$c.' campagnes' : '').($periode ? ' - '.$periode : '')),
                'campagnes' => $c,
                'villes' => array_map(static fn ($v) => ['ville' => mb_strtoupper($v['ville']).' '.$v['faces'].' face'.($v['faces'] > 1 ? 's' : ''), 'odp' => self::n($v['odp']), 'tm' => self::n($v['tm']), 'parFace' => self::n($v['parFace']), 'total' => self::n($v['total'])], $p['taxes']['villes']),
                'total' => self::n($p['taxes']['total']),
            ];
        }

        return [
            'type' => $type,
            'societe' => $soc,
            'titre' => (string) (($p['titre'] ?? '') !== '' ? $p['titre'] : $titreDefaut),
            'refLigne' => 'Proforma N°'.($ref !== '' ? $ref : '—').' / '.$suffixe,
            'to' => mb_strtoupper((string) ($p['client'] ?? '')),
            'attn' => (string) ($p['attention'] ?? ''),
            'date' => self::dateFr($p['date'] ?? null),
            'from' => (string) $soc['signataireNom'],
            'pages' => '1',
            'rows' => $rows,
            'taxes' => $taxes,
            'conditions' => (string) ($p['conditionsReglement'] ?? $soc['conditionsReglement']),
            'signer' => $signer,
            'totalGeneral' => self::n($p['totalGeneralTtc'] ?? 0),
        ];
    }

    private static function deviner(array $p): string
    {
        $b = $p['blocs'] ?? [];
        if (!$b && !empty($p['taxes'])) {
            return 'TAXES';
        }
        if (isset($b['location'])) {
            return count($b) > 1 ? 'LOCATION_IMPRESSION' : 'LOCATION';
        }

        return isset($b['impression']) && count($b) === 1 ? 'IMPRESSION' : 'LOCATION_IMPRESSION';
    }

    private static function nbFaces(array $p): int
    {
        if (!empty($p['nbFaces'])) {
            return (int) $p['nbFaces'];
        }
        $t = 0;
        foreach ((array) ($p['sites'] ?? []) as $g) {
            foreach ((array) ($g['villes'] ?? []) as $v) {
                $t += count((array) ($v['refs'] ?? []));
            }
        }
        if (!$t && !empty($p['taxes']['villes'])) {
            $t = array_sum(array_column($p['taxes']['villes'], 'faces'));
        }

        return $t;
    }
}
