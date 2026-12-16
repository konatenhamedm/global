<?php

namespace App\Tests\Gestion\Domain;

use App\Gestion\Domain\Service\CalculateurProforma;
use App\Gestion\Domain\ValueObject\Periode;
use PHPUnit\Framework\TestCase;

/** Reproduit à l'unité près les proformas PDF fournis par Global Outdoor Systems. */
final class CalculateurProformaTest extends TestCase
{
    public function testProformaArkkangel8Panneaux(): void
    {
        $c = new CalculateurProforma();
        $loc = $c->location([['libelle' => '8 faces 4x3', 'prixUnitaire' => 80000, 'quantite' => 8]], 10);
        self::assertSame(640000, $loc['totalHt']);
        self::assertSame(64000, $loc['remise']);
        self::assertSame(576000, $loc['htApresRemise']);
        self::assertSame(103680, $loc['tva']);
        self::assertSame(17280, $loc['tsp']);
        self::assertSame(696960, $loc['ttc']);

        $imp = $c->impression([['libelle' => 'Affiches', 'prixUnitaire' => 19000, 'quantite' => 18]]);
        self::assertSame(342000, $imp['totalHt']);
        self::assertSame(61560, $imp['tva']);
        self::assertSame(0, $imp['tsp']);
        self::assertSame(403560, $imp['ttc']);

        $pose = $c->pose([['libelle' => 'Pose/dépose', 'prixUnitaire' => 1060000, 'quantite' => 1]]);
        self::assertSame(190800, $pose['tva']);
        self::assertSame(1250800, $pose['ttc']);

        self::assertSame(2351320, $c->totalGeneral($loc, $imp, $pose));
    }

    public function testProformaKorhogo12Mois(): void
    {
        $loc = (new CalculateurProforma())->location([['libelle' => 'IVC/AKH/018', 'prixUnitaire' => 190000, 'quantite' => 12]], 18);
        self::assertSame(2280000, $loc['totalHt']);
        self::assertSame(410400, $loc['remise']);
        self::assertSame(1869600, $loc['htApresRemise']);
        self::assertSame(336528, $loc['tva']);
        self::assertSame(56088, $loc['tsp']);
        self::assertSame(2262216, $loc['ttc']);
    }

    public function testProformaAdzope(): void
    {
        $c = new CalculateurProforma();
        $loc = $c->location([['libelle' => 'Adzopé', 'prixUnitaire' => 75000, 'quantite' => 2]]);
        $pose = $c->pose([
            ['libelle' => 'Pose', 'prixUnitaire' => 10000, 'quantite' => 2],
            ['libelle' => 'Transport pose', 'prixUnitaire' => 50000, 'quantite' => 1],
            ['libelle' => 'Dépose', 'prixUnitaire' => 5000, 'quantite' => 2],
            ['libelle' => 'Transport dépose', 'prixUnitaire' => 50000, 'quantite' => 1],
        ]);
        $imp = $c->impression([['libelle' => 'Visuels', 'prixUnitaire' => 18000, 'quantite' => 2]]);
        self::assertSame(181500, $loc['ttc']);
        self::assertSame(153400, $pose['ttc']);
        self::assertSame(42480, $imp['ttc']);
        self::assertSame(377380, $c->totalGeneral($loc, $pose, $imp));
    }

    public function testImpressionHavasAvecDeductions(): void
    {
        // 850 000 − pose déjà facturée 195 000 − remise 55 000 = 600 000 HT ; TVA 108 000 ; TTC 708 000
        $r = (new CalculateurProforma())->impression([
            ['libelle' => 'Impression 5x12', 'prixUnitaire' => 850000, 'quantite' => 1],
            ['libelle' => 'Pose & dépose déjà facturée', 'prixUnitaire' => -195000, 'quantite' => 1],
            ['libelle' => 'Remise commerciale', 'prixUnitaire' => -55000, 'quantite' => 1],
        ]);
        self::assertSame(600000, $r['totalHt']);
        self::assertSame(708000, $r['ttc']);
    }

    public function testTaxesOdpTm(): void
    {
        $t = (new CalculateurProforma())->taxes([
            ['ville' => 'BOUAKE', 'odp' => 12000, 'tm' => 12000, 'faces' => 2],
            ['ville' => 'DALOA', 'odp' => 24000, 'tm' => 12000, 'faces' => 1],
            ['ville' => 'GAGNOA', 'odp' => 24000, 'tm' => 12000, 'faces' => 1],
            ['ville' => 'MAN', 'odp' => 12000, 'tm' => 12000, 'faces' => 1],
            ['ville' => 'SAN PEDRO', 'odp' => 18000, 'tm' => 12000, 'faces' => 1],
            ['ville' => 'YAMOUSSOUKRO', 'odp' => 12000, 'tm' => 12000, 'faces' => 2],
        ], campagnes: 2);
        self::assertSame(96000, $t['villes'][0]['total']);
        self::assertSame(444000, $t['total']);
    }

    public function testPeriodeEnMois(): void
    {
        $d = fn (string $s) => new \DateTimeImmutable($s);
        self::assertSame(1.0, (new Periode($d('2025-04-15'), $d('2025-05-14')))->nombreDeMois());
        self::assertSame(12.0, (new Periode($d('2025-01-01'), $d('2025-12-31')))->nombreDeMois());
        self::assertSame(0.5, (new Periode($d('2025-01-01'), $d('2025-01-15')))->nombreDeMois());
        self::assertSame(3.0, (new Periode($d('2025-01-31'), $d('2025-04-30')))->nombreDeMois());
        self::assertTrue((new Periode($d('2025-01-01'), $d('2025-01-31')))->contient($d('2025-01-31')));
    }
}
