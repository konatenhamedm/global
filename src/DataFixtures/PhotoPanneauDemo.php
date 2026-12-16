<?php

namespace App\DataFixtures;

/**
 * Génère des visuels de démonstration identifiables (référence, commune, réseau) pour les panneaux des fixtures.
 * En production, la vraie photo est posée depuis le backoffice (fiche du panneau) ou le site public.
 */
final class PhotoPanneauDemo
{
    private const FONTS = ['/System/Library/Fonts/Supplemental/Arial Bold.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf'];
    private const COULEURS = ['GRAND_FORMAT' => [27, 59, 111], '4X3' => [20, 120, 100], 'AEROPORT' => [140, 60, 110]];

    /** @return string nom du fichier généré dans $dossier */
    public static function generer(string $dossier, string $code, string $commune, string $lieu, string $reseau): string
    {
        if (!is_dir($dossier)) {
            mkdir($dossier, 0775, true);
        }
        [$r, $g, $b] = self::COULEURS[$reseau] ?? [27, 59, 111];
        $w = 1200;
        $h = 800;
        $im = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; ++$y) { // ciel dégradé
            $t = $y / $h;
            imagefilledrectangle($im, 0, $y, $w, $y, imagecolorallocate($im, (int) (170 + 60 * $t), (int) (205 + 35 * $t), (int) (235 + 10 * $t)));
        }
        imagefilledrectangle($im, 0, 640, $w, $h, imagecolorallocate($im, 90, 96, 104)); // route
        imagefilledrectangle($im, 0, 640, $w, 650, imagecolorallocate($im, 200, 200, 200));
        $acier = imagecolorallocate($im, 70, 74, 80);
        imagefilledrectangle($im, 560, 470, 600, 645, $acier); // mât
        imagefilledrectangle($im, 80, 90, 1120, 480, $acier); // cadre
        imagefilledrectangle($im, 100, 110, 1100, 460, imagecolorallocate($im, $r, $g, $b)); // affiche
        imagefilledpolygon($im, [100, 460, 100, 360, 700, 460], imagecolorallocate($im, min(255, $r + 40), min(255, $g + 40), min(255, $b + 40)));
        imagefilledpolygon($im, [1100, 110, 1100, 230, 820, 110], imagecolorallocate($im, 208, 32, 47));
        $blanc = imagecolorallocate($im, 255, 255, 255);
        self::texte($im, $code, 96, 150, 290, $blanc);
        self::texte($im, $commune.' — '.$reseau, 34, 150, 360, $blanc);
        self::texte($im, mb_strimwidth($lieu, 0, 62, '…'), 24, 150, 410, imagecolorallocate($im, 220, 228, 240));
        self::texte($im, 'Photo de démonstration', 22, 40, 770, imagecolorallocate($im, 235, 235, 235));

        $nom = 'demo-'.strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $code)).'.jpg';
        imagejpeg($im, $dossier.'/'.$nom, 88);

        return $nom;
    }

    private static function texte(\GdImage $im, string $texte, int $taille, int $x, int $y, int $couleur): void
    {
        foreach (self::FONTS as $police) {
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
