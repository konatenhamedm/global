<?php

namespace App\Gestion\Infrastructure\Document;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Rendu PDF d'un {@see ProformaVue} : reprend la mise en page des proformas Global Outdoor Systems. */
final class ProformaPdf
{
    public static function h(mixed $v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function img(string $chemin): string
    {
        $mime = str_ends_with(strtolower($chemin), '.png') ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($chemin));
    }

    /** @param array<string,mixed> $v @return string chemin du PDF */
    public function rendre(array $v, string $fichier): void
    {
        $h = self::h(...);
        $s = $v['societe'];
        $tone = ['blue' => '#dce6f1', 'cream' => '#ebf1de', 'salmon' => '#fde9d9', 'none' => '#ffffff'];
        $html = '<html><head><meta charset="utf-8"><style>
            @page{margin:22px 40px 100px 40px}
            body{font-family:Helvetica,Arial,sans-serif;font-size:9.5px;color:#000}
            .logo{text-align:left;padding-left:40px} .logo img{width:112px}
            .ens{font-size:8px;font-weight:bold;color:#2f5597;margin:2px 0 0 40px;line-height:1.5}
            .titre{text-align:center;font-size:12px;font-weight:bold;font-style:italic;color:#2f5597;margin:6px 0 12px}
            .ref{text-align:center;font-weight:bold;text-decoration:underline;margin:7px 0 8px;font-size:9px}
            table{border-collapse:collapse}
            .hd{width:430px;margin:0 auto 8px} .hd td{border:1.4px solid #000;padding:2px 5px;font-size:9px}
            .hd td.l{font-weight:bold;width:30px} .c{text-align:center} .b{font-weight:bold}
            .doc{width:440px;margin:0 auto;border:2px solid #000}
            .doc td{border:1px solid #000;padding:2px 6px;font-size:9px;vertical-align:middle}
            .doc td.a{width:300px} .doc td.m{width:140px;text-align:right}
            .head td{font-weight:bold;font-size:10px;padding:4px 6px;border-bottom:2px solid #000}
            .bar{background:#d9d9d9;text-align:center;font-weight:bold;border-bottom:2px solid #000}
            .sub{background:#dce6f1;text-align:center;font-weight:bold}
            .ville{background:#fbd5b5;text-align:center;font-weight:bold;font-size:9.5px}
            .site{text-align:center;font-style:italic;font-size:8.5px;border-top:none !important;border-bottom:1px solid #aaa}
            .i{font-style:italic} .bi{font-weight:bold;font-style:italic}
            .tot td{font-weight:bold;font-size:11px;padding:3px 6px} .tot td.a{text-align:right;font-size:10.5px}
            .grand td{color:#d0202f;font-weight:bold;font-size:12px;background:#f2f2f2}
            .info td{font-size:8px} .info td.a{font-weight:bold}
            .bdc{text-align:center;font-weight:bold;font-size:8px}
            .cond{margin:10px 0 0 40px;font-size:9.5px} .sig{margin:6px 0 0 40px;font-size:9.5px;line-height:1.35} .sig img{height:54px;margin-top:-2px}
            .gris{color:#6b6b6b}
            .foot{position:fixed;left:40px;right:40px;bottom:-82px;text-align:center;font-size:8px;border-top:1px solid #000;padding-top:5px;line-height:1.55}
            .tx td{border:1px solid #000;padding:6px 7px;font-size:9px} .tx th{border:1px solid #000;font-size:8.5px;padding:5px;background:#fff;vertical-align:bottom}
        </style></head><body>';
        $html .= '<div class="logo"><img src="'.self::img(__DIR__.'/assets/logo-global.png').'"></div>';
        $html .= '<div class="ens">'.$h($s['enseigne']).'<br>Tél : '.$h($s['telephone']).'</div>';
        $html .= '<div class="titre">'.$h($v['titre']).'</div><div class="ref">'.$h($v['refLigne']).'</div>';
        $html .= '<table class="hd"><tr><td class="l">To</td><td class="c b">'.$h($v['to']).'</td><td class="l">From</td><td class="c b">'.$h($v['from']).'</td></tr>'
            .'<tr><td class="l">Attn</td><td class="c b">'.$h($v['attn']).'</td><td class="l">Pages</td><td class="c">'.$h($v['pages']).'</td></tr>'
            .'<tr><td class="l">Date</td><td class="c">'.$h($v['date']).'</td><td class="l">E-mail</td><td></td></tr></table>';
        $html .= '<div class="ref">'.$h($v['refLigne']).'</div>';

        if ($v['taxes']) {
            $t = $v['taxes'];
            $html .= '<table class="tx" style="width:500px;margin:0 auto;border:2px solid #000"><tr><th colspan="5" style="background:#d9d9d9;font-size:9.5px">'.$h($t['titre']).'</th></tr>'
                .'<tr><th style="text-align:left;width:120px"><u>Ville</u></th><th><u>ODP/ mois</u></th><th><u>TMP/ mois</u></th><th>TOTAL PAR VILLE / mois/ face</th><th>TOTAL PAR VILLE /1 mois x nbre de faces x'.$h($t['campagnes']).'</th></tr>';
            foreach ($t['villes'] as $x) {
                $html .= '<tr><td class="b">'.$h($x['ville']).'</td><td style="text-align:right">'.$x['odp'].'</td><td style="text-align:right">'.$x['tm'].'</td><td style="text-align:right">'.$x['parFace'].'</td><td style="text-align:right">'.$x['total'].'</td></tr>';
            }
            $html .= '<tr><td colspan="4" style="text-align:right;background:#f2f2f2;color:#d0202f;font-weight:bold;font-size:11px">TOTAL GENERAL TTC</td><td style="text-align:right;font-weight:bold;background:#f2f2f2">'.$t['total'].'</td></tr></table>';
            $html .= '<table class="doc info" style="margin-top:10px;border:none"><tr><td class="a" style="border:none;width:70px;font-weight:bold">Règlement</td><td style="border:none">'.$h($s['reglement']).'</td></tr><tr><td colspan="2" style="border:none;font-weight:bold">Adresser svp votre BDC à l\'ordre de '.$h($s['raisonSociale']).'</td></tr></table>';
        } else {
            $html .= '<table class="doc"><tr class="head"><td class="a c" style="font-size:10.5px">Descriptif de sites</td><td class="m" style="font-size:10.5px">F CFA</td></tr>';
            foreach ($v['rows'] as $r) {
                switch ($r['k']) {
                    case 'bar': $html .= '<tr><td colspan="2" class="bar">'.$h($r['t']).'</td></tr>'; break;
                    case 'sub': $html .= '<tr><td colspan="2" class="sub">'.$h($r['t']).'</td></tr>'; break;
                    case 'sites':
                        $lignes = array_sum(array_map(static fn ($x) => 1 + count($x['refs']), $r['villes']));
                        $premier = true;
                        foreach ($r['villes'] as $x) {
                            $html .= '<tr><td class="a ville">'.$h($x['ville']).'</td>'.($premier ? '<td class="m c b" rowspan="'.$lignes.'" style="vertical-align:middle">'.$h($r['droite'] ?? '').'</td>' : '').'</tr>';
                            $premier = false;
                            foreach ($x['refs'] as $ref) {
                                $html .= '<tr><td class="a site">'.$h($ref).'</td></tr>';
                            }
                        }
                        break;
                    case 'detail':
                        $g = $r['l']; $d = $r['r'];
                        $html .= '<tr><td class="a c i" style="padding:8px 6px">'.implode('<br>', array_map($h, $g)).'</td><td class="m" style="'.(($r['align'] ?? '') === 'right' ? 'font-size:8px' : 'text-align:center;font-weight:bold').'">'.implode('<br>', array_map($h, $d)).'</td></tr>';
                        break;
                    case 'ligne':
                        $cl = $r['s'] === 'b' ? 'b' : ($r['s'] === 'bi' ? 'bi' : 'i');
                        $html .= '<tr><td class="a '.$cl.'" style="text-align:right">'.$h($r['l']).'</td><td class="m '.$cl.'">'.$h($r['v']).'</td></tr>';
                        break;
                    case 'total':
                        $html .= '<tr class="tot"><td class="a" style="background:'.$tone[$r['tone']].'">'.$h($r['l']).'</td><td class="m" style="background:'.$tone[$r['tone']].';font-size:12px">'.$h($r['v']).'</td></tr>';
                        break;
                    case 'grand':
                        $html .= '<tr class="grand"><td class="a" style="text-align:right">'.$h($r['l']).'</td><td class="m">'.$h($r['v']).'</td></tr>';
                        break;
                    case 'info':
                        $html .= '<tr class="info"><td class="a">'.$h($r['l']).'</td><td class="m" style="text-align:left">'.$h($r['v']).'</td></tr>';
                        break;
                }
            }
            $html .= '<tr><td colspan="2" class="bdc" style="padding:2px">Adresser svp votre BDC à l\'ordre de '.$h($s['raisonSociale']).'</td></tr></table>';
        }
        $html .= '<div class="cond"><u>Condition de règlement</u> : '.$h($v['conditions']).'</div>';
        $html .= '<div class="sig"><b>'.$h($s['signataireNom']).'</b><br><span class="gris">'.$h($s['signataireFonction']).'<br>'.$h($s['signataireSociete']).'</span>'.($v['signer'] ? '<br><img src="'.self::img($s['signatureAbsolue']).'">' : '').'</div>';
        $html .= '<div class="foot"><b>'.$h($s['raisonSociale']).'</b><br>'.$h($s['adresse1']).'<br>'.$h($s['adresse2']).'<br>Tél : '.$h($s['telephone']).'<br>'.$h($s['rccm']).'</div></body></html>';

        $o = new Options();
        $o->set('isRemoteEnabled', false);
        $o->set('defaultFont', 'Helvetica');
        $pdf = new Dompdf($o);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4');
        $pdf->render();
        file_put_contents($fichier, $pdf->output());
    }
}
