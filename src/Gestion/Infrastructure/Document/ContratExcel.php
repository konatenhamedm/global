<?php

namespace App\Gestion\Infrastructure\Document;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Rendu Excel du contrat de publicité (feuille « Contrat » + feuille « Conditions générales »). */
final class ContratExcel
{
    public function rendre(array $v, string $fichier): void
    {
        $s = $v['societe'];
        $nv = ContratVue::NAVY;
        $x = new Spreadsheet();
        $sh = $x->getActiveSheet()->setTitle('Contrat');
        $sh->getParent()->getDefaultStyle()->getFont()->setName('Times New Roman')->setSize(10);
        $sh->setShowGridLines(false);
        foreach (['A' => 16, 'B' => 34, 'C' => 13, 'D' => 13, 'E' => 12, 'F' => 12, 'G' => 20] as $c => $w) {
            $sh->getColumnDimension($c)->setWidth($w);
        }
        $trait = ['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $nv]]]];
        $navy = ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $nv]], 'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial', 'size' => 9]];
        $wrap = ['alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true]];
        $lab = static function ($sh, string $rng, string $t) use ($navy, $trait, $wrap) {
            $sh->mergeCells($rng);
            $sh->setCellValue(explode(':', $rng)[0], $t);
            $sh->getStyle($rng)->applyFromArray($navy + $trait + $wrap);
        };
        $val = static function ($sh, string $rng, string $t) use ($trait, $wrap) {
            $sh->mergeCells($rng);
            $sh->setCellValue(explode(':', $rng)[0], $t);
            $sh->getStyle($rng)->applyFromArray($trait + $wrap);
        };

        (new Drawing())->setPath(__DIR__.'/assets/logo-global.png')->setCoordinates('A1')->setHeight(62)->setOffsetX(8)->setOffsetY(4)->setWorksheet($sh);
        $sh->mergeCells('A1:B3');
        $sh->mergeCells('C1:E3')->setCellValue('C1', 'CONTRAT DE PUBLICITE');
        $sh->getStyle('C1')->applyFromArray(['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER], 'font' => ['bold' => true, 'size' => 16, 'name' => 'Arial']]);
        $sh->mergeCells('F1:G1')->setCellValue('F1', 'Numéro de contrat : '.$v['numero'].'  '.$v['version']);
        $sh->mergeCells('F2:G3')->setCellValue('F2', 'Commercial : '.$v['commercial']);
        $sh->getStyle('A1:G3')->applyFromArray($trait + $wrap);
        $sh->getStyle('F1:G3')->getFont()->setBold(true)->setSize(9);
        foreach ([1, 2, 3] as $r) {
            $sh->getRowDimension($r)->setRowHeight(22);
        }

        $r = 5;
        foreach ([['Client', $v['client']], ['A l\'attention de', $v['attention']], ['Adresse', $v['adresse']], ['Adresse postale', ''], ['Termes de paiement', $v['termes']]] as [$k, $t]) {
            $lab($sh, "A{$r}:A{$r}", $k);
            $val($sh, "B{$r}:G{$r}", $t);
            ++$r;
        }
        $lab($sh, "A{$r}:A{$r}", 'Tel.');
        $val($sh, "B{$r}:C{$r}", $v['tel']);
        $lab($sh, "D{$r}:D{$r}", 'Email');
        $val($sh, "E{$r}:G{$r}", $v['email']);
        ++$r;
        $lab($sh, "A{$r}:A{$r}", 'Client');
        $val($sh, "B{$r}:C{$r}", $v['client']);
        $lab($sh, "D{$r}:D{$r}", 'Marque');
        $val($sh, "E{$r}:G{$r}", $v['marque']);
        $r += 2;
        foreach (['N° de site', 'Emplacement', 'Eclairage', 'Format', 'Date début', 'Date fin', 'Location'] as $i => $h) {
            $sh->setCellValue(chr(65 + $i).$r, $h);
        }
        $sh->getStyle("A{$r}:G{$r}")->applyFromArray($trait + ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER], 'font' => ['bold' => true, 'name' => 'Arial', 'size' => 9], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F4F6F8']]]);
        ++$r;
        foreach ($v['lignes'] as $l) {
            $sh->fromArray($l, null, "A{$r}");
            $sh->getStyle("A{$r}:G{$r}")->applyFromArray($trait + $wrap);
            $sh->getStyle("A{$r}")->getFont()->setBold(true);
            $sh->getStyle("E{$r}:F{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sh->getStyle("G{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            ++$r;
        }
        $sh->mergeCells("A{$r}:G{$r}")->setCellValue("A{$r}", $v['nbFaces'].' Face(s)');
        $sh->getStyle("A{$r}:G{$r}")->applyFromArray($trait)->getFont()->setBold(true);
        $r += 2;
        foreach ($v['totaux'] as [$k, $m, $fort]) {
            $sh->mergeCells("A{$r}:F{$r}")->setCellValue("A{$r}", $k)->setCellValue("G{$r}", $m);
            $sh->getStyle("A{$r}:G{$r}")->applyFromArray($trait)->getFont()->setBold(true);
            $sh->getStyle("A{$r}:G{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            if ($fort) {
                $sh->getStyle("A{$r}:G{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EEF2F6');
            }
            ++$r;
        }
        $r += 1;
        $lab($sh, "A{$r}:G{$r}", 'Conditions de vente :');
        ++$r;
        $sh->mergeCells("A{$r}:G{$r}")->setCellValue("A{$r}", "SOMMAIRE DES CONDITIONS GENERALES DE VENTE\n\n".implode("\n\n", $v['sommaire']));
        $sh->getStyle("A{$r}:G{$r}")->applyFromArray($trait + $wrap)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $sh->getRowDimension($r)->setRowHeight(190);
        ++$r;
        $lab($sh, "A{$r}:G{$r}", 'Conditions spécifiques');
        ++$r;
        $sh->mergeCells("A{$r}:G{$r}")->setCellValue("A{$r}", $v['specifiques']);
        $sh->getStyle("A{$r}:G{$r}")->applyFromArray($trait + $wrap);
        $sh->getRowDimension($r)->setRowHeight(36);
        ++$r;
        $sh->mergeCells("A{$r}:G{$r}")->setCellValue("A{$r}", 'NB : VOIR CI-JOINT POUR LES CONDITIONS DE VENTE.');
        $sh->getStyle("A{$r}:G{$r}")->applyFromArray($trait)->getFont()->setBold(true);
        $r += 2;

        // Signatures
        $lab($sh, "A{$r}:B{$r}", 'Signature de l\'Agence');
        $lab($sh, "C{$r}:D{$r}", 'Signature de l\'Annonceur / Client');
        $lab($sh, "E{$r}:G{$r}", 'Signature de Global Côte d\'Ivoire');
        $sh->getStyle("A{$r}:G{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        ++$r;
        $zone = $r;
        foreach (["A{$r}:B{$r}", "C{$r}:D{$r}", "E{$r}:G{$r}"] as $rng) {
            $sh->mergeCells($rng);
            $sh->getStyle($rng)->applyFromArray($trait);
        }
        $sh->getRowDimension($r)->setRowHeight(62);
        if ($v['signer']) {
            (new Drawing())->setPath($s['signatureAbsolue'])->setCoordinates("E{$zone}")->setHeight(54)->setOffsetX(40)->setOffsetY(4)->setWorksheet($sh);
        }
        ++$r;
        foreach ([['Nom et Fonction', '', '', 'Mme '.$s['signataireNom'].' — DG'], ['Date', '', '', $v['signer'] ? $v['date'] : '']] as [$k, $a, $b, $c]) {
            $sh->setCellValue("A{$r}", $k)->setCellValue("C{$r}", $k)->setCellValue("E{$r}", $k)->setCellValue("F{$r}", $c);
            $sh->mergeCells("F{$r}:G{$r}");
            $sh->getStyle("A{$r}:G{$r}")->applyFromArray($trait + $wrap);
            foreach (['A', 'C', 'E'] as $col) {
                $sh->getStyle("{$col}{$r}")->applyFromArray($navy);
            }
            $sh->getStyle("F{$r}")->getFont()->setBold(true);
            ++$r;
        }
        $sh->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0)->setFitToPage(true);
        $sh->getPageMargins()->setTop(0.4)->setBottom(0.4)->setLeft(0.4)->setRight(0.4);

        // Conditions générales
        $cg = $x->createSheet()->setTitle('Conditions générales');
        $cg->setShowGridLines(false);
        $cg->getColumnDimension('A')->setWidth(130);
        $cg->setCellValue('A1', 'CONDITIONS GENERALES DE VENTE DU CONTRAT')->getStyle('A1')->applyFromArray($navy);
        $r = 2;
        foreach ($v['cgv'] as $b) {
            if ($b['titre'] !== null) {
                $cg->setCellValue("A{$r}", $b['titre'])->getStyle("A{$r}")->getFont()->setBold(true)->setUnderline(true);
            } else {
                $cg->setCellValue("A{$r}", $b['texte'])->getStyle("A{$r}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
                $cg->getRowDimension($r)->setRowHeight(max(15, 13.5 * ceil(strlen($b['texte']) / 150)));
            }
            ++$r;
        }
        $cg->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0)->setFitToPage(true);
        $x->setActiveSheetIndex(0);
        (new Xlsx($x))->save($fichier);
    }
}
