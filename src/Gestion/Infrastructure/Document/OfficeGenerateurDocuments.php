<?php

namespace App\Gestion\Infrastructure\Document;

use App\Gestion\Application\Port\FileStorage;
use App\Gestion\Application\Port\GenerateurDocuments;
use App\Gestion\Domain\Enum\TypePhoto;
use App\Gestion\Domain\Model\ContratLocation;
use App\Gestion\Domain\Model\RapportPose;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpPresentation\DocumentLayout;
use PhpOffice\PhpPresentation\IOFactory as PptIO;
use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\Shape\Drawing\File as PptImage;
use PhpOffice\PhpPresentation\Shape\RichText;
use PhpOffice\PhpPresentation\Slide;
use PhpOffice\PhpPresentation\Style\Alignment as PptAlign;
use PhpOffice\PhpPresentation\Style\Color as PptColor;
use PhpOffice\PhpPresentation\Style\Fill as PptFill;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory as WordIO;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

/** Adaptateur Office : Word (contrat), PowerPoint (rapport de pose, panneaux disponibles), Excel et PDF (proformas). */
final class OfficeGenerateurDocuments implements GenerateurDocuments
{
    private const BRAND = '1D6079';
    private const DARK = '0F2A35';

    public function __construct(private readonly FileStorage $storage, private readonly string $uploadsDir)
    {
    }

    // ───────────────────────── Contrat : Word, PDF, Excel ─────────────────────────
    public function contratPdf(ContratLocation $c, array $client, array $societe, bool $signer): string
    {
        $f = $this->tmp('pdf');
        (new ContratPdf())->rendre(ContratVue::construire($c, $client, $societe, $signer), $f);

        return $f;
    }

    public function contratExcel(ContratLocation $c, array $client, array $societe, bool $signer): string
    {
        $f = $this->tmp('xlsx');
        (new ContratExcel())->rendre(ContratVue::construire($c, $client, $societe, $signer), $f);

        return $f;
    }

    public function contratWord(ContratLocation $c, array $client, array $societe, bool $signer): string
    {
        $v = ContratVue::construire($c, $client, $societe, $signer);
        $nv = ContratVue::NAVY;
        $w = new PhpWord();
        $w->setDefaultFontName('Times New Roman');
        $w->setDefaultFontSize(9.5);
        $m = ['marginLeft' => 600, 'marginRight' => 600, 'marginTop' => 560, 'marginBottom' => 560];
        $s = $w->addSection($m);
        $border = ['borderSize' => 6, 'borderColor' => $nv];
        $lab = ['bgColor' => $nv];
        $labFont = ['bold' => true, 'color' => 'FFFFFF', 'name' => 'Arial', 'size' => 8.5];

        $head = $s->addTable($border);
        $r = $head->addRow(1000);
        $r->addCell(3400, ['vMerge' => 'restart', 'valign' => 'center'])->addImage(__DIR__.'/assets/logo-global.png', ['width' => 120, 'height' => 40]);
        $r->addCell(4800, ['vMerge' => 'restart', 'valign' => 'center'])->addText('CONTRAT DE PUBLICITE', ['bold' => true, 'size' => 16, 'name' => 'Arial'], ['alignment' => Jc::CENTER]);
        $r->addCell(2800)->addText('Numéro de contrat : '.$v['numero'].'  '.$v['version'], ['bold' => true, 'size' => 9]);
        $r = $head->addRow();
        $r->addCell(3400, ['vMerge' => 'continue']);
        $r->addCell(4800, ['vMerge' => 'continue']);
        $r->addCell(2800)->addText('Commercial : '.$v['commercial'], ['bold' => true, 'size' => 9]);
        $s->addTextBreak(0);

        $t = $s->addTable($border);
        foreach ([['Client', $v['client']], ['A l\'attention de', $v['attention']], ['Adresse', $v['adresse']], ['Adresse postale', ''], ['Termes de paiement', $v['termes']], ['Tel. / Email', trim($v['tel'].'   '.$v['email'])], ['Marque', $v['marque']]] as [$k, $val]) {
            $row = $t->addRow();
            $row->addCell(2200, $lab)->addText($k, $labFont);
            $row->addCell(8600)->addText((string) $val);
        }
        $s->addTextBreak(0);
        $t = $s->addTable($border);
        $row = $t->addRow();
        foreach ([['N° de site', 1500], ['Emplacement', 3000], ['Eclairage', 1100], ['Format', 1100], ['Date début', 1100], ['Date fin', 1100], ['Location', 1900]] as [$hd, $wd]) {
            $row->addCell($wd, ['bgColor' => 'F4F6F8'])->addText($hd, ['bold' => true, 'name' => 'Arial', 'size' => 8], ['alignment' => Jc::CENTER]);
        }
        foreach ($v['lignes'] as $l) {
            $row = $t->addRow();
            foreach ([1500, 3000, 1100, 1100, 1100, 1100, 1900] as $i => $wd) {
                $row->addCell($wd)->addText($l[$i], ['size' => 8.5, 'bold' => $i === 0], ['alignment' => $i === 6 ? Jc::END : ($i >= 4 ? Jc::CENTER : Jc::START)]);
            }
        }
        $s->addText($v['nbFaces'].' Face(s)', ['bold' => true]);
        $t = $s->addTable($border);
        foreach ($v['totaux'] as [$k, $mm, $fort]) {
            $row = $t->addRow();
            $row->addCell(8400, $fort ? ['bgColor' => 'EEF2F6'] : [])->addText($k, ['bold' => true, 'name' => 'Arial', 'size' => 8.5], ['alignment' => Jc::END]);
            $row->addCell(2400, $fort ? ['bgColor' => 'EEF2F6'] : [])->addText($mm, ['bold' => true], ['alignment' => Jc::END]);
        }
        $s->addTextBreak(0);
        $s->addText(' Conditions de vente :', $labFont, ['shading' => ['fill' => $nv]]);
        $s->addText('SOMMAIRE DES CONDITIONS GENERALES DE VENTE', ['bold' => true, 'size' => 8.5]);
        foreach ($v['sommaire'] as $p) {
            $s->addText($p, ['size' => 8.5], ['alignment' => Jc::BOTH, 'spaceAfter' => 60]);
        }
        $s->addText(' Conditions spécifiques', $labFont, ['shading' => ['fill' => $nv]]);
        $s->addText($v['specifiques'] ?: ' ');
        $s->addText('NB : VOIR CI-JOINT POUR LES CONDITIONS DE VENTE.', ['bold' => true, 'size' => 8.5]);
        $s->addTextBreak(0);

        $t = $s->addTable($border);
        $row = $t->addRow();
        foreach (['Signature de l\'Agence', 'Signature de l\'Annonceur / Client', 'Signature de Global Côte d\'Ivoire'] as $hd) {
            $row->addCell(3600, $lab)->addText($hd, $labFont, ['alignment' => Jc::CENTER]);
        }
        $row = $t->addRow(1200);
        $row->addCell(3600);
        $row->addCell(3600);
        $cell = $row->addCell(3600, ['valign' => 'center']);
        if ($signer) {
            $cell->addImage($societe['signatureAbsolue'], ['height' => 52, 'alignment' => Jc::CENTER]);
        }
        $row = $t->addRow();
        $row->addCell(3600)->addText('Nom et Fonction :');
        $row->addCell(3600)->addText('Nom et Fonction :');
        $row->addCell(3600)->addText('Mme '.$societe['signataireNom'].' — DG', ['bold' => true]);
        $row = $t->addRow();
        $row->addCell(3600)->addText('Date :');
        $row->addCell(3600)->addText('Date :');
        $row->addCell(3600)->addText('Date : '.($signer ? $v['date'] : ''));

        $s = $w->addSection($m + ['colsNum' => 2, 'colsSpace' => 300]);
        $s->addText('CONDITIONS GENERALES DE VENTE DU CONTRAT', ['bold' => true, 'size' => 10, 'color' => 'FFFFFF', 'name' => 'Arial'], ['shading' => ['fill' => $nv]]);
        foreach ($v['cgv'] as $b) {
            if ($b['titre'] !== null) {
                $s->addText($b['titre'], ['bold' => true, 'underline' => 'single', 'size' => 8.5], ['spaceBefore' => 120]);
            } else {
                $s->addText($b['texte'], ['size' => 7.5], ['alignment' => Jc::BOTH, 'spaceAfter' => 40]);
            }
        }
        $s->addText('FAIT A : Abidjan   —   DATE : '.$v['date'], ['size' => 8], ['spaceBefore' => 200]);
        $s->addText('GLOBAL OUTDOOR SYSTEMS — Nom : Mme '.$societe['signataireNom'].' — Fonction : '.$societe['signataireFonction'], ['bold' => true, 'size' => 8]);
        if ($signer) {
            $s->addImage($societe['signatureAbsolue'], ['height' => 40]);
        }

        $f = $this->tmp('docx');
        WordIO::createWriter($w, 'Word2007')->save($f);

        return $f;
    }

    // ───────────────────────── PowerPoint ─────────────────────────
    public function rapportPosePpt(RapportPose $rapport): string
    {
        $ppt = $this->nouvellePresentation();
        $this->slideTitre($ppt->getActiveSlide(), 'Rapport de pose', $rapport->clientNom(), $rapport->numero().' — '.$rapport->createdAt()->format('d/m/Y'));
        foreach ($rapport->commandes() as $cmd) {
            foreach ([TypePhoto::PRES, TypePhoto::MI_CHEMIN, TypePhoto::LOIN] as $type) {
                $slide = $ppt->createSlide();
                $this->bandeau($slide, $cmd->panneauReference().' — '.$type->libelle());
                $this->texte($slide, sprintf('Client : %s    |    Date de la pose : %s', $cmd->clientNom(), $cmd->datePoseReelle()?->format('d/m/Y') ?? '—'), 20, 470, 920, 40, 14, '333333');
                $photo = $cmd->photo($type);
                $this->image($slide, $photo?->chemin(), 20, 80, 920, 380);
            }
        }

        return $this->ecrirePpt($ppt);
    }

    public function panneauxDisponiblesPpt(string $titre, array $panneaux): string
    {
        $ppt = $this->nouvellePresentation();
        $this->slideTitre($ppt->getActiveSlide(), 'Panneaux disponibles', $titre, date('d/m/Y').' — '.count($panneaux).' face(s) libre(s)');
        foreach ($panneaux as $p) {
            $slide = $ppt->createSlide();
            $this->bandeau($slide, (string) $p['reference']);
            $this->image($slide, $p['photo'] ?? null, 20, 80, 560, 420, true);
            $y = 90;
            foreach ([
                'Localisation' => trim(($p['commune'] ?? '').' — '.($p['localisation'] ?? ''), ' —'),
                'Format' => $p['format'] ?? '—',
                'Éclairage' => $p['eclairage'] ?? '—',
                'Réseau' => $p['reseauLibelle'] ?? '—',
                'Tarif mensuel HT' => $p['tarifMensuelHt'] ? $this->fcfa((int) $p['tarifMensuelHt']) : 'Sur demande',
            ] as $k => $v) {
                $this->texte($slide, $k, 600, $y, 340, 22, 11, '68727D');
                $this->texte($slide, (string) $v, 600, $y + 20, 340, 50, 15, self::DARK, true);
                $y += 78;
            }
        }

        return $this->ecrirePpt($ppt);
    }

    private function nouvellePresentation(): PhpPresentation
    {
        $ppt = new PhpPresentation();
        $ppt->getLayout()->setDocumentLayout(DocumentLayout::LAYOUT_SCREEN_16X9, true);
        $ppt->getDocumentProperties()->setCreator('Global Outdoor Systems CI');

        return $ppt;
    }

    private function slideTitre(Slide $slide, string $titre, string $sous, string $note): void
    {
        $bg = $slide->createRichTextShape()->setWidth(960)->setHeight(540)->setOffsetX(0)->setOffsetY(0);
        $bg->getFill()->setFillType(PptFill::FILL_SOLID)->setStartColor(new PptColor('FF'.self::DARK));
        $this->texte($slide, 'GLOBAL OUTDOOR SYSTEMS CÔTE D\'IVOIRE', 60, 70, 840, 30, 14, 'E0A526', true);
        $this->texte($slide, $titre, 60, 190, 840, 70, 40, 'FFFFFF', true);
        $this->texte($slide, $sous, 60, 270, 840, 50, 24, 'D6E9EE');
        $this->texte($slide, $note, 60, 340, 840, 30, 14, '97A1AB');
    }

    private function bandeau(Slide $slide, string $titre): void
    {
        $b = $slide->createRichTextShape()->setWidth(960)->setHeight(60)->setOffsetX(0)->setOffsetY(0);
        $b->getFill()->setFillType(PptFill::FILL_SOLID)->setStartColor(new PptColor('FF'.self::DARK));
        $this->texte($slide, $titre, 20, 12, 920, 40, 22, 'FFFFFF', true);
    }

    private function texte(Slide $slide, string $texte, int $x, int $y, int $w, int $h, int $size, string $couleur, bool $gras = false): RichText
    {
        $s = $slide->createRichTextShape()->setWidth($w)->setHeight($h)->setOffsetX($x)->setOffsetY($y);
        $s->getActiveParagraph()->getAlignment()->setHorizontal(PptAlign::HORIZONTAL_LEFT);
        $run = $s->createTextRun($texte);
        $run->getFont()->setSize($size)->setBold($gras)->setColor(new PptColor('FF'.$couleur));

        return $s;
    }

    /** Insère la photo (stockage gestion ou dossier uploads du site) ; à défaut, un cadre « photo manquante ». */
    private function image(Slide $slide, ?string $chemin, int $x, int $y, int $w, int $h, bool $legacy = false): void
    {
        $abs = null;
        if ($chemin) {
            try {
                $abs = $legacy ? $this->uploadsDir.'/'.$chemin : $this->storage->cheminAbsolu($chemin);
            } catch (\Throwable) {
                $abs = null;
            }
        }
        if ($abs && is_file($abs) && @getimagesize($abs)) {
            [$iw, $ih] = getimagesize($abs);
            $ratio = min($w / $iw, $h / $ih);
            $dw = (int) ($iw * $ratio);
            $dh = (int) ($ih * $ratio);
            $slide->createDrawingShape()->setPath($abs)->setWidth($dw)->setHeight($dh)->setOffsetX($x + (int) (($w - $dw) / 2))->setOffsetY($y + (int) (($h - $dh) / 2));

            return;
        }
        $f = $slide->createRichTextShape()->setWidth($w)->setHeight($h)->setOffsetX($x)->setOffsetY($y);
        $f->getFill()->setFillType(PptFill::FILL_SOLID)->setStartColor(new PptColor('FFEDF0F2'));
        $f->getActiveParagraph()->getAlignment()->setHorizontal(PptAlign::HORIZONTAL_CENTER)->setVertical(PptAlign::VERTICAL_CENTER);
        $f->createTextRun('Photo non disponible')->getFont()->setSize(16)->setColor(new PptColor('FF97A1AB'));
    }

    private function ecrirePpt(PhpPresentation $ppt): string
    {
        $f = $this->tmp('pptx');
        PptIO::createWriter($ppt, 'PowerPoint2007')->save($f);

        return $f;
    }

    // ───────────────────────── Excel / PDF ─────────────────────────
    public function proformaExcel(array $p, array $societe, bool $signer): string
    {
        $f = $this->tmp('xlsx');
        (new ProformaExcel())->rendre(ProformaVue::construire($p, $societe, $signer), $f);

        return $f;
    }

    public function proformaPdf(array $p, array $societe, bool $signer): string
    {
        $f = $this->tmp('pdf');
        (new ProformaPdf())->rendre(ProformaVue::construire($p, $societe, $signer), $f);

        return $f;
    }

    public function tableauExcel(string $titre, array $entetes, array $lignes): string
    {
        $x = new Spreadsheet();
        $sh = $x->getActiveSheet()->setTitle(mb_substr(preg_replace('#[\\\\/*?:\[\]]#', ' ', $titre) ?: 'Export', 0, 31));
        $sh->fromArray($entetes, null, 'A1');
        $last = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, count($entetes)));
        $sh->getStyle("A1:{$last}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle("A1:{$last}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::DARK);
        $sh->fromArray($lignes, null, 'A2');
        foreach (range(1, count($entetes)) as $i) {
            $sh->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
        $sh->freezePane('A2');
        $f = $this->tmp('xlsx');
        (new Xlsx($x))->save($f);

        return $f;
    }

    private function fcfa(int $v): string
    {
        return number_format($v, 0, ',', ' ').' F CFA';
    }

    private function tmp(string $ext): string
    {
        return sys_get_temp_dir().'/gestion_'.bin2hex(random_bytes(6)).'.'.$ext;
    }
}
