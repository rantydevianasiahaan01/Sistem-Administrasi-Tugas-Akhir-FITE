<?php

declare(strict_types=1);

namespace App\Shared\Spreadsheet;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca .xlsx (sheet pertama) dan .csv tanpa paket tambahan.
 * Dipakai impor pengguna (FR-M00-03) dan impor timeline (FR-M01-03).
 * Google Sheets diimpor dengan mengunduhnya sebagai .xlsx/.csv (asumsi SRS FR-M01-03).
 *
 * Hasil: daftar baris; baris pertama dianggap header. Setiap baris berupa
 * ['row' => nomor baris di file (1-based), 'values' => [header => nilai string]].
 */
final class SpreadsheetReader
{
    /** @return list<array{row:int, values:array<string,string>}> */
    public function read(string $path, string $extension): array
    {
        $rows = match (strtolower($extension)) {
            'xlsx' => $this->readXlsx($path),
            'csv', 'txt' => $this->readCsv($path),
            default => throw new RuntimeException('Format file harus .xlsx atau .csv.'),
        };

        if ($rows === []) {
            return [];
        }

        $headerRowNumber = array_key_first($rows);
        $headers = array_map(fn ($h) => $this->normalizeHeader((string) $h), $rows[$headerRowNumber]);
        unset($rows[$headerRowNumber]);

        $result = [];
        foreach ($rows as $number => $cells) {
            $values = [];
            foreach ($headers as $i => $header) {
                if ($header === '') {
                    continue;
                }
                $values[$header] = trim((string) ($cells[$i] ?? ''));
            }
            if (implode('', $values) === '') {
                continue; // baris kosong diabaikan
            }
            $result[] = ['row' => $number, 'values' => $values];
        }

        return $result;
    }

    private function normalizeHeader(string $header): string
    {
        $h = strtolower(trim($header));
        $h = preg_replace('/[^a-z0-9]+/', '_', $h) ?? '';

        return trim($h, '_');
    }

    /** @return array<int, array<int, string>> nomor baris => sel */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('File tidak dapat dibaca.');
        }

        $first = (string) fgets($handle);
        rewind($handle);
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        $rows = [];
        $n = 0;
        while (($cells = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $n++;
            if ($n === 1 && isset($cells[0])) {
                $cells[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cells[0]) ?? ''; // BOM Excel
            }
            $rows[$n] = array_map(static fn ($c) => (string) $c, $cells);
        }
        fclose($handle);

        return $rows;
    }

    /** @return array<int, array<int, string>> */
    private function readXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File .xlsx rusak atau bukan file Excel.');
        }

        try {
            $shared = $this->sharedStrings($zip);
            $sheetPath = $this->firstSheetPath($zip);
            $xml = $zip->getFromName($sheetPath);
            if ($xml === false) {
                throw new RuntimeException('Sheet pertama tidak ditemukan di file .xlsx.');
            }
            $sheet = $this->loadXml($xml);

            $rows = [];
            foreach ($sheet->sheetData->row ?? [] as $row) {
                $rowNumber = (int) $row['r'];
                $cells = [];
                foreach ($row->c as $c) {
                    $index = $this->columnIndex((string) $c['r']);
                    $cells[$index] = $this->cellValue($c, $shared);
                }
                if ($cells !== []) {
                    $max = max(array_keys($cells));
                    $rows[$rowNumber] = array_replace(array_fill(0, $max + 1, ''), $cells);
                }
            }
            ksort($rows);

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /** @return list<string> */
    private function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }
        $strings = [];
        foreach ($this->loadXml($xml)->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } else {
                $text = '';
                foreach ($si->r as $run) {
                    $text .= (string) $run->t;
                }
                $strings[] = $text;
            }
        }

        return $strings;
    }

    private function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbook === false || $rels === false) {
            return 'xl/worksheets/sheet1.xml';
        }
        $wb = $this->loadXml($workbook);
        $sheet = $wb->sheets->sheet[0] ?? null;
        if ($sheet === null) {
            return 'xl/worksheets/sheet1.xml';
        }
        $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
        foreach ($this->loadXml($rels)->Relationship as $rel) {
            if ((string) $rel['Id'] === $rid) {
                $target = ltrim((string) $rel['Target'], '/');

                return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /** @param list<string> $shared */
    private function cellValue(SimpleXMLElement $c, array $shared): string
    {
        $type = (string) $c['t'];
        if ($type === 'inlineStr') {
            return (string) ($c->is->t ?? '');
        }
        $v = isset($c->v) ? (string) $c->v : '';
        if ($type === 's') {
            return $shared[(int) $v] ?? '';
        }
        if ($type === 'b') {
            return $v === '1' ? 'TRUE' : 'FALSE';
        }
        // Angka bulat yang tersimpan sebagai float (mis. "11.0") dirapikan.
        if (is_numeric($v) && (float) $v === floor((float) $v) && abs((float) $v) < 1e15) {
            return (string) (int) $v;
        }

        return $v;
    }

    private function columnIndex(string $ref): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($ref)) ?? 'A';
        $n = 0;
        foreach (str_split($letters) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }

    private function loadXml(string $xml): SimpleXMLElement
    {
        $el = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET);
        if ($el === false) {
            throw new RuntimeException('Isi file .xlsx tidak dapat dibaca.');
        }

        return $el;
    }
}
