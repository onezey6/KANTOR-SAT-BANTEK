<?php

declare(strict_types=1);

namespace App\Services\Import;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class TabularFileParser
{
    /**
     * Parse CSV, XLSX, or DOCX (Word tables) into normalized headers + rows.
     *
     * @return array{headers: list<string>, rows: list<array<string, string>>, file_type: string}
     */
    public function parse(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        if ($path === false) {
            throw new RuntimeException('File unggahan tidak dapat dibaca.');
        }

        $rawMatrix = match ($ext) {
            'csv', 'txt' => $this->parseCsv($path),
            'xlsx' => $this->parseXlsx($path),
            'docx' => $this->parseDocx($path),
            default => throw new RuntimeException('Format tidak didukung. Gunakan file .xlsx, .csv, atau .docx.'),
        };

        $rawMatrix = $this->trimEmptyRows($rawMatrix);

        if (count($rawMatrix) < 2) {
            throw new RuntimeException('File harus berisi minimal 1 baris judul kolom (header) dan 1 baris data.');
        }

        $headerRow = array_shift($rawMatrix);
        $headers = $this->normalizeHeaders($headerRow);
        $colCount = count($headers);

        $rows = [];
        foreach ($rawMatrix as $row) {
            $assoc = [];
            $hasValue = false;
            for ($i = 0; $i < $colCount; $i++) {
                $val = trim((string) ($row[$i] ?? ''));
                if ($val !== '') {
                    $hasValue = true;
                }
                $assoc[$headers[$i]] = $val;
            }
            if ($hasValue) {
                $rows[] = $assoc;
            }
        }

        if (count($rows) === 0) {
            throw new RuntimeException('Tidak ditemukan baris data yang terisi di dalam file.');
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
            'file_type' => $ext,
        ];
    }

    /**
     * @return list<list<string>>
     */
    private function parseCsv(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('Gagal membaca isi file CSV.');
        }

        // Strip UTF-8 BOM
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $firstLine = $lines[0] ?? '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $matrix = [];
        $handle = fopen('php://memory', 'r+');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka stream CSV.');
        }
        fwrite($handle, $content);
        rewind($handle);

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $matrix[] = array_map(fn ($v) => trim((string) $v), $data);
        }
        fclose($handle);

        return $matrix;
    }

    /**
     * @return list<list<string>>
     */
    private function parseXlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File Excel (.xlsx) tidak valid atau rusak.');
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sst = @simplexml_load_string($sharedXml);
            if ($sst instanceof SimpleXMLElement) {
                foreach ($sst->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Sheet utama (sheet1.xml) tidak ditemukan di dalam file .xlsx.');
        }

        $xml = @simplexml_load_string($sheetXml);
        if (! $xml instanceof SimpleXMLElement) {
            throw new RuntimeException('Gagal mem-parsing XML lembar kerja Excel.');
        }

        $matrix = [];
        $maxCol = 0;

        if (isset($xml->sheetData->row)) {
            foreach ($xml->sheetData->row as $rowNode) {
                $rowCells = [];
                foreach ($rowNode->c as $cell) {
                    $ref = (string) $cell['r'];
                    $colIndex = $this->columnLettersToIndex($ref);
                    $maxCol = max($maxCol, $colIndex + 1);

                    $type = (string) $cell['t'];
                    $value = '';
                    if ($type === 's') {
                        $idx = (int) $cell->v;
                        $value = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = (string) ($cell->is->t ?? '');
                    } else {
                        $value = (string) ($cell->v ?? '');
                    }

                    $rowCells[$colIndex] = trim($value);
                }

                if ($rowCells !== []) {
                    $filled = [];
                    for ($i = 0; $i < $maxCol; $i++) {
                        $filled[] = $rowCells[$i] ?? '';
                    }
                    $matrix[] = $filled;
                }
            }
        }

        return $matrix;
    }

    /**
     * Extract rows from tables inside a Word (.docx) file.
     *
     * @return list<list<string>>
     */
    private function parseDocx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File Word (.docx) tidak valid atau rusak.');
        }

        $docXml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($docXml === false) {
            throw new RuntimeException('Dokumen utama (word/document.xml) tidak ditemukan di dalam file .docx.');
        }

        $xml = @simplexml_load_string($docXml);
        if (! $xml instanceof SimpleXMLElement) {
            throw new RuntimeException('Gagal membaca XML dokumen Word.');
        }

        $xml->registerXPathNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $tables = $xml->xpath('//w:tbl');

        if (! is_array($tables) || count($tables) === 0) {
            throw new RuntimeException('Tidak ditemukan tabel di dalam file Word (.docx). Pastikan data disusun dalam tabel Word.');
        }

        $matrix = [];
        // Read the first table cleanly
        $rows = $tables[0]->xpath('.//w:tr') ?: [];
        foreach ($rows as $tr) {
            $cells = $tr->xpath('./w:tc') ?: [];
            $rowValues = [];
            foreach ($cells as $tc) {
                $texts = $tc->xpath('.//w:t') ?: [];
                $cellText = implode('', array_map(fn ($t) => (string) $t, $texts));
                $rowValues[] = trim($cellText);
            }
            if ($rowValues !== []) {
                $matrix[] = $rowValues;
            }
        }

        return $matrix;
    }

    private function columnLettersToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($cellRef)) ?? 'A';
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    /**
     * @param  list<list<string>>  $matrix
     * @return list<list<string>>
     */
    private function trimEmptyRows(array $matrix): array
    {
        return array_values(array_filter($matrix, function (array $row): bool {
            foreach ($row as $cell) {
                if (trim($cell) !== '') {
                    return true;
                }
            }

            return false;
        }));
    }

    /**
     * @param  list<string>  $rawHeaders
     * @return list<string>
     */
    private function normalizeHeaders(array $rawHeaders): array
    {
        $used = [];
        $result = [];
        foreach ($rawHeaders as $idx => $h) {
            $label = trim($h);
            if ($label === '') {
                $label = 'Kolom '.($idx + 1);
            }
            $base = $label;
            $suffix = 2;
            while (in_array($label, $used, true)) {
                $label = $base.' ('.$suffix.')';
                $suffix++;
            }
            $used[] = $label;
            $result[] = $label;
        }

        return $result;
    }
}
