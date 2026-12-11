<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    /**
     * Exporte un tableau de données en CSV ou Excel.
     *
     * @param string $nomFichier  Nom sans extension (ex: 'rapport-ventes-2024-12')
     * @param array  $entetes     ['Colonne 1', 'Colonne 2', ...]
     * @param array  $lignes      [['val1', 'val2'], ['val1', 'val2'], ...]
     * @param string $format      'csv' ou 'xlsx'
     * @param array  $options     ['titre' => '...', 'meta' => ['...'], 'styles' => [...]]
     */
    public function exporter(
        string $nomFichier,
        array $entetes,
        array $lignes,
        string $format = 'xlsx',
        array $options = []
    ): StreamedResponse {
        $format = in_array($format, ['csv', 'xlsx']) ? $format : 'xlsx';

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($options['titre'] ?? 'Rapport');

        $ligneCourante = 1;

        // ============================================================
        // 1. TITRE (optionnel)
        // ============================================================
        if (!empty($options['titre'])) {
            $sheet->setCellValue("A{$ligneCourante}", $options['titre']);
            $sheet->mergeCells("A{$ligneCourante}:" . $this->colonne(count($entetes)) . $ligneCourante);
            $sheet->getStyle("A{$ligneCourante}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 16],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getRowDimension($ligneCourante)->setRowHeight(28);
            $ligneCourante++;
        }

        // ============================================================
        // 2. MÉTA (optionnel) — ex: période
        // ============================================================
        if (!empty($options['meta'])) {
            foreach ($options['meta'] as $label => $valeur) {
                $sheet->setCellValue("A{$ligneCourante}", "{$label} : {$valeur}");
                $sheet->mergeCells("A{$ligneCourante}:" . $this->colonne(count($entetes)) . $ligneCourante);
                $sheet->getStyle("A{$ligneCourante}")->applyFromArray([
                    'font'      => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '666666']],
                ]);
                $ligneCourante++;
            }
        }

        // Ligne vide
        if (!empty($options['titre']) || !empty($options['meta'])) {
            $ligneCourante++;
        }

        // ============================================================
        // 3. EN-TÊTES
        // ============================================================
        $ligneEntetes = $ligneCourante;
        foreach ($entetes as $i => $entete) {
            $sheet->setCellValue($this->colonne($i + 1) . $ligneCourante, $entete);
        }
        $plageEntetes = 'A' . $ligneEntetes . ':' . $this->colonne(count($entetes)) . $ligneEntetes;
        $sheet->getStyle($plageEntetes)->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill'      => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '409EFF'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
            'borders'   => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']],
            ],
        ]);
        $sheet->getRowDimension($ligneEntetes)->setRowHeight(24);
        $ligneCourante++;

        // ============================================================
        // 4. DONNÉES
        // ============================================================
        $premiereLigneDonnees = $ligneCourante;

        foreach ($lignes as $ligne) {
            foreach ($ligne as $i => $valeur) {
                $sheet->setCellValue($this->colonne($i + 1) . $ligneCourante, $valeur);
            }
            $ligneCourante++;
        }

        $derniereLigneDonnees = $ligneCourante - 1;

        // Bordures + alternance
        if ($derniereLigneDonnees >= $premiereLigneDonnees) {
            $plageDonnees = 'A' . $premiereLigneDonnees . ':' . $this->colonne(count($entetes)) . $derniereLigneDonnees;
            $sheet->getStyle($plageDonnees)->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']],
                ],
            ]);

            // Alternance de couleurs (zèbre)
            for ($row = $premiereLigneDonnees; $row <= $derniereLigneDonnees; $row++) {
                if (($row - $premiereLigneDonnees) % 2 === 1) {
                    $sheet->getStyle("A{$row}:" . $this->colonne(count($entetes)) . $row)
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setRGB('F9FAFB');
                }
            }
        }

        // ============================================================
        // 5. LARGEUR AUTOMATIQUE DES COLONNES
        // ============================================================
        foreach (range(1, count($entetes)) as $i) {
            $sheet->getColumnDimension($this->colonne($i))->setAutoSize(true);
        }

        // ============================================================
        // 6. GÉNÉRATION + TÉLÉCHARGEMENT
        // ============================================================
        $nomComplet = $nomFichier . '.' . $format;

        return $this->telecharger($spreadsheet, $nomComplet, $format);
    }

    /**
     * Génère et stream le fichier au navigateur.
     */
    private function telecharger(Spreadsheet $spreadsheet, string $nomFichier, string $format): StreamedResponse
    {
        $writer = $format === 'csv' ? new Csv($spreadsheet) : new Xlsx($spreadsheet);

        if ($format === 'csv') {
            $writer->setDelimiter(';');
            $writer->setEnclosure('"');
            $writer->setSheetIndex(0);
            $writer->setUseBOM(true);   // UTF-8 BOM pour Excel
        }

        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });

        $mimeType = $format === 'csv'
            ? 'text/csv; charset=UTF-8'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        $response->headers->set('Content-Type', $mimeType);
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $nomFichier . '"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    /**
     * Convertit un index (1, 2, ...) en lettre Excel (A, B, ...).
     */
    private function colonne(int $index): string
    {
        $lettre = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $lettre = chr(65 + $mod) . $lettre;
            $index = intdiv($index - $mod, 26);
        }
        return $lettre;
    }

    /**
     * Helper : formate un montant en string lisible.
     */
    public function montant(float $valeur): string
    {
        return number_format($valeur, 0, ',', ' ') . ' F';
    }
}