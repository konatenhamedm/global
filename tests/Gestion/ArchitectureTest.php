<?php

namespace App\Tests\Gestion;

use PHPUnit\Framework\TestCase;

/** Règle de dépendance de la Clean Architecture : Domain ← Application ← Infrastructure/UI (jamais l'inverse). */
final class ArchitectureTest extends TestCase
{
    private const RACINE = __DIR__.'/../../src/Gestion';

    public function testLeDomaineNeDependQueDeLuiMeme(): void
    {
        foreach ($this->usesDe('Domain') as $fichier => $use) {
            // Seules les collections Doctrine (pures PHP) sont tolérées dans le modèle.
            self::assertTrue(
                str_starts_with($use, 'App\\Gestion\\Domain\\') || str_starts_with($use, 'Doctrine\\Common\\Collections\\'),
                sprintf('%s dépend de %s : le domaine doit rester pur.', $fichier, $use),
            );
        }
    }

    public function testApplicationNeDependPasDeLInfrastructureNiDeLUI(): void
    {
        foreach ($this->usesDe('Application') as $fichier => $use) {
            self::assertStringStartsNotWith('App\\Gestion\\Infrastructure\\', $use, $fichier);
            self::assertStringStartsNotWith('App\\Gestion\\UI\\', $use, $fichier);
            self::assertStringStartsNotWith('Symfony\\', $use, $fichier.' : pas de framework dans les cas d\'usage');
            self::assertStringStartsNotWith('Doctrine\\', $use, $fichier);
            self::assertStringStartsNotWith('App\\Entity\\', $use, $fichier.' : le legacy est accédé par des ports');
        }
    }

    /** @return iterable<string,string> */
    private function usesDe(string $couche): iterable
    {
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::RACINE.'/'.$couche, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getExtension() !== 'php') {
                continue;
            }
            preg_match_all('/^use\s+([^;\s]+)/m', (string) file_get_contents($f->getPathname()), $m);
            foreach ($m[1] as $use) {
                yield substr($f->getPathname(), strlen(self::RACINE) + 1) => $use;
            }
        }
    }
}
