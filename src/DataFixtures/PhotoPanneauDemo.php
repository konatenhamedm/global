<?php

namespace App\DataFixtures;

/**
 * Génère des visuels de démonstration identifiables (référence, commune, réseau) pour les panneaux des fixtures.
 * En production, la vraie photo est posée depuis le backoffice (fiche du panneau) ou le site public.
 */
final class PhotoPanneauDemo
{
    private const FONTS = ['/vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf', '/System/Library/Fonts/Supplemental/Arial Bold.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf'];

    /** Campagnes fictives affichées sur les panneaux : [annonceur, accroche, sous-titre, couleur A, couleur B, couleur du badge]. */
    private const CAMPAGNES = [
        ['IVOIRE TELECOM', 'Restez connectés', 'La 5G partout en Côte d\'Ivoire', [255, 122, 0], [200, 40, 20], [255, 255, 255]],
        ['SAVANE BANK', 'Votre avenir, notre priorité', 'Ouvrez un compte en 5 minutes', [10, 90, 70], [2, 40, 40], [255, 205, 60]],
        ['KOKO COLA', 'Le goût de chez nous', 'Fraîcheur 100 % ivoirienne', [200, 20, 40], [110, 0, 20], [255, 255, 255]],
        ['AFRIK AUTO', 'Roulez malin', 'Crédit auto dès 0 % la 1re année', [20, 60, 140], [10, 20, 70], [255, 190, 0]],
        ['LAGUNE ASSURANCES', 'Vivez l\'esprit tranquille', 'Auto · Santé · Habitation', [0, 130, 170], [0, 60, 100], [255, 255, 255]],
        ['MAISON DU PAGNE', 'Soldes de fin d\'année', 'Jusqu\'à -40 % sur la collection', [120, 30, 120], [60, 0, 80], [255, 210, 70]],
        ['ABIDJAN IMMO', 'Votre maison vous attend', 'Villas et appartements à Cocody', [30, 110, 60], [10, 50, 30], [255, 255, 255]],
        ['SOLEIL ENERGIE', 'Passez au solaire', 'Économisez jusqu\'à 60 % d\'électricité', [250, 170, 0], [220, 90, 0], [30, 30, 30]],
    ];

    /** @return string nom du fichier généré dans $dossier */
    public static function generer(string $dossier, string $code, string $commune, string $lieu, string $reseau): string
    {
        if (!is_dir($dossier)) {
            mkdir($dossier, 0775, true);
        }
        $graine = crc32($code);
        mt_srand($graine);
        $w = 1600;
        $h = 1000;
        $camp = self::CAMPAGNES[$graine % count(self::CAMPAGNES)];
        $momentJour = $graine % 3; // 0 jour, 1 fin d'après-midi, 2 crépuscule

        // ── Décor (flouté pour donner de la profondeur)
        $decor = imagecreatetruecolor($w, $h);
        imageantialias($decor, true);
        $ciel = [[[110, 170, 235], [215, 235, 250]], [[250, 150, 90], [255, 225, 170]], [[40, 55, 120], [250, 140, 110]]][$momentJour];
        for ($y = 0; $y < 640; ++$y) {
            $t = $y / 640;
            imagefilledrectangle($decor, 0, $y, $w, $y, imagecolorallocate($decor, (int) ($ciel[0][0] + ($ciel[1][0] - $ciel[0][0]) * $t), (int) ($ciel[0][1] + ($ciel[1][1] - $ciel[0][1]) * $t), (int) ($ciel[0][2] + ($ciel[1][2] - $ciel[0][2]) * $t)));
        }
        imagealphablending($decor, true);
        $soleilX = mt_rand(250, 1350);
        for ($r = 260; $r > 10; $r -= 12) { // halo du soleil
            imagefilledellipse($decor, $soleilX, $momentJour === 0 ? 150 : 470, $r * 2, $r * 2, imagecolorallocatealpha($decor, 255, 245, 210, 120 + (int) (($r / 260) * 7)));
        }
        for ($i = 0; $i < 7; ++$i) { // nuages
            $cx = mt_rand(0, $w);
            $cy = mt_rand(40, 300);
            for ($k = 0; $k < 6; ++$k) {
                imagefilledellipse($decor, $cx + $k * 45 - 110, $cy + mt_rand(-14, 14), mt_rand(120, 220), mt_rand(40, 70), imagecolorallocatealpha($decor, 255, 255, 255, $momentJour === 2 ? 108 : 92));
            }
        }
        $voile = $momentJour === 2 ? [70, 80, 120] : [120, 150, 175];
        for ($couche = 0; $couche < 2; ++$couche) { // skyline en deux plans
            $x = -20;
            $teinte = imagecolorallocate($decor, (int) ($voile[0] - $couche * 25), (int) ($voile[1] - $couche * 25), (int) ($voile[2] - $couche * 22));
            while ($x < $w) {
                $bw = mt_rand(60, 150);
                $bh = mt_rand(90, $couche ? 230 : 330) + ($reseau === 'GRAND_FORMAT' ? 60 : 0);
                imagefilledrectangle($decor, $x, 640 - $bh, $x + $bw, 640, $teinte);
                for ($wy = 640 - $bh + 14; $wy < 620; $wy += 22) {
                    for ($wx = $x + 8; $wx < $x + $bw - 8; $wx += 16) {
                        if (mt_rand(0, 3) === 0) {
                            imagefilledrectangle($decor, $wx, $wy, $wx + 6, $wy + 9, imagecolorallocatealpha($decor, 255, 235, 170, $momentJour === 2 ? 40 : 100));
                        }
                    }
                }
                $x += $bw + mt_rand(0, 12);
            }
        }
        imagefilledrectangle($decor, 0, 640, $w, $h, imagecolorallocate($decor, 74, 80, 88)); // chaussée
        imagefilledrectangle($decor, 0, 640, $w, 700, imagecolorallocate($decor, 150, 140, 125)); // trottoir
        imagefilledrectangle($decor, 0, 696, $w, 706, imagecolorallocate($decor, 205, 205, 200));
        for ($x = 0; $x < $w; $x += 190) { // marquage
            imagefilledpolygon($decor, [$x, 880, $x + 110, 880, $x + 120, 895, $x + 10, 895], imagecolorallocate($decor, 235, 235, 225));
        }
        foreach ([mt_rand(70, 170), mt_rand(1440, 1530)] as $px) { // palmiers
            self::palmier($decor, $px, 690, mt_rand(300, 400));
        }
        $couleursVoiture = [[225, 225, 225], [190, 30, 35], [30, 60, 110], [240, 190, 40], [40, 40, 45]];
        foreach ([[mt_rand(80, 600), 800], [mt_rand(900, 1350), 850]] as $n => [$vx, $vy]) {
            self::voiture($decor, $vx, $vy, $couleursVoiture[($graine + $n * 3) % 5], 250 + $n * 30);
        }
        imagefilter($decor, IMG_FILTER_GAUSSIAN_BLUR);
        imagefilter($decor, IMG_FILTER_GAUSSIAN_BLUR);

        // ── Panneau (net) par-dessus
        $im = $decor;
        $acier = imagecolorallocate($im, 58, 62, 70);
        $acierClair = imagecolorallocate($im, 110, 116, 126);
        imagefilledrectangle($im, 360, 600, 400, 770, $acier);
        imagefilledrectangle($im, 1200, 600, 1240, 770, $acier);
        imagefilledrectangle($im, 220, 150, 1380, 610, $acier);
        imagefilledrectangle($im, 226, 156, 1374, 604, $acierClair);
        imagefilledrectangle($im, 236, 166, 1364, 594, $acier);
        for ($i = 0; $i < 5; ++$i) { // rampe d'éclairage
            $lx = 330 + $i * 235;
            imagefilledrectangle($im, $lx, 118, $lx + 70, 132, $acier);
            imagefilledpolygon($im, [$lx + 35, 132, $lx - 10, 160, $lx + 80, 160], imagecolorallocatealpha($im, 255, 245, 190, 70));
        }
        // affiche : dégradé de la campagne
        [$ax, $ay, $bx, $by] = [250, 180, 1350, 580];
        for ($y = $ay; $y <= $by; ++$y) {
            $t = ($y - $ay) / ($by - $ay);
            imagefilledrectangle($im, $ax, $y, $bx, $y, imagecolorallocate($im, (int) ($camp[3][0] + ($camp[4][0] - $camp[3][0]) * $t), (int) ($camp[3][1] + ($camp[4][1] - $camp[3][1]) * $t), (int) ($camp[3][2] + ($camp[4][2] - $camp[3][2]) * $t)));
        }
        for ($r = 420; $r > 30; $r -= 30) { // grand cercle graphique
            imagefilledellipse($im, 1180, 380, $r * 2, $r * 2, imagecolorallocatealpha($im, 255, 255, 255, 120 + (int) ($r / 420 * 5)));
        }
        $blanc = imagecolorallocate($im, 255, 255, 255);
        self::texte($im, $camp[0], 24, 290, 235, imagecolorallocatealpha($im, 255, 255, 255, 40));
        self::texte($im, $camp[1], mb_strlen($camp[1]) > 22 ? 48 : 62, 290, 355, $blanc);
        self::texte($im, $camp[2], 28, 290, 420, imagecolorallocatealpha($im, 255, 255, 255, 25));
        imagefilledrectangle($im, $ax, $by - 74, $bx, $by, imagecolorallocatealpha($im, 0, 0, 0, 80));
        imagefilledellipse($im, 1235, 300, 170, 170, imagecolorallocate($im, ...$camp[5]));
        self::texte($im, 'NOUVEAU', 21, 1177, 309, imagecolorallocate($im, $camp[3][0] * 0.6, $camp[3][1] * 0.5, $camp[3][2] * 0.5));
        self::texte($im, mb_strtoupper(mb_strimwidth($camp[0], 0, 18, '')).' · 27 00 00 00', 22, 290, $by - 26, $blanc);
        // plaque d'identification du panneau
        imagefilledrectangle($im, 640, 618, 960, 676, imagecolorallocate($im, 245, 245, 245));
        imagerectangle($im, 640, 618, 960, 676, $acier);
        self::texte($im, $code, 34, 662, 660, imagecolorallocate($im, 25, 35, 60));
        // légende
        imagefilledrectangle($im, 0, 930, $w, $h, imagecolorallocatealpha($im, 10, 20, 40, 45));
        self::texte($im, $commune.' — '.mb_strimwidth($lieu, 0, 58, '…'), 28, 40, 982, $blanc);
        self::texte($im, 'Visuel de démonstration', 20, 1290, 982, imagecolorallocatealpha($im, 255, 255, 255, 40));

        $nom = 'demo-'.strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $code)).'.jpg';
        imagejpeg($im, $dossier.'/'.$nom, 90);

        return $nom;
    }

    private static function palmier(\GdImage $im, int $x, int $base, int $hauteur): void
    {
        $tronc = imagecolorallocate($im, 95, 70, 45);
        $feuille = imagecolorallocate($im, 30, 105, 50);
        $feuilleClaire = imagecolorallocate($im, 55, 135, 65);
        $sommet = $base - $hauteur;
        $courbe = mt_rand(-40, 40);
        imagefilledpolygon($im, [$x - 9, $base, $x + 9, $base, $x + $courbe + 4, $sommet, $x + $courbe - 4, $sommet], $tronc);
        $cx = $x + $courbe;
        for ($i = 0; $i < 9; ++$i) {
            $ang = deg2rad(200 + $i * 17 + mt_rand(-6, 6));
            $lg = mt_rand(120, 170);
            $ex = (int) ($cx + cos($ang) * $lg);
            $ey = (int) ($sommet + sin($ang) * $lg * 0.55 + 40);
            $mx = (int) (($cx + $ex) / 2);
            $my = (int) (($sommet + $ey) / 2 - 38);
            imagefilledpolygon($im, [$cx, $sommet, $mx, $my - 10, $ex, $ey, $mx, $my + 12], $i % 2 ? $feuille : $feuilleClaire);
        }
    }

    private static function voiture(\GdImage $im, int $x, int $y, array $couleur, int $largeur): void
    {
        $h = (int) ($largeur * 0.28);
        $c = imagecolorallocate($im, ...$couleur);
        $sombre = imagecolorallocate($im, (int) ($couleur[0] * 0.6), (int) ($couleur[1] * 0.6), (int) ($couleur[2] * 0.6));
        imagefilledrectangle($im, $x, $y - $h, $x + $largeur, $y - (int) ($h * 0.35), $c);
        imagefilledpolygon($im, [$x + (int) ($largeur * 0.2), $y - $h, $x + (int) ($largeur * 0.32), $y - (int) ($h * 1.55), $x + (int) ($largeur * 0.72), $y - (int) ($h * 1.55), $x + (int) ($largeur * 0.86), $y - $h], $c);
        imagefilledpolygon($im, [$x + (int) ($largeur * 0.27), $y - (int) ($h * 1.05), $x + (int) ($largeur * 0.35), $y - (int) ($h * 1.45), $x + (int) ($largeur * 0.52), $y - (int) ($h * 1.45), $x + (int) ($largeur * 0.52), $y - (int) ($h * 1.05)], imagecolorallocate($im, 170, 205, 225));
        imagefilledpolygon($im, [$x + (int) ($largeur * 0.55), $y - (int) ($h * 1.05), $x + (int) ($largeur * 0.55), $y - (int) ($h * 1.45), $x + (int) ($largeur * 0.69), $y - (int) ($h * 1.45), $x + (int) ($largeur * 0.8), $y - (int) ($h * 1.05)], imagecolorallocate($im, 170, 205, 225));
        imagefilledrectangle($im, $x, $y - (int) ($h * 0.45), $x + $largeur, $y - (int) ($h * 0.35), $sombre);
        foreach ([0.22, 0.78] as $f) {
            imagefilledellipse($im, $x + (int) ($largeur * $f), $y - (int) ($h * 0.25), (int) ($h * 0.62), (int) ($h * 0.62), imagecolorallocate($im, 25, 25, 28));
            imagefilledellipse($im, $x + (int) ($largeur * $f), $y - (int) ($h * 0.25), (int) ($h * 0.26), (int) ($h * 0.26), imagecolorallocate($im, 170, 170, 175));
        }
    }

    private static function texte(\GdImage $im, string $texte, int $taille, int $x, int $y, int $couleur): void
    {
        foreach (self::FONTS as $police) {
            $police = str_starts_with($police, '/vendor/') ? dirname(__DIR__, 2).$police : $police;
            if (is_file($police)) {
                imagettftext($im, $taille * 0.75, 0, $x, $y, $couleur, $police, $texte);

                return;
            }
        }
        imagestring($im, 5, $x, $y - 18, $texte, $couleur);
    }

    /** Photo de contrôle de pose (plan « PRES », « MI_CHEMIN » ou « LOIN ») : le panneau apparaît de plus en plus petit. */
    public static function pose(string $fichier, string $code, string $client, string $plan): void
    {
        $echelle = ['PRES' => 1.0, 'MI_CHEMIN' => 0.62, 'LOIN' => 0.36][$plan] ?? 1.0;
        $w = 1200;
        $h = 800;
        $im = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; ++$y) {
            $t = $y / $h;
            imagefilledrectangle($im, 0, $y, $w, $y, imagecolorallocate($im, (int) (150 + 70 * $t), (int) (190 + 45 * $t), (int) (230 + 15 * $t)));
        }
        imagefilledrectangle($im, 0, 620, $w, $h, imagecolorallocate($im, 84, 90, 98));
        imagefilledrectangle($im, 0, 620, $w, 632, imagecolorallocate($im, 190, 190, 190));
        $bw = (int) (1000 * $echelle);
        $bh = (int) (440 * $echelle);
        $x = (int) (($w - $bw) / 2);
        $y = (int) (630 - $bh - 70 * $echelle);
        $acier = imagecolorallocate($im, 70, 74, 80);
        imagefilledrectangle($im, (int) ($w / 2 - 18 * $echelle), $y + $bh, (int) ($w / 2 + 18 * $echelle), 630, $acier);
        imagefilledrectangle($im, $x, $y, $x + $bw, $y + $bh, $acier);
        $m = max(4, (int) (16 * $echelle));
        imagefilledrectangle($im, $x + $m, $y + $m, $x + $bw - $m, $y + $bh - $m, imagecolorallocate($im, 255, 255, 255));
        $hash = crc32($client);
        $couleur = imagecolorallocate($im, 40 + $hash % 160, 40 + ($hash >> 8) % 140, 60 + ($hash >> 16) % 150);
        imagefilledrectangle($im, $x + $m, $y + $m, $x + $bw - $m, $y + (int) ($bh * 0.62), $couleur);
        imagefilledrectangle($im, $x + $m, $y + (int) ($bh * 0.62), $x + $bw - $m, $y + $bh - $m, imagecolorallocate($im, 245, 245, 245));
        $blanc = imagecolorallocate($im, 255, 255, 255);
        $taille = max(10, (int) (54 * $echelle));
        self::texte($im, mb_strimwidth($client, 0, 22, '…'), $taille, $x + (int) (40 * $echelle), $y + (int) ($bh * 0.4), $blanc);
        self::texte($im, 'Campagne en cours', max(8, (int) (24 * $echelle)), $x + (int) (40 * $echelle), $y + (int) ($bh * 0.54), $blanc);
        self::texte($im, $code, max(8, (int) (28 * $echelle)), $x + (int) (40 * $echelle), $y + (int) ($bh * 0.84), imagecolorallocate($im, 40, 40, 40));
        self::texte($im, 'Contrôle de pose — '.['PRES' => 'de près', 'MI_CHEMIN' => 'à mi-chemin', 'LOIN' => 'de loin'][$plan], 24, 40, 770, imagecolorallocate($im, 240, 240, 240));
        imagejpeg($im, $fichier, 86);
    }
}
