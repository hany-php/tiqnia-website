<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

final class SpreadsheetFileReader
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    public const MAX_UNCOMPRESSED_BYTES = 25 * 1024 * 1024;

    public const MAX_ROWS = 10000;

    /**
     * @var list<string>
     */
    private const ALLOWED_EXTENSIONS = ['xlsx', 'csv'];

    public static function assertValidFile(UploadedFile $file, string $label = 'file'): void
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! $file->isValid()
            || $file->getSize() === false
            || $file->getSize() > self::MAX_BYTES
            || ! in_array($extension, self::ALLOWED_EXTENSIONS, true)
        ) {
            throw new InvalidArgumentException("Invalid {$label}. Only .xlsx or .csv up to 5 MB is accepted.");
        }
    }

    /**
     * Reads all raw rows from an uploaded .xlsx or .csv file.
     *
     * @return list<array<int, mixed>>
     */
    public static function readAllRows(UploadedFile $file): array
    {
        $path = $file->getRealPath();

        if ($path === false || ! is_file($path)) {
            return [];
        }

        $extension = strtolower((string) $file->getClientOriginalExtension());

        if ($extension === 'csv') {
            return self::readCsvRows($path);
        }

        self::assertXlsxSafeArchiveSize($path);

        $reader = new XlsxReader;
        $reader->setReadDataOnly(true);

        $spreadsheet = $reader->load($path);

        try {
            $sheet = $spreadsheet->getActiveSheet();

            if ($sheet->getHighestDataRow() > self::MAX_ROWS) {
                throw new InvalidArgumentException('Spreadsheet exceeds the maximum supported limit of '.self::MAX_ROWS.' rows.');
            }

            /** @var list<array<int, mixed>> $rows */
            $rows = array_values($sheet->toArray(null, true, true, false));

            return $rows;
        } finally {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }
    }

    public static function normalizeHeader(mixed $value): string
    {
        $text = (string) $value;
        // Remove UTF-8 BOM and non-breaking spaces.
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
        $text = str_replace("\xC2\xA0", ' ', $text);
        $text = trim($text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return mb_strtolower($text);
    }

    public static function streamXlsx(Spreadsheet $spreadsheet, string $fileName, int $columnCount): StreamedResponse
    {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);

        $lastColumn = Coordinate::stringFromColumnIndex(max(1, $columnCount));
        $headerRange = "A1:{$lastColumn}1";

        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE8EEF7');
        $sheet->getStyle($headerRange)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT)
            ->setVertical(Alignment::VERTICAL_CENTER);

        for ($col = 1; $col <= $columnCount; $col++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setAutoSize(true);
        }

        return response()->streamDownload(static function () use ($spreadsheet): void {
            try {
                (new XlsxWriter($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
            }
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return list<array<int, mixed>>
     */
    private static function readCsvRows(string $path): array
    {
        $raw = file_get_contents($path);

        if ($raw === false || trim($raw) === '') {
            return [];
        }

        // Strip UTF-8 BOM if present.
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }

        // Convert legacy Arabic Windows-1256 CSVs cleanly to UTF-8.
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1256');
        }

        $firstLine = strtok($raw, "\r\n");
        $delimiter = self::detectCsvDelimiter(is_string($firstLine) ? $firstLine : '');

        $tmpPath = tempnam(sys_get_temp_dir(), 'tiqnia_csv_');

        if ($tmpPath === false) {
            throw new InvalidArgumentException('Unable to read uploaded CSV file.');
        }

        try {
            file_put_contents($tmpPath, $raw);

            $reader = new Csv;
            $reader->setInputEncoding('UTF-8');
            $reader->setDelimiter($delimiter);
            $reader->setEnclosure('"');

            $spreadsheet = $reader->load($tmpPath);

            try {
                $sheet = $spreadsheet->getActiveSheet();

                if ($sheet->getHighestDataRow() > self::MAX_ROWS) {
                    throw new InvalidArgumentException('CSV file exceeds the maximum supported limit of '.self::MAX_ROWS.' rows.');
                }

                /** @var list<array<int, mixed>> $rows */
                $rows = array_values($sheet->toArray(null, true, true, false));

                return $rows;
            } finally {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
            }
        } finally {
            @unlink($tmpPath);
        }
    }

    private static function assertXlsxSafeArchiveSize(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('Unable to inspect uploaded .xlsx archive.');
        }

        try {
            $totalUncompressed = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index);
                if (is_array($stat)) {
                    $totalUncompressed += max(0, (int) $stat['size']);
                }

                if ($totalUncompressed > self::MAX_UNCOMPRESSED_BYTES) {
                    throw new InvalidArgumentException('Uploaded .xlsx file expands beyond safe size limits.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    private static function detectCsvDelimiter(string $headerLine): string
    {
        $candidates = [',', ';', "\t"];
        $bestDelimiter = ',';
        $bestCount = -1;

        foreach ($candidates as $candidate) {
            $count = substr_count($headerLine, $candidate);

            if ($count > $bestCount) {
                $bestCount = $count;
                $bestDelimiter = $candidate;
            }
        }

        return $bestDelimiter;
    }
}
