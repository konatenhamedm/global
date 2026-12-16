<?php

namespace App\Gestion\Infrastructure\Document;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Rendu Excel d'un {@see ProformaVue} : mêmes lignes, mêmes couleurs et mêmes cadres que le PDF et que les gabarits d'origine. */
final class ProformaExcel
{
    public function rendre(array $v, string $fichier): void
    {
        $s = $v['societe'];
        $x = new Spreadsheet();
        $sh = $x->getActiveSheet()->setTitle('Proforma');
        $sh->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        $sh->setShowGridLines(false);
        $taxes = $v['taxes'] !== null;
        $dern = $taxes ? 'F' : 'C';
        foreach ($taxes ? ['A' => 3, 'B' => 28, 'C' => 15, 'D' => 15, 'E' => 24, 'F' => 28] : ['A' => 4, 'B' => 66, 'C' => 26] as $c => $w) {
            $sh->getColumnDimension($c)->setWidth($w);
        }
        $centre = ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true]];
        $fill = static fn (string $rgb) => ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rgb]]];
        $trait = static fn (string $style = Border::BORDER_THIN) => ['borders' => ['allBorders' => ['borderStyle' => $style, 'color' => ['rgb' => '000000']]]];

        // En-tête : logo, enseigne, titre
        $logo = (new Drawing())->setPath(__DIR__.'/assets/logo-global.png')->setCoordinates('B1')->setHeight(64)->setOffsetX(6)->setOffsetY(4)->setWorksheet($sh);
        unset($logo);
        $sh->getRowDimension(1)->setRowHeight(24);
        $sh->getRowDimension(2)->setRowHeight(24);
        $sh->setCellValue('B3', $s['enseigne'])->getStyle('B3')->getFont()->setBold(true)->setSize(8.5)->getColor()->setRGB('2F5597');
        $sh->setCellValue('B4', 'Tél : '.$s['telephone'])->getStyle('B4')->getFont()->setBold(true)->setSize(8.5)->getColor()->setRGB('2F5597');
        $sh->mergeCells("B6:{$dern}6")->setCellValue('B6', $v['titre']);
        $sh->getStyle('B6')->applyFromArray($centre)->getFont()->setBold(true)->setItalic(true)->setSize(12)->getColor()->setRGB('2F5597');
        $sh->mergeCells("B8:{$dern}8")->setCellValue('B8', $v['refLigne']);
        $sh->getStyle('B8')->applyFromArray($centre)->getFont()->setBold(true)->setUnderline(true);

        // To / Attn / Date  ·  From / Pages / E-mail
        $r = 10;
        foreach ([['To', $v['to'], 'From', $v['from']], ['Attn', $v['attn'], 'Pages', $v['pages']], ['Date', $v['date'], 'E-mail', '']] as [$a, $b, $c, $d]) {
            $sh->setCellValue("B{$r}", $a.'   '.$b)->setCellValue("C{$r}", $c.'   '.$d);
            $sh->getStyle("B{$r}:C{$r}")->applyFromArray($trait())->getFont()->setBold(true);
            ++$r;
        }
        $r += 1;
        $sh->mergeCells("B{$r}:{$dern}{$r}")->setCellValue("B{$r}", $v['refLigne']);
        $sh->getStyle("B{$r}")->applyFromArray($centre)->getFont()->setBold(true)->setUnderline(true);
        $r += 2;
        $debut = $r;

        if ($taxes) {
            $t = $v['taxes'];
            $sh->mergeCells("B{$r}:F{$r}")->setCellValue("B{$r}", $t['titre']);
            $sh->getStyle("B{$r}:F{$r}")->applyFromArray($fill('D9D9D9') + ['font' => ['bold' => true]] + $centre);
            ++$r;
            foreach (['Ville', 'ODP/ mois', 'TMP/ mois', 'TOTAL PAR VILLE / mois / face', 'TOTAL PAR VILLE / 1 mois x nbre de faces x'.$t['campagnes']] as $i => $h) {
                $sh->setCellValue(chr(66 + $i).$r, $h);
            }
            $sh->getStyle("B{$r}:F{$r}")->applyFromArray($centre)->getFont()->setBold(true)->setUnderline(true);
            $sh->getRowDimension($r)->setRowHeight(42);
            ++$r;
            foreach ($t['villes'] as $l) {
                $sh->fromArray([$l['ville'], $l['odp'], $l['tm'], $l['parFace'], $l['total']], null, "B{$r}");
                $sh->getStyle("C{$r}:F{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sh->getStyle("B{$r}")->getFont()->setBold(true);
                $sh->getRowDimension($r)->setRowHeight(24);
                ++$r;
            }
            $sh->mergeCells("B{$r}:E{$r}")->setCellValue("B{$r}", 'TOTAL GENERAL TTC')->setCellValue("F{$r}", $t['total']);
            $sh->getStyle("B{$r}:F{$r}")->applyFromArray($fill('F2F2F2'))->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('D0202F');
            $sh->getStyle("B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sh->getStyle("F{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sh->getStyle("B{$debut}:F{$r}")->applyFromArray($trait());
            $sh->getStyle("B{$debut}:F{$r}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);
            $r += 2;
            $sh->setCellValue("B{$r}", 'Règlement : '.$s['reglement'])->getStyle("B{$r}")->getFont()->setBold(true);
            ++$r;
            $sh->setCellValue("B{$r}", 'Adresser svp votre BDC à l\'ordre de '.$s['raisonSociale'])->getStyle("B{$r}")->getFont()->setBold(true);
        } else {
            $sh->setCellValue("B{$r}", 'Descriptif de sites')->setCellValue("C{$r}", 'F CFA');
            $sh->getStyle("B{$r}:C{$r}")->getFont()->setBold(true)->setSize(11);
            $sh->getStyle("B{$r}")->applyFromArray($centre);
            $sh->getStyle("C{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sh->getStyle("B{$r}:C{$r}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM);
            ++$r;
            $tons = ['blue' => 'DCE6F1', 'cream' => 'EBF1DE', 'salmon' => 'FDE9D9', 'none' => 'FFFFFF'];
            foreach ($v['rows'] as $l) {
                switch ($l['k']) {
                    case 'bar':
                        $sh->mergeCells("B{$r}:C{$r}")->setCellValue("B{$r}", $l['t']);
                        $sh->getStyle("B{$r}:C{$r}")->applyFromArray($fill('D9D9D9') + $centre)->getFont()->setBold(true);
                        $sh->getStyle("B{$r}:C{$r}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM);
                        ++$r;
                        break;
                    case 'sub':
                        $sh->mergeCells("B{$r}:C{$r}")->setCellValue("B{$r}", $l['t']);
                        $sh->getStyle("B{$r}:C{$r}")->applyFromArray($fill('DCE6F1') + $centre)->getFont()->setBold(true);
                        ++$r;
                        break;
                    case 'sites':
                        $n = array_sum(array_map(static fn ($z) => 1 + count($z['refs']), $l['villes']));
                        $top = $r;
                        foreach ($l['villes'] as $z) {
                            $sh->setCellValue("B{$r}", $z['ville']);
                            $sh->getStyle("B{$r}")->applyFromArray($fill('FBD5B5') + $centre)->getFont()->setBold(true);
                            ++$r;
                            foreach ($z['refs'] as $ref) {
                                $sh->setCellValue("B{$r}", $ref);
                                $sh->getStyle("B{$r}")->applyFromArray($centre)->getFont()->setItalic(true)->setSize(9);
                                ++$r;
                            }
                        }
                        $sh->mergeCells("C{$top}:C".($top + $n - 1))->setCellValue("C{$top}", $l['droite'] ?? '');
                        $sh->getStyle("C{$top}")->applyFromArray($centre)->getFont()->setBold(true);
                        break;
                    case 'detail':
                        $h = max(count($l['l']), count($l['r']));
                        $sh->setCellValue("B{$r}", implode("\n", $l['l']))->setCellValue("C{$r}", implode("\n", $l['r']));
                        $sh->getStyle("B{$r}")->applyFromArray($centre)->getFont()->setItalic(true);
                        $sh->getStyle("C{$r}")->applyFromArray(['alignment' => ['horizontal' => ($l['align'] ?? '') === 'right' ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true]]);
                        if (($l['align'] ?? '') !== 'right') {
                            $sh->getStyle("C{$r}")->getFont()->setBold(true);
                        }
                        $sh->getRowDimension($r)->setRowHeight(max(24, 14 * $h + 8));
                        ++$r;
                        break;
                    case 'ligne':
                        $sh->setCellValue("B{$r}", $l['l'])->setCellValue("C{$r}", $l['v']);
                        $sh->getStyle("B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                        $sh->getStyle("C{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                        $sh->getStyle("B{$r}:C{$r}")->getFont()->setBold(str_contains($l['s'], 'b'))->setItalic(str_contains($l['s'], 'i'));
                        ++$r;
                        break;
                    case 'total':
                    case 'grand':
                        $sh->setCellValue("B{$r}", $l['l'])->setCellValue("C{$r}", $l['v']);
                        $sh->getStyle("B{$r}:C{$r}")->applyFromArray($fill($l['k'] === 'grand' ? 'F2F2F2' : $tons[$l['tone']]))->getFont()->setBold(true)->setSize($l['k'] === 'grand' ? 13 : 11.5);
                        if ($l['k'] === 'grand') {
                            $sh->getStyle("B{$r}:C{$r}")->getFont()->getColor()->setRGB('D0202F');
                        }
                        $sh->getStyle("B{$r}:C{$r}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sh->getStyle("B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                        $sh->getStyle("C{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                        $sh->getRowDimension($r)->setRowHeight(22);
                        ++$r;
                        break;
                    case 'info':
                        $sh->setCellValue("B{$r}", $l['l'])->setCellValue("C{$r}", $l['v']);
                        $sh->getStyle("B{$r}:C{$r}")->getFont()->setSize(8.5);
                        $sh->getStyle("B{$r}")->getFont()->setBold(true);
                        ++$r;
                        break;
                }
            }
            $sh->mergeCells("B{$r}:C{$r}")->setCellValue("B{$r}", 'Adresser svp votre BDC à l\'ordre de '.$s['raisonSociale']);
            $sh->getStyle("B{$r}:C{$r}")->applyFromArray($centre)->getFont()->setBold(true)->setSize(8.5);
            $sh->getStyle("B{$debut}:C{$r}")->applyFromArray($trait(Border::BORDER_HAIR));
            $sh->getStyle("B{$debut}:C{$r}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);
        }

        $r += 2;
        $sh->setCellValue("B{$r}", 'Condition de règlement : '.$v['conditions'])->getStyle("B{$r}")->getFont()->setUnderline(false);
        $r += 2;
        $sh->setCellValue("B{$r}", $s['signataireNom'])->getStyle("B{$r}")->getFont()->setBold(true);
        $sh->setCellValue('B'.++$r, $s['signataireFonction']);
        $sh->setCellValue('B'.++$r, $s['signataireSociete']);
        $sh->getStyle("B{$r}:B".($r - 1))->getFont()->getColor()->setRGB('6B6B6B');
        if ($v['signer']) {
            (new Drawing())->setPath($s['signatureAbsolue'])->setCoordinates('B'.($r + 1))->setHeight(66)->setOffsetX(4)->setWorksheet($sh);
            $r += 5;
        }
        $r += 2;
        $sh->mergeCells("B{$r}:{$dern}{$r}")->setCellValue("B{$r}", $s['raisonSociale']."\n".$s['adresse1']."\n".$s['adresse2']."\nTél : ".$s['telephone']."\n".$s['rccm']);
        $sh->getStyle("B{$r}")->applyFromArray($centre)->getFont()->setSize(8.5);
        $sh->getStyle("B{$r}")->getFont()->setBold(false);
        $sh->getStyle("B{$r}:{$dern}{$r}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
        $sh->getRowDimension($r)->setRowHeight(68);

        $sh->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0)->setFitToPage(true);
        $sh->getSheetView()->setZoomScale(100);
        $sh->getPageSetup()->setHorizontalCentered(true);
        $sh->getPageMargins()->setTop(0.5)->setBottom(0.5)->setLeft(0.4)->setRight(0.4);
        (new Xlsx($x))->save($fichier);
    }
}
