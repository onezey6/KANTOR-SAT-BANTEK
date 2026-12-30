<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\LearningModule;
use Illuminate\Support\Facades\Storage;
use SimpleXMLElement;
use ZipArchive;

class LearningModulePreviewService
{
    private const VIDEO_EXTENSIONS = ['mp4', 'webm', 'mov', 'm4v'];

    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];

    private const TEXT_EXTENSIONS = ['txt', 'log', 'json', 'xml', 'md', 'ini', 'inf', 'cpp', 'h', 'c', 'py', 'ipynb', 'htm', 'html', 'css', 'js', 'sql'];

    /**
     * Build inline preview metadata and extracted content for a learning module.
     *
     * @return array{mode: string, mime: string, sheets?: array<int, array{name: string, rows: array<int, array<int, string>>, truncated: bool}>, paragraphs?: array<int, string>, slides?: array<int, array{number: int, lines: array<int, string>}>, rows?: array<int, array<int, string>>, text?: string, truncated?: bool, entries?: array<int, array{name: string, size: int}>, note?: string}
     */
    public function buildPreview(LearningModule $module): array
    {
        $ext = strtolower($module->file_type);

        if ($ext === 'pdf') {
            return ['mode' => 'pdf', 'mime' => 'application/pdf'];
        }

        if (in_array($ext, self::VIDEO_EXTENSIONS, true)) {
            return ['mode' => 'video', 'mime' => $this->resolveMime($ext)];
        }

        if (in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            return ['mode' => 'image', 'mime' => $this->resolveMime($ext)];
        }

        if (! Storage::disk('local')->exists($module->file_path)) {
            return ['mode' => 'unsupported', 'mime' => 'application/octet-stream', 'note' => 'Berkas tidak ditemukan di penyimpanan.'];
        }

        $fullPath = Storage::disk('local')->path($module->file_path);

        if ($ext === 'xlsx') {
            return $this->extractXlsx($fullPath);
        }

        if ($ext === 'xls') {
            return $this->extractXls($fullPath);
        }

        if ($ext === 'docx') {
            return $this->extractDocx($fullPath);
        }

        if ($ext === 'doc') {
            return $this->extractDoc($fullPath);
        }

        if ($ext === 'pptx') {
            return $this->extractPptx($fullPath);
        }

        if ($ext === 'ppt') {
            return $this->extractPpt($fullPath);
        }

        if ($ext === 'csv') {
            return $this->extractCsv($fullPath);
        }

        if (in_array($ext, self::TEXT_EXTENSIONS, true)) {
            return $this->extractText($fullPath);
        }

        if ($ext === 'zip') {
            return $this->extractZipIndex($fullPath);
        }

        return ['mode' => 'unsupported', 'mime' => 'application/octet-stream'];
    }

    public function canStreamInline(LearningModule $module): bool
    {
        $ext = strtolower($module->file_type);

        return $ext === 'pdf'
            || in_array($ext, self::VIDEO_EXTENSIONS, true)
            || in_array($ext, self::IMAGE_EXTENSIONS, true);
    }

    public function resolveMime(string $ext): string
    {
        return match (strtolower($ext)) {
            'pdf' => 'application/pdf',
            'mp4', 'm4v' => 'video/mp4',
            'webm' => 'video/webm',
            'mov' => 'video/quicktime',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'bmp' => 'image/bmp',
            default => 'application/octet-stream',
        };
    }

    /**
     * @return array{mode: string, mime: string, sheets?: array<int, array{name: string, rows: array<int, array<int, string>>, truncated: bool}>, note?: string}
     */
    private function extractXlsx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            return ['mode' => 'unsupported', 'mime' => 'application/octet-stream', 'note' => 'Ekstensi ZipArchive tidak aktif.'];
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return ['mode' => 'unsupported', 'mime' => 'application/octet-stream', 'note' => 'Gagal membuka berkas XLSX.'];
        }

        try {
            $sharedStrings = $this->readXlsxSharedStrings($zip);
            $sheetNames = $this->readXlsxSheetNames($zip);
            $sheetFiles = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (is_string($name) && preg_match('#^xl/worksheets/sheet(\d+)\.xml$#i', $name, $m)) {
                    $sheetFiles[(int) $m[1]] = $name;
                }
            }
            ksort($sheetFiles);

            $sheets = [];
            foreach (array_slice($sheetFiles, 0, 6, true) as $idx => $entryName) {
                $xmlStr = $zip->getFromName($entryName);
                if (! is_string($xmlStr)) {
                    continue;
                }

                $xml = @simplexml_load_string($xmlStr);
                if (! $xml instanceof SimpleXMLElement) {
                    continue;
                }

                [$rows, $truncated] = $this->parseXlsxSheetRows($xml, $sharedStrings);
                $sheets[] = [
                    'name' => $sheetNames[$idx - 1] ?? "Sheet {$idx}",
                    'rows' => $rows,
                    'truncated' => $truncated,
                ];
            }

            if ($sheets === []) {
                return ['mode' => 'unsupported', 'mime' => 'application/octet-stream', 'note' => 'Sheet Excel kosong atau tidak dapat dibaca.'];
            }

            return [
                'mode' => 'xlsx',
                'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'sheets' => $sheets,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array<int, string>
     */
    private function readXlsxSharedStrings(ZipArchive $zip): array
    {
        $xmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if (! is_string($xmlStr)) {
            return [];
        }

        $xml = @simplexml_load_string($xmlStr);
        if (! $xml instanceof SimpleXMLElement) {
            return [];
        }

        $strings = [];
        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } else {
                $buf = '';
                foreach ($si->r as $run) {
                    $buf .= (string) $run->t;
                }
                $strings[] = $buf;
            }
        }

        return $strings;
    }

    /**
     * @return array<int, string>
     */
    private function readXlsxSheetNames(ZipArchive $zip): array
    {
        $xmlStr = $zip->getFromName('xl/workbook.xml');
        if (! is_string($xmlStr)) {
            return [];
        }

        $xml = @simplexml_load_string($xmlStr);
        if (! $xml instanceof SimpleXMLElement) {
            return [];
        }

        $names = [];
        if (isset($xml->sheets->sheet)) {
            foreach ($xml->sheets->sheet as $sheet) {
                $names[] = (string) ($sheet['name'] ?? 'Sheet');
            }
        }

        return $names;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @return array{0: array<int, array<int, string>>, 1: bool}
     */
    private function parseXlsxSheetRows(SimpleXMLElement $xml, array $sharedStrings): array
    {
        $rows = [];
        $truncated = false;
        $maxRows = 200;
        $maxCols = 25;

        if (! isset($xml->sheetData->row)) {
            return [[], false];
        }

        foreach ($xml->sheetData->row as $rowEl) {
            if (count($rows) >= $maxRows) {
                $truncated = true;
                break;
            }

            $rowCells = [];
            $highestCol = 0;

            foreach ($rowEl->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIdx = $this->columnLettersToIndex($ref);
                if ($colIdx >= $maxCols) {
                    continue;
                }

                $type = (string) ($cell['t'] ?? '');
                $val = '';

                if ($type === 's') {
                    $strIdx = (int) ($cell->v ?? -1);
                    $val = $sharedStrings[$strIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }

                $rowCells[$colIdx] = $val;
                if ($colIdx > $highestCol) {
                    $highestCol = $colIdx;
                }
            }

            if ($rowCells === []) {
                continue;
            }

            $denseRow = [];
            for ($c = 0; $c <= $highestCol; $c++) {
                $denseRow[] = $rowCells[$c] ?? '';
            }
            $rows[] = $denseRow;
        }

        $colWidth = 0;
        foreach ($rows as $r) {
            if (count($r) > $colWidth) {
                $colWidth = count($r);
            }
        }
        foreach ($rows as $i => $r) {
            $rows[$i] = array_pad($r, $colWidth, '');
        }

        return [$rows, $truncated];
    }

    private function columnLettersToIndex(string $cellRef): int
    {
        if (! preg_match('/^([A-Z]+)/i', $cellRef, $m)) {
            return 0;
        }

        $letters = strtoupper($m[1]);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    /**
     * @return array{mode: string, mime: string, paragraphs?: array<int, string>, truncated?: bool, note?: string}
     */
    private function extractDocx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            return ['mode' => 'unsupported', 'mime' => 'application/octet-stream'];
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return ['mode' => 'unsupported', 'mime' => 'application/octet-stream'];
        }

        try {
            $xmlStr = $zip->getFromName('word/document.xml');
            if (! is_string($xmlStr)) {
                return ['mode' => 'unsupported', 'mime' => 'application/octet-stream'];
            }

            $xml = @simplexml_load_string($xmlStr);
            if (! $xml instanceof SimpleXMLElement) {
                return ['mode' => 'unsupported', 'mime' => 'application/octet-stream'];
            }

            $xml->registerXPathNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
            $pNodes = $xml->xpath('//w:body//w:p') ?: [];

            $paragraphs = [];
            $truncated = false;
            foreach ($pNodes as $p) {
                $tNodes = $p->xpath('.//w:t') ?: [];
                $text = '';
                foreach ($tNodes as $t) {
                    $text .= (string) $t;
                }
                $text = trim($text);
                if ($text === '') {
                    continue;
                }
                $paragraphs[] = $text;
                if (count($paragraphs) >= 350) {
                    $truncated = true;
                    break;
                }
            }

            return [
                'mode' => 'docx',
                'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'paragraphs' => $paragraphs,
                'truncated' => $truncated,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array{mode: string, mime: string, slides?: array<int, array{number: int, lines: array<int, string>}>, truncated?: bool}
     */
    private function extractPptx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            return ['mode' => 'unsupported', 'mime' => 'application/octet-stream'];
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return ['mode' => 'unsupported', 'mime' => 'application/octet-stream'];
        }

        try {
            $slideEntries = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (is_string($name) && preg_match('#^ppt/slides/slide(\d+)\.xml$#i', $name, $m)) {
                    $slideEntries[(int) $m[1]] = $name;
                }
            }
            ksort($slideEntries);

            $slides = [];
            $truncated = count($slideEntries) > 60;
            foreach (array_slice($slideEntries, 0, 60, true) as $slideNum => $entryName) {
                $xmlStr = $zip->getFromName($entryName);
                if (! is_string($xmlStr)) {
                    continue;
                }

                $xml = @simplexml_load_string($xmlStr);
                if (! $xml instanceof SimpleXMLElement) {
                    continue;
                }

                $xml->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
                $pNodes = $xml->xpath('//a:p') ?: [];
                $lines = [];
                foreach ($pNodes as $p) {
                    $tNodes = $p->xpath('.//a:t') ?: [];
                    $line = '';
                    foreach ($tNodes as $t) {
                        $line .= (string) $t;
                    }
                    $line = trim($line);
                    if ($line !== '') {
                        $lines[] = $line;
                    }
                }

                $slides[] = [
                    'number' => $slideNum,
                    'lines' => $lines,
                ];
            }

            return [
                'mode' => 'pptx',
                'mime' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'slides' => $slides,
                'truncated' => $truncated,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array{mode: string, mime: string, rows: array<int, array<int, string>>, truncated: bool}
     */
    private function extractCsv(string $path): array
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return ['mode' => 'csv', 'mime' => 'text/csv', 'rows' => [], 'truncated' => false];
        }

        $firstLine = fgets($handle) ?: '';
        rewind($handle);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $rows = [];
        $truncated = false;
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($rows) >= 200) {
                $truncated = true;
                break;
            }
            $rows[] = array_map(fn ($v): string => (string) ($v ?? ''), $data);
        }
        fclose($handle);

        return [
            'mode' => 'csv',
            'mime' => 'text/csv',
            'rows' => $rows,
            'truncated' => $truncated,
        ];
    }

    /**
     * @return array{mode: string, mime: string, text: string, truncated: bool}
     */
    private function extractText(string $path): array
    {
        $limit = 131072;
        $size = (int) (@filesize($path) ?: 0);
        $content = @file_get_contents($path, false, null, 0, $limit);
        if (! is_string($content)) {
            $content = '';
        }

        $clean = mb_convert_encoding($content, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');

        return [
            'mode' => 'text',
            'mime' => 'text/plain',
            'text' => $clean,
            'truncated' => $size > $limit,
        ];
    }

    /**
     * @return array{mode: string, mime: string, entries: array<int, array{name: string, size: int}>, truncated: bool}
     */
    private function extractZipIndex(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            return ['mode' => 'zip', 'mime' => 'application/zip', 'entries' => [], 'truncated' => false];
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return ['mode' => 'zip', 'mime' => 'application/zip', 'entries' => [], 'truncated' => false];
        }

        try {
            $entries = [];
            $total = $zip->numFiles;
            $limit = min($total, 150);
            for ($i = 0; $i < $limit; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }
                $entries[] = [
                    'name' => (string) ($stat['name'] ?? ''),
                    'size' => (int) ($stat['size'] ?? 0),
                ];
            }

            return [
                'mode' => 'zip',
                'mime' => 'application/zip',
                'entries' => $entries,
                'truncated' => $total > $limit,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * Extract readable paragraphs from legacy Word (.doc), RTF, or HTML-disguised .doc files.
     *
     * @return array{mode: string, mime: string, paragraphs?: array<int, string>, truncated?: bool}
     */
    private function extractDoc(string $path): array
    {
        $raw = @file_get_contents($path, false, null, 0, 4194304);
        if (! is_string($raw) || $raw === '') {
            return ['mode' => 'unsupported', 'mime' => 'application/msword'];
        }

        if (str_starts_with($raw, "PK\x03\x04")) {
            return $this->extractDocx($path);
        }

        $trimmed = ltrim($raw);
        $paragraphs = [];
        $truncated = false;

        if (str_starts_with($trimmed, '{\\rtf')) {
            [$paragraphs, $truncated] = $this->extractRtfParagraphs($raw);
        } elseif (preg_match('/^(?:<!doctype\s+html|<html\b|<head\b|<meta\b|<body\b|<\?xml\b)/i', $trimmed) === 1) {
            [$paragraphs, $truncated] = $this->extractHtmlParagraphs($raw);
        } else {
            $stream = $this->readOleStream($raw, 'WordDocument');
            $target = $stream !== '' ? $stream : $raw;

            if ($stream !== '' && strlen($stream) >= 32) {
                $ident = unpack('v', substr($stream, 0, 2))[1] ?? 0;
                $fcMin = unpack('V', substr($stream, 24, 4))[1] ?? 0;
                $fcMac = unpack('V', substr($stream, 28, 4))[1] ?? 0;

                if ($ident === 0xA5EC && $fcMac > $fcMin && $fcMac <= strlen($stream)) {
                    $textSlice = substr($stream, $fcMin, $fcMac - $fcMin);
                    [$paragraphs, $truncated] = $this->extractBinaryTextParagraphs($textSlice);
                }
            }

            if ($paragraphs === []) {
                [$paragraphs, $truncated] = $this->extractBinaryTextParagraphs($target);
            }
        }

        if ($paragraphs === []) {
            return ['mode' => 'unsupported', 'mime' => 'application/msword'];
        }

        return [
            'mode' => 'docx',
            'mime' => 'application/msword',
            'paragraphs' => $paragraphs,
            'truncated' => $truncated,
        ];
    }

    /**
     * Extract slide text from legacy PowerPoint (.ppt) binary files.
     *
     * @return array{mode: string, mime: string, slides?: array<int, array{number: int, lines: array<int, string>}>, truncated?: bool}
     */
    private function extractPpt(string $path): array
    {
        $raw = @file_get_contents($path, false, null, 0, 6291456);
        if (! is_string($raw) || $raw === '') {
            return ['mode' => 'unsupported', 'mime' => 'application/vnd.ms-powerpoint'];
        }

        if (str_starts_with($raw, "PK\x03\x04")) {
            return $this->extractPptx($path);
        }

        $stream = $this->readOleStream($raw, 'PowerPoint Document');
        $target = $stream !== '' ? $stream : $raw;

        $slides = [];
        $currentLines = [];
        $len = strlen($target);

        for ($i = 0; $i + 8 <= $len; $i++) {
            $recType = ord($target[$i + 2]) | (ord($target[$i + 3]) << 8);

            // 0x03EE = Slide container atom boundary; flush non-empty accumulated lines as a slide.
            if ($recType === 0x03EE && $currentLines !== []) {
                $slides[] = [
                    'number' => count($slides) + 1,
                    'lines' => array_values(array_unique($currentLines)),
                ];
                $currentLines = [];
                if (count($slides) >= 60) {
                    break;
                }

                continue;
            }

            if ($recType !== 0x0FA0 && $recType !== 0x0FA8) {
                continue;
            }

            $recLen = unpack('V', substr($target, $i + 4, 4))[1] ?? 0;
            if ($recLen <= 0 || $recLen > 65536 || $i + 8 + $recLen > $len) {
                continue;
            }

            $payload = substr($target, $i + 8, $recLen);
            $decoded = $recType === 0x0FA0
                ? @mb_convert_encoding($payload, 'UTF-8', 'UTF-16LE')
                : @mb_convert_encoding($payload, 'UTF-8', 'Windows-1252');

            if (is_string($decoded)) {
                foreach (preg_split('/[\r\n\x0B]+/', $decoded) ?: [] as $line) {
                    $line = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $line));
                    if ($line !== '') {
                        $currentLines[] = $line;
                    }
                }
            }

            $i += 7 + $recLen;
        }

        if ($currentLines !== [] && count($slides) < 60) {
            $slides[] = [
                'number' => count($slides) + 1,
                'lines' => array_values(array_unique($currentLines)),
            ];
        }

        if ($slides === []) {
            [$fallbackLines] = $this->extractBinaryTextParagraphs($target);
            if ($fallbackLines !== []) {
                $slides[] = ['number' => 1, 'lines' => $fallbackLines];
            }
        }

        if ($slides === []) {
            return ['mode' => 'unsupported', 'mime' => 'application/vnd.ms-powerpoint'];
        }

        return [
            'mode' => 'pptx',
            'mime' => 'application/vnd.ms-powerpoint',
            'slides' => $slides,
            'truncated' => count($slides) >= 60,
        ];
    }

    /**
     * Extract readable text lines from legacy Excel (.xls) or HTML-disguised .xls files.
     *
     * @return array{mode: string, mime: string, paragraphs?: array<int, string>, truncated?: bool}
     */
    private function extractXls(string $path): array
    {
        $raw = @file_get_contents($path, false, null, 0, 4194304);
        if (! is_string($raw) || $raw === '') {
            return ['mode' => 'unsupported', 'mime' => 'application/vnd.ms-excel'];
        }

        if (str_starts_with($raw, "PK\x03\x04")) {
            return $this->extractXlsx($path);
        }

        $trimmed = ltrim($raw);
        if (preg_match('/^(?:<!doctype\s+html|<html\b|<table\b|<\?xml\b)/i', $trimmed) === 1) {
            [$paragraphs, $truncated] = $this->extractHtmlParagraphs($raw);
        } else {
            $stream = $this->readOleStream($raw, 'Workbook');
            if ($stream === '') {
                $stream = $this->readOleStream($raw, 'Book');
            }
            [$paragraphs, $truncated] = $this->extractBinaryTextParagraphs($stream !== '' ? $stream : $raw);
        }

        if ($paragraphs === []) {
            return ['mode' => 'unsupported', 'mime' => 'application/vnd.ms-excel'];
        }

        return [
            'mode' => 'docx',
            'mime' => 'application/vnd.ms-excel',
            'paragraphs' => $paragraphs,
            'truncated' => $truncated,
        ];
    }

    /**
     * Read a named stream from an OLE2 Compound File Binary container.
     */
    private function readOleStream(string $binary, string $streamName): string
    {
        if (strlen($binary) < 512 || ! str_starts_with($binary, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
            return '';
        }

        $sectorShift = unpack('v', substr($binary, 30, 2))[1] ?? 9;
        $sectorSize = 1 << $sectorShift;
        if ($sectorSize < 64 || $sectorSize > 4096) {
            return '';
        }

        $firstDirSector = unpack('V', substr($binary, 48, 4))[1] ?? 0;

        $fatSectors = [];
        for ($i = 0; $i < 109; $i++) {
            $sid = unpack('V', substr($binary, 76 + ($i * 4), 4))[1] ?? 0xFFFFFFFF;
            if ($sid !== 0xFFFFFFFF && $sid !== 0xFFFFFFFE) {
                $fatSectors[] = $sid;
            }
        }

        $fatData = '';
        foreach ($fatSectors as $sid) {
            $offset = ($sid + 1) * $sectorSize;
            if ($offset + $sectorSize <= strlen($binary)) {
                $fatData .= substr($binary, $offset, $sectorSize);
            }
        }

        if ($fatData === '') {
            return '';
        }

        $fat = array_values(unpack('V*', $fatData) ?: []);

        $readChain = function (int $startSid, int $maxBytes = 4194304) use ($binary, $sectorSize, $fat): string {
            $out = '';
            $sid = $startSid;
            $visited = 0;
            while ($sid >= 0 && $sid < 0xFFFFFFFA && $visited < 8192 && strlen($out) < $maxBytes) {
                $offset = ($sid + 1) * $sectorSize;
                if ($offset + $sectorSize > strlen($binary)) {
                    break;
                }
                $out .= substr($binary, $offset, $sectorSize);
                $sid = $fat[$sid] ?? 0xFFFFFFFF;
                $visited++;
            }

            return $out;
        };

        $dirStream = $readChain($firstDirSector, 524288);
        $dirLen = strlen($dirStream);

        for ($off = 0; $off + 128 <= $dirLen; $off += 128) {
            $entry = substr($dirStream, $off, 128);
            $nameLen = unpack('v', substr($entry, 64, 2))[1] ?? 0;
            if ($nameLen < 2 || $nameLen > 64) {
                continue;
            }

            $rawName = substr($entry, 0, $nameLen - 2);
            $name = @mb_convert_encoding($rawName, 'UTF-8', 'UTF-16LE');
            if ($name !== $streamName) {
                continue;
            }

            $startSector = unpack('V', substr($entry, 116, 4))[1] ?? 0xFFFFFFFF;
            $streamSize = unpack('V', substr($entry, 120, 4))[1] ?? 0;
            if ($streamSize <= 0) {
                return '';
            }

            $data = $readChain($startSector, min($streamSize + $sectorSize, 4194304));

            return substr($data, 0, $streamSize);
        }

        return '';
    }

    /**
     * @return array{0: array<int, string>, 1: bool}
     */
    private function extractRtfParagraphs(string $raw): array
    {
        $text = preg_replace('/\{\\\\(?:fonttbl|colortbl|stylesheet|info|pict|object|header|footer|footnote)[^{}]*(?:\{[^{}]*\}[^{}]*)*\}/is', ' ', $raw) ?? $raw;
        $text = str_replace(["\\par\r\n", "\\par\n", '\\par ', '\\par', '\\line '], "\n", $text);
        $text = str_replace(['\\tab ', '\\tab'], "\t", $text);
        $text = preg_replace_callback("/\\\\'([0-9a-fA-F]{2})/", fn (array $m): string => chr((int) hexdec($m[1])), $text) ?? $text;
        $text = preg_replace('/\\\\[a-zA-Z]+-?\d*\s?/', '', $text) ?? $text;
        $text = str_replace(['{', '}'], '', $text);
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8, Windows-1252, ISO-8859-1');

        return $this->splitParagraphLines($text);
    }

    /**
     * @return array{0: array<int, string>, 1: bool}
     */
    private function extractHtmlParagraphs(string $raw): array
    {
        $clean = preg_replace('/<(?:script|style|xml)[^>]*>.*?<\/(?:script|style|xml)>/is', ' ', $raw) ?? $raw;
        $clean = preg_replace('/<\/(?:p|div|tr|li|h[1-6]|br\s*\/?)>/i', "\n", $clean) ?? $clean;
        $clean = strip_tags($clean);
        $clean = html_entity_decode($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return $this->splitParagraphLines($clean);
    }

    /**
     * Extract clean UTF-16LE and ASCII text runs from a binary Office stream.
     *
     * @return array{0: array<int, string>, 1: bool}
     */
    private function extractBinaryTextParagraphs(string $binary): array
    {
        $chunks = [];

        if (preg_match_all('/(?:[\x20-\x7E\r\n\t]\x00){4,}/', $binary, $utf16Matches)) {
            foreach ($utf16Matches[0] as $match) {
                $decoded = @mb_convert_encoding($match, 'UTF-8', 'UTF-16LE');
                if (is_string($decoded) && trim($decoded) !== '') {
                    $chunks[] = $decoded;
                }
            }
        }

        $stripped = preg_replace('/(?:[\x20-\x7E\r\n\t]\x00){4,}/', "\n", $binary) ?? $binary;
        if (preg_match_all('/[\x20-\x7E\r\n\t]{6,}/', $stripped, $asciiMatches)) {
            foreach ($asciiMatches[0] as $match) {
                if (trim($match) !== '') {
                    $chunks[] = $match;
                }
            }
        }

        $noisePattern = '/^(?:Root Entry|WordDocument|1Table|0Table|SummaryInformation|DocumentSummaryInformation|CompObj|MsoDataStore|Microsoft (?:Office )?Word|Normal\.dotm?|Times New Roman|Calibri|Cambria|Arial|Tahoma|Verdana|Symbol|Wingdings|bjbj)$/i';
        $paragraphs = [];
        $seen = [];
        $truncated = false;

        foreach ($chunks as $chunk) {
            foreach (preg_split('/[\r\n\x0B\x0C]+/', $chunk) ?: [] as $line) {
                $line = trim((string) preg_replace('/\s+/', ' ', $line));
                if (mb_strlen($line) < 3 || preg_match($noisePattern, $line) === 1) {
                    continue;
                }
                if (! preg_match('/[A-Za-z0-9]/', $line)) {
                    continue;
                }
                $key = mb_strtolower($line);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $paragraphs[] = $line;

                if (count($paragraphs) >= 350) {
                    $truncated = true;
                    break 2;
                }
            }
        }

        return [$paragraphs, $truncated];
    }

    /**
     * @return array{0: array<int, string>, 1: bool}
     */
    private function splitParagraphLines(string $text): array
    {
        $paragraphs = [];
        $truncated = false;

        foreach (preg_split('/\R+/', $text) ?: [] as $line) {
            $line = trim((string) preg_replace('/[ \t]+/', ' ', $line));
            if ($line === '') {
                continue;
            }
            $paragraphs[] = $line;
            if (count($paragraphs) >= 350) {
                $truncated = true;
                break;
            }
        }

        return [$paragraphs, $truncated];
    }
}
