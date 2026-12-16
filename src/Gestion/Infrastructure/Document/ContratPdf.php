<?php

namespace App\Gestion\Infrastructure\Document;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Rendu PDF du contrat de publicité : page 1 = bon de commande, pages suivantes = conditions générales de vente. */
final class ContratPdf
{
    public function rendre(array $v, string $fichier): void
    {
        $h = ProformaPdf::h(...);
        $s = $v['societe'];
        $nv = '#'.ContratVue::NAVY;
        $lab = static fn (string $t, string $extra = '') => '<td class="lab" '.$extra.'>'.ProformaPdf::h($t).'</td>';
        $val = static fn (string $t, string $extra = '') => '<td class="val" '.$extra.'>'.ProformaPdf::h($t).'</td>';

        $html = '<html><head><meta charset="utf-8"><style>
            @page{margin:26px 30px 44px 30px}
            body{font-family:"Times New Roman",Times,serif;font-size:9.5px;color:#000}
            table{border-collapse:collapse;width:100%}
            td{border:1px solid '.$nv.';padding:3px 5px;vertical-align:middle}
            .lab{background:'.$nv.';color:#fff;font-family:Helvetica,Arial,sans-serif;font-weight:bold;font-size:8.5px;width:95px}
            .val{font-size:9.5px}
            .bar{background:'.$nv.';color:#fff;font-family:Helvetica,Arial,sans-serif;font-weight:bold;font-size:9px;padding:3px 6px}
            .th td{background:#f4f6f8;font-family:Helvetica,Arial,sans-serif;font-weight:bold;font-size:8px;text-align:center}
            .r{text-align:right} .c{text-align:center} .b{font-weight:bold}
            .tx{font-size:8.6px;text-align:justify;line-height:1.35;margin:0 0 5px}
            .sig td{height:64px} .sig td.lab{height:auto;font-size:8px}
            .pg{position:fixed;bottom:-26px;right:0;font-size:8.5px;font-family:Helvetica,Arial,sans-serif;color:#555}
            .pg:after{content:"Page " counter(page)}
            .cg{font-size:7.6px;text-align:justify;line-height:1.3;margin:0 0 3px}
            .cgt{font-weight:bold;text-decoration:underline;font-size:8px;margin:6px 0 2px}
        </style></head><body><div class="pg"></div>';

        // En-tête : logo | titre | numéro + commercial
        $html .= '<table><tr><td rowspan="2" style="width:200px;padding:6px 10px"><img src="'.ProformaPdf::img(__DIR__.'/assets/logo-global.png').'" style="width:150px"></td>'
            .'<td rowspan="2" class="c b" style="font-family:Helvetica,Arial,sans-serif;font-size:15px">CONTRAT DE PUBLICITE</td>'
            .'<td style="width:150px;font-size:9px"><b>Numéro de contrat :</b><br>'.$h($v['numero']).' &nbsp; '.$h($v['version']).'</td></tr>'
            .'<tr><td style="font-size:9px"><b>Commercial :</b><br>'.$h($v['commercial']).'</td></tr></table>';

        $html .= '<table style="margin-top:2px">'
            .'<tr>'.$lab('Client').$val($v['client'], 'colspan="3"').'</tr>'
            .'<tr>'.$lab('A l\'attention de').$val($v['attention'], 'colspan="3"').'</tr>'
            .'<tr>'.$lab('Adresse').$val($v['adresse'], 'colspan="3"').'</tr>'
            .'<tr>'.$lab('Adresse postale').$val('', 'colspan="3"').'</tr>'
            .'<tr>'.$lab('Termes de paiement').$val($v['termes'], 'colspan="3"').'</tr>'
            .'<tr>'.$lab('Tel.').$val($v['tel'], 'style="width:190px"').$lab('Email', 'style="width:60px"').$val($v['email']).'</tr>'
            .'<tr>'.$lab('Client').$val($v['client'], 'style="width:190px"').$lab('Marque', 'style="width:60px"').$val($v['marque']).'</tr></table>';

        $html .= '<table style="margin-top:2px"><tr class="th"><td style="width:70px">N° de site</td><td>Emplacement</td><td style="width:58px">Eclairage</td><td style="width:58px">Format</td><td style="width:56px">Date début</td><td style="width:56px">Date fin</td><td style="width:78px">Location</td></tr>';
        foreach ($v['lignes'] as $l) {
            $html .= '<tr><td class="b" style="font-size:8.6px">'.$h($l[0]).'</td><td style="font-size:8.6px">'.$h($l[1]).'</td><td style="font-size:8.6px">'.$h($l[2]).'</td><td style="font-size:8.6px">'.$h($l[3]).'</td><td class="c" style="font-size:8.6px">'.$h($l[4]).'</td><td class="c" style="font-size:8.6px">'.$h($l[5]).'</td><td class="r" style="font-size:8.6px">'.$h($l[6]).'</td></tr>';
        }
        $html .= '<tr><td colspan="7" style="font-size:8.6px"><b>'.$v['nbFaces'].' Face(s)</b></td></tr></table>';
        $html .= '<table style="margin-top:2px">';
        foreach ($v['totaux'] as [$k, $m, $fort]) {
            $html .= '<tr><td class="b r" style="font-family:Helvetica,Arial,sans-serif;font-size:8.8px;'.($fort ? 'background:#eef2f6' : '').'">'.$h($k).'</td><td class="r b" style="width:130px;'.($fort ? 'background:#eef2f6' : '').'">'.$h($m).'</td></tr>';
        }
        $html .= '</table>';

        $html .= '<table style="margin-top:4px"><tr><td class="bar">Conditions de vente :</td></tr><tr><td style="padding:5px 7px"><div class="b" style="font-size:8.5px;margin-bottom:3px">SOMMAIRE DES CONDITIONS GENERALES DE VENTE</div>';
        foreach ($v['sommaire'] as $p) {
            $html .= '<p class="tx">'.$h($p).'</p>';
        }
        $html .= '</td></tr><tr><td class="bar">Conditions spécifiques</td></tr><tr><td style="padding:6px 7px;min-height:28px;font-size:9px">'.nl2br($h($v['specifiques'] ?: ' ')).'</td></tr>'
            .'<tr><td style="font-size:8.6px"><b>NB : VOIR CI-JOINT POUR LES CONDITIONS DE VENTE.</b></td></tr></table>';

        $sigImg = $v['signer'] ? '<img src="'.ProformaPdf::img($s['signatureAbsolue']).'" style="height:52px">' : '';
        $html .= '<table class="sig" style="margin-top:6px"><tr>'
            .$lab('Signature de l\'Agence', 'style="width:70px"').'<td></td>'
            .$lab('Signature de l\'Annonceur / Client', 'style="width:70px"').'<td></td>'
            .$lab('Signature de Global Côte d\'Ivoire', 'style="width:70px"').'<td class="c">'.$sigImg.'</td></tr>'
            .'<tr>'.$lab('Nom et Fonction').$val('').$lab('Nom et Fonction').$val('').$lab('Nom et Fonction').$val('Mme '.$s['signataireNom'].' — DG', 'class="val b"').'</tr>'
            .'<tr>'.$lab('Date').$val('').$lab('Date').$val('').$lab('Date').$val($v['signer'] ? $v['date'] : '').'</tr></table>';

        // Conditions générales : deux colonnes (équilibrées par volume de texte)
        $html .= '<div style="page-break-before:always"></div><table><tr><td class="bar" style="font-size:9.5px">CONDITIONS GENERALES DE VENTE DU CONTRAT</td></tr></table>';
        $total = array_sum(array_map(static fn ($b) => strlen($b['texte']) + 90, $v['cgv']));
        $cols = ['', ''];
        $acc = 0;
        foreach ($v['cgv'] as $b) {
            $i = $acc > $total / 2 ? 1 : 0;
            $cols[$i] .= $b['titre'] !== null ? '<div class="cgt">'.$h($b['titre']).'</div>' : '<p class="cg">'.$h($b['texte']).'</p>';
            $acc += strlen($b['texte']) + 90;
        }
        $html .= '<table style="margin-top:4px"><tr><td style="width:50%;vertical-align:top;border:none;border-right:1px solid '.$nv.';padding:0 8px 0 0">'.$cols[0].'</td><td style="vertical-align:top;border:none;padding:0 0 0 8px">'.$cols[1].'</td></tr></table>';
        $html .= '<table style="margin-top:10px"><tr><td class="lab" style="width:150px">FAIT A : Abidjan</td><td class="val">DATE : '.$h($v['date']).'</td><td class="lab" style="width:150px">GLOBAL OUTDOOR SYSTEMS</td><td class="val">Nom : Mme '.$h($s['signataireNom']).' · Fonction : '.$h($s['signataireFonction']).($v['signer'] ? '<br><img src="'.ProformaPdf::img($s['signatureAbsolue']).'" style="height:40px">' : '').'</td></tr></table>';
        $html .= '</body></html>';

        $o = new Options();
        $o->set('isRemoteEnabled', false);
        $o->set('defaultFont', 'Times');
        $pdf = new Dompdf($o);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4');
        $pdf->render();
        file_put_contents($fichier, $pdf->output());
    }
}
