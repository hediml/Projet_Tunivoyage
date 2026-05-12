<?php

namespace App\Service\Reservation;

use App\Entity\Reservation\Reservation;

/**
 * Gère la création et la mise à jour des fichiers Excel
 * des réservations confirmées, organisés par date et destination.
 */
class ReservationExcelService
{
    private string $exportDir;

    public function __construct(
        #[\Symfony\Component\DependencyInjection\Attribute\Autowire('%kernel.project_dir%')]
        string $projectDir
    ) {
        $this->exportDir = $projectDir . '/var/excel/reservations';
    }

    /**
     * Ajoute ou met à jour la ligne de la réservation dans le fichier Excel.
     * Appelé uniquement quand le statut passe à "validee".
     */
    public function saveConfirmedReservation(Reservation $reservation): string
    {
        $this->ensureDir();
        $filePath = $this->resolveFilePath($reservation);

        if (!class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            return $filePath; // PhpSpreadsheet not installed – no-op
        }

        if (file_exists($filePath)) {
            $wb = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $sheet = $wb->getActiveSheet();
            $this->upsertRow($sheet, $reservation);
        } else {
            $wb = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $wb->getActiveSheet();
            $sheet->setTitle('Membres confirmés');
            $this->writeHeader($sheet);
            $this->appendRow($sheet, 2, $reservation);
            $this->applyHeaderStyle($sheet);
        }

        $this->autoSizeColumns($sheet);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($wb);
        $writer->save($filePath);

        return $filePath;
    }

    /**
     * Supprime la ligne de la réservation du fichier Excel correspondant.
     */
    public function removeReservationFromExcel(Reservation $reservation): void
    {
        $filePath = $this->resolveFilePath($reservation);

        if (!file_exists($filePath) || !class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            return;
        }

        $wb = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
        $sheet = $wb->getActiveSheet();
        $rowIndex = $this->findRowById($sheet, $reservation->getId());

        if ($rowIndex !== null) {
            $sheet->removeRow($rowIndex);
        }

        if ($sheet->getHighestRow() <= 1) {
            unlink($filePath);
            return;
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($wb);
        $writer->save($filePath);
    }

    /**
     * Exporte les réservations filtrées vers un fichier CSV/Excel temporaire
     */
    public function exportFilteredReservations(array $reservations, string $search = '', string $statut = '')
    {
        // Créer un fichier CSV temporaire
        $filename = 'reservations_' . date('Y-m-d_H-i-s');
        if ($search || $statut) {
            $filters = [];
            if ($search) $filters[] = preg_replace('/[^a-zA-Z0-9]/', '_', $search);
            if ($statut) $filters[] = preg_replace('/[^a-zA-Z0-9]/', '_', $statut);
            $filename .= '_' . implode('_', $filters);
        }
        $filename .= '.csv';

        // Créer le contenu CSV
        $csvContent = $this->generateCsvContent($reservations, $search, $statut);
        
        return [
            'content' => $csvContent,
            'filename' => $filename,
            'mime_type' => 'text/csv',
        ];
    }

    private function generateCsvContent(array $reservations, string $search, string $statut): string
    {
        $output = fopen('php://temp', 'r+');
        
        // Ajouter BOM pour Excel
        fwrite($output, "\xEF\xBB\xBF");
        
        // En-tête CSV
        fputcsv($output, [
            'ID', 
            'Nom client', 
            'Email', 
            'Destination', 
            'Date réservation', 
            'Participants', 
            'Terrain', 
            'Difficulté', 
            'Statut', 
            'Date création'
        ], ';');
        
        // Données
        foreach ($reservations as $reservation) {
            fputcsv($output, [
                $reservation->getId(),
                $reservation->getNomClient(),
                $reservation->getEmail(),
                $reservation->getDestination()?->getNom(),
                $reservation->getDateReservation()?->format('d/m/Y'),
                $reservation->getParticipants(),
                $reservation->getTerrain(),
                $reservation->getDifficulte(),
                $reservation->getStatutLabel(),
                $reservation->getCreatedAt()?->format('d/m/Y H:i'),
            ], ';');
        }
        
        rewind($output);
        $content = stream_get_contents($output);
        fclose($output);
        
        return $content;
    }

    public function resolveFilePath(Reservation $reservation): string
    {
        $slug = $this->slugify($reservation->getDestination()?->getNom() ?? 'destination');
        $date = $reservation->getDateReservation()?->format('Y-m-d') ?? 'sans-date';

        return sprintf('%s/%s_%s.xlsx', $this->exportDir, $slug, $date);
    }

    private function writeHeader(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->fromArray(
            [['ID', 'Nom client', 'Email', 'Destination', 'Date réservation', 'Participants', 'Terrain', 'Difficulté', 'Statut']],
            null,
            'A1'
        );
    }

    private function writeFilteredHeader(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->fromArray(
            [['ID', 'Nom client', 'Email', 'Destination', 'Date réservation', 'Participants', 'Terrain', 'Difficulté', 'Statut', 'Date création']],
            null,
            'A1'
        );
    }

    private function upsertRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, Reservation $reservation): void
    {
        $existingRow = $this->findRowById($sheet, $reservation->getId());

        if ($existingRow !== null) {
            $this->writeRowAt($sheet, $existingRow, $reservation);
        } else {
            $nextRow = $sheet->getHighestRow() + 1;
            $this->appendRow($sheet, $nextRow, $reservation);
        }
    }

    private function appendRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, Reservation $reservation): void
    {
        $this->writeRowAt($sheet, $row, $reservation);
    }

    private function appendFilteredRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, Reservation $reservation): void
    {
        $sheet->fromArray(
            [[
                $reservation->getId(),
                $reservation->getNomClient(),
                $reservation->getEmail(),
                $reservation->getDestination()?->getNom(),
                $reservation->getDateReservation()?->format('d/m/Y'),
                $reservation->getParticipants(),
                $reservation->getTerrain(),
                $reservation->getDifficulte(),
                $reservation->getStatutLabel(),
                $reservation->getCreatedAt()?->format('d/m/Y H:i'),
            ]],
            null,
            'A' . $row
        );
    }

    private function writeRowAt(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, Reservation $reservation): void
    {
        $sheet->fromArray(
            [[
                $reservation->getId(),
                $reservation->getNomClient(),
                $reservation->getEmail(),
                $reservation->getDestination()?->getNom(),
                $reservation->getDateReservation()?->format('d/m/Y'),
                $reservation->getParticipants(),
                $reservation->getTerrain(),
                $reservation->getDifficulte(),
                $reservation->getStatutLabel(),
            ]],
            null,
            'A' . $row
        );
    }

    private function findRowById(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, ?int $id): ?int
    {
        if ($id === null) {
            return null;
        }

        $highestRow = $sheet->getHighestRow();
        for ($row = 2; $row <= $highestRow; $row++) {
            if ((int) $sheet->getCell('A' . $row)->getValue() === $id) {
                return $row;
            }
        }

        return null;
    }

    private function applyHeaderStyle(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '2563EB']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
            'borders'   => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color'       => ['rgb' => 'CCCCCC'],
                ],
            ],
        ];

        $sheet->getStyle('A1:I1')->applyFromArray($headerStyle);
    }

    private function autoSizeColumns(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private function ensureDir(): void
    {
        if (!is_dir($this->exportDir)) {
            mkdir($this->exportDir, 0775, true);
        }
    }

    private function slugify(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);

        return trim($text, '-');
    }
}
