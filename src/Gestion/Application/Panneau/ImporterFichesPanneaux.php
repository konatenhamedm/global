<?php

namespace App\Gestion\Application\Panneau;

use App\Gestion\Application\Port\PanneauCatalogue;
use App\Gestion\Domain\Repository\ReseauRepository;
use App\Gestion\Domain\Exception\DomainException;

/**
 * Importe en masse réseaux et coûts depuis un tableur existant. Colonnes reconnues (insensibles à la casse/aux accents) :
 * reference · reseau · loyer_landlord · taxe_odp · taxe_municipale_m2 · surface_m2 · electricite · taxe_fonciere · tarif_mensuel
 */
final class ImporterFichesPanneaux
{
    private const ALIAS = [
        'reference' => ['reference', 'ref', 'code', 'n_de_site', 'numero_du_site', 'site'],
        'reseau' => ['reseau', 'categorie', 'type', 'format_reseau'],
        'loyer' => ['loyer_landlord', 'loyer', 'landlord', 'loyer_mensuel_landlord'],
        'odp' => ['taxe_odp', 'odp'],
        'tm' => ['taxe_municipale_m2', 'tm_m2', 'taxe_municipale_par_m2', 'tm'],
        'surface' => ['surface_m2', 'surface', 'm2'],
        'elec' => ['electricite', 'cout_electricite'],
        'foncier' => ['taxe_fonciere', 'foncier'],
        'tarif' => ['tarif_mensuel', 'tarif', 'location_mensuelle', 'prix'],
    ];

    public function __construct(private readonly PanneauCatalogue $panneaux, private readonly DefinirFichePanneau $definir, private readonly ReseauRepository $reseaux)
    {
    }

    /**
     * @param list<array<string,mixed>> $lignes lignes indexées par en-tête brut
     * @return array{importes:int, erreurs:list<array{ligne:int,message:string}>}
     */
    public function __invoke(array $lignes): array
    {
        if ($lignes === []) {
            throw new DomainException('Le fichier est vide.', 'import_vide');
        }
        $ok = 0;
        $erreurs = [];
        foreach ($lignes as $i => $brut) {
            $n = $i + 2; // ligne Excel (1 = en-tête)
            $row = $this->normaliser($brut);
            try {
                $ref = trim((string) ($row['reference'] ?? ''));
                if ($ref === '') {
                    throw new DomainException('Référence manquante.');
                }
                $p = $this->panneaux->trouverParReference($ref) ?? throw new DomainException(sprintf('Panneau « %s » introuvable dans le catalogue.', $ref));
                $cat = $this->reseau((string) ($row['reseau'] ?? ''));
                ($this->definir)($p->id, $cat, $this->entier($row['loyer'] ?? 0), $this->entier($row['odp'] ?? 0), (float) ($row['tm'] ?? 0),
                    isset($row['surface']) && $row['surface'] !== '' ? (float) $row['surface'] : null, $this->entier($row['elec'] ?? 0), $this->entier($row['foncier'] ?? 0), $this->entier($row['tarif'] ?? 0));
                ++$ok;
            } catch (DomainException $e) {
                $erreurs[] = ['ligne' => $n, 'message' => $e->getMessage()];
            }
        }

        return ['importes' => $ok, 'erreurs' => $erreurs];
    }

    /** Retrouve le réseau par son code ou son libellé (sans accents ni casse). */
    private function reseau(string $v): string
    {
        $cle = fn (string $x): string => preg_replace('/[^A-Z0-9]/', '', strtoupper($this->sansAccent($x)));
        foreach ($this->reseaux->all() as $r) {
            if ($cle($v) !== '' && ($cle($v) === $cle($r->code()) || $cle($v) === $cle($r->libelle()))) {
                return $r->code();
            }
        }
        foreach ($this->reseaux->all() as $r) { // « 4x3 intérieur » ↔ « 4x3 (intérieur du pays) »
            if (strlen($cle($v)) >= 3 && str_starts_with($cle($r->libelle()), $cle($v))) {
                return $r->code();
            }
        }
        throw new DomainException(sprintf('Réseau « %s » inconnu : créez-le dans le paramétrage ou corrigez le fichier.', $v));
    }

    private function entier(mixed $v): int
    {
        return (int) round((float) preg_replace('/[^0-9.\-]/', '', str_replace(',', '.', (string) $v)));
    }

    /** @param array<string,mixed> $brut @return array<string,mixed> */
    private function normaliser(array $brut): array
    {
        $plat = [];
        foreach ($brut as $k => $v) {
            $plat[trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($this->sansAccent((string) $k))) ?? '', '_')] = $v;
        }
        $out = [];
        foreach (self::ALIAS as $cle => $alias) {
            foreach ($alias as $a) {
                if (array_key_exists($a, $plat) && $plat[$a] !== null && $plat[$a] !== '') {
                    $out[$cle] = $plat[$a];
                    break;
                }
            }
        }

        return $out;
    }

    private function sansAccent(string $s): string
    {
        return \transliterator_transliterate('NFD; [:Nonspacing Mark:] Remove; NFC', $s) ?: $s;
    }
}
