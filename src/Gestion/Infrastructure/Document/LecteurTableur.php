<?php

namespace App\Gestion\Infrastructure\Document;

use App\Gestion\Domain\Exception\DomainException;
use PhpOffice\PhpSpreadsheet\IOFactory;

/** Lit un classeur Excel/CSV : la 1re ligne donne les en-têtes. */
final class LecteurTableur
{
    /** @return list<array<string,mixed>> */
    public function lire(string $chemin, string $nomOriginal): array
    {
        $ext = strtolower(pathinfo($nomOriginal, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            throw new DomainException('Format non pris en charge (xlsx, xls ou csv).', 'fichier_invalide');
        }
        try {
            $rows = IOFactory::load($chemin)->getActiveSheet()->toArray(null, true, true, false);
        } catch (\Throwable) {
            throw new DomainException('Fichier illisible.', 'fichier_invalide');
        }
        $entetes = array_shift($rows) ?? [];
        $out = [];
        foreach ($rows as $r) {
            if (!array_filter($r, fn ($v) => $v !== null && $v !== '')) {
                continue;
            }
            $out[] = array_combine(array_map(fn ($h, $i) => (string) ($h ?? 'col'.$i), $entetes, array_keys($entetes)), array_slice(array_pad($r, count($entetes), null), 0, count($entetes)));
        }

        return $out;
    }
}
