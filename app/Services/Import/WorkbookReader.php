<?php

namespace App\Services\Import;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

/**
 * Membaca workbook Daily Report dengan read filter (PRD §4.1, FR-014).
 * Hanya sheet 01–31 dan Mekanik yang dimuat, dan hanya kolom A–N.
 */
final class WorkbookReader
{
    public const MAX_COLUMN = 'N';

    /** Sheet tanggal: regex ^\s*\d{1,2}\s*$ setelah normalisasi 2 digit. */
    public static function isDateSheet(string $name): bool
    {
        return preg_match('/^\s*\d{1,2}\s*$/', $name) === 1;
    }

    public static function isMechanicSheet(string $name): bool
    {
        return strtolower(trim($name)) === 'mekanik';
    }

    /**
     * @return array<string, array<int, array<int, string|null>>> nama sheet => baris => kolom => teks
     */
    public function read(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        if (! $reader instanceof Xlsx) {
            throw new \RuntimeException('File tidak dapat dibaca sebagai .xlsx');
        }

        $reader->setReadDataOnly(true);
        $names = $reader->listWorksheetNames($path);
        $wanted = array_values(array_filter($names, fn (string $n): bool => self::isDateSheet($n) || self::isMechanicSheet($n)));

        $reader->setLoadSheetsOnly($wanted);
        $reader->setReadFilter(new class implements IReadFilter
        {
            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return strcmp($columnAddress, WorkbookReader::MAX_COLUMN) <= 0 && strlen($columnAddress) === 1;
            }
        });

        $spreadsheet = $reader->load($path);

        $result = [];
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $cells = [];
                foreach ($row->getCellIterator() as $cell) {
                    $value = $cell->getValue();
                    $cells[$cell->getColumn() === '' ? 0 : $this->columnIndex($cell->getColumn())] = $value === null ? null : (string) $value;
                }
                $rows[$row->getRowIndex()] = $cells;
            }
            $result[$sheet->getTitle()] = $rows;
        }

        // Lepaskan workbook setelah data disalin ke array, supaya memori tidak menumpuk
        // ketika beberapa import dibaca dalam satu proses (batas memori PHP 512 MB).
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $result;
    }

    private function columnIndex(string $letters): int
    {
        return Coordinate::columnIndexFromString($letters);
    }
}
