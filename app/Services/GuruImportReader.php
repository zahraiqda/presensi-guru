<?php

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;

/**
 * Membaca baris data guru/staf dari file CSV (.csv/.txt) maupun Excel (.xlsx)
 * tanpa memerlukan ekstensi PHP zip maupun pustaka eksternal tambahan.
 */
class GuruImportReader
{
    /**
     * Mengembalikan seluruh baris sebagai array indeks 0-based: [kolom0, kolom1, kolom2, ...].
     *
     * @return array<int, array<int, string>>
     */
    public function readRows(string $path, string $extension): array
    {
        $ext = strtolower($extension);

        if ($ext === 'xlsx') {
            return $this->readXlsx($path);
        }

        if (in_array($ext, ['csv', 'txt'], true)) {
            return $this->readCsv($path);
        }

        throw new RuntimeException('Format file tidak didukung. Gunakan file .csv atau .xlsx.');
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka file CSV.');
        }

        try {
            $sampleLine = fgets($handle);
            if ($sampleLine === false) {
                return [];
            }

            // Deteksi delimiter (koma atau titik koma) agar mendukung WPS/Excel versi Indonesia
            $delimiter = (substr_count($sampleLine, ';') > substr_count($sampleLine, ',')) ? ';' : ',';
            rewind($handle);

            $rows = [];
            $isFirst = true;
            while (($data = fgetcsv($handle, 2000, $delimiter)) !== false) {
                if ($isFirst && isset($data[0])) {
                    // Hapus UTF-8 BOM jika ada di awal kolom pertama
                    $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]) ?? (string) $data[0];
                    $isFirst = false;
                }
                $rows[] = array_map(static fn ($v) => (string) $v, $data);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readXlsx(string $path): array
    {
        $entries = $this->extractZipEntries($path);

        $sheetPath = $this->resolveFirstWorksheetPath($entries);
        if ($sheetPath === null || ! isset($entries[$sheetPath])) {
            throw new RuntimeException('File Excel (.xlsx) tidak valid atau tidak memiliki lembar kerja.');
        }

        $sharedStrings = isset($entries['xl/sharedStrings.xml'])
            ? $this->parseSharedStrings($entries['xl/sharedStrings.xml'])
            : [];

        return $this->parseWorksheetRows($entries[$sheetPath], $sharedStrings);
    }

    /**
     * Mengekstrak entri dari arsip ZIP menggunakan Central Directory dan zlib.
     *
     * @return array<string, string>
     */
    private function extractZipEntries(string $path): array
    {
        $data = @file_get_contents($path);
        if ($data === false || strlen($data) < 22 || substr($data, 0, 2) !== 'PK') {
            throw new RuntimeException('File Excel (.xlsx) rusak atau bukan format XLSX yang valid.');
        }

        // Cari End of Central Directory (EOCD) signature: PK\x05\x06
        $eocdPos = strrpos($data, "\x50\x4b\x05\x06");
        if ($eocdPos === false || $eocdPos + 22 > strlen($data)) {
            throw new RuntimeException('Struktur arsip Excel (.xlsx) tidak dapat dibaca.');
        }

        $eocd = unpack('vtotalEntries/VcdSize/VcdOffset', substr($data, $eocdPos + 10, 10));
        if ($eocd === false) {
            throw new RuntimeException('Gagal membaca direktori arsip Excel (.xlsx).');
        }

        $entries = [];
        $offset = $eocd['cdOffset'];
        $cdEnd = $offset + $eocd['cdSize'];

        for ($i = 0; $i < $eocd['totalEntries'] && $offset + 46 <= $cdEnd && $offset + 46 <= strlen($data); $i++) {
            if (substr($data, $offset, 4) !== "\x50\x4b\x01\x02") {
                break;
            }

            $hdr = unpack(
                'vmethod/VmodTime/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/VlocalOffset',
                substr($data, $offset + 10, 36)
            );
            if ($hdr === false) {
                break;
            }

            $name = substr($data, $offset + 46, $hdr['nameLen']);
            $offset += 46 + $hdr['nameLen'] + $hdr['extraLen'] + $hdr['commentLen'];

            $localOffset = $hdr['localOffset'];
            if ($localOffset + 30 > strlen($data) || substr($data, $localOffset, 4) !== "\x50\x4b\x03\x04") {
                continue;
            }

            $local = unpack('vnameLen/vextraLen', substr($data, $localOffset + 26, 4));
            if ($local === false) {
                continue;
            }

            $payloadStart = $localOffset + 30 + $local['nameLen'] + $local['extraLen'];
            if ($payloadStart + $hdr['compSize'] > strlen($data)) {
                continue;
            }

            $compressed = substr($data, $payloadStart, $hdr['compSize']);
            $content = match ($hdr['method']) {
                0 => $compressed,
                8 => @gzinflate($compressed),
                default => false,
            };

            if ($content !== false) {
                $entries[str_replace('\\', '/', $name)] = $content;
            }
        }

        return $entries;
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function resolveFirstWorksheetPath(array $entries): ?string
    {
        if (isset($entries['xl/workbook.xml'], $entries['xl/_rels/workbook.xml.rels'])) {
            $wb = $this->loadXml($entries['xl/workbook.xml']);
            $rels = $this->loadXml($entries['xl/_rels/workbook.xml.rels']);

            if ($wb !== null && $rels !== null) {
                $relMap = [];
                foreach ($rels->Relationship as $rel) {
                    $id = (string) ($rel['Id'] ?? '');
                    $target = ltrim((string) ($rel['Target'] ?? ''), '/');
                    if ($id !== '' && $target !== '') {
                        $relMap[$id] = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                    }
                }

                $sheets = $wb->xpath('//*[local-name()="sheet"]');
                if (is_array($sheets) && isset($sheets[0])) {
                    $attrs = $sheets[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $rid = (string) ($attrs['id'] ?? '');
                    if ($rid !== '' && isset($relMap[$rid])) {
                        return $relMap[$rid];
                    }
                }
            }
        }

        foreach (array_keys($entries) as $name) {
            if (preg_match('#^xl/worksheets/sheet\d*\.xml$#', $name) === 1) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function parseSharedStrings(string $xmlString): array
    {
        $xml = $this->loadXml($xmlString);
        if ($xml === null) {
            return [];
        }

        $strings = [];
        $items = $xml->xpath('//*[local-name()="si"]') ?: [];
        foreach ($items as $si) {
            $textNodes = $si->xpath('.//*[local-name()="t"]') ?: [];
            $text = '';
            foreach ($textNodes as $t) {
                $text .= (string) $t;
            }
            $strings[] = $text;
        }

        return $strings;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @return array<int, array<int, string>>
     */
    private function parseWorksheetRows(string $xmlString, array $sharedStrings): array
    {
        $xml = $this->loadXml($xmlString);
        if ($xml === null) {
            throw new RuntimeException('Isi worksheet Excel (.xlsx) tidak dapat diurai.');
        }

        $rows = [];
        $rowNodes = $xml->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [];

        foreach ($rowNodes as $rowNode) {
            $row = [];
            $maxCol = -1;
            $nextSequentialCol = 0;

            foreach ($rowNode->children() as $cell) {
                if ($cell->getName() !== 'c') {
                    continue;
                }

                $ref = (string) ($cell['r'] ?? '');
                $colIdx = $ref !== '' ? $this->columnIndexFromRef($ref) : $nextSequentialCol;
                $nextSequentialCol = $colIdx + 1;
                $maxCol = max($maxCol, $colIdx);

                $row[$colIdx] = $this->extractCellValue($cell, $sharedStrings);
            }

            if ($maxCol >= 0) {
                $normalized = [];
                for ($c = 0; $c <= $maxCol; $c++) {
                    $normalized[] = $row[$c] ?? '';
                }
                $rows[] = $normalized;
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private function extractCellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        $type = (string) ($cell['t'] ?? '');

        if ($type === 's') {
            $idx = (int) ((string) ($cell->v ?? 0));

            return $sharedStrings[$idx] ?? '';
        }

        if ($type === 'inlineStr') {
            $tNodes = $cell->xpath('.//*[local-name()="t"]') ?: [];
            $text = '';
            foreach ($tNodes as $t) {
                $text .= (string) $t;
            }

            return $text;
        }

        $raw = (string) ($cell->v ?? '');

        // Tangani angka NIK yang tersimpan dalam notasi ilmiah Excel (mis. 3.3290101019E+15)
        if ($type === '' && preg_match('/^\d+(\.\d+)?[eE][+-]?\d+$/', $raw) === 1) {
            return number_format((float) $raw, 0, '', '');
        }

        return $raw;
    }

    private function columnIndexFromRef(string $ref): int
    {
        if (preg_match('/^([A-Za-z]+)/', $ref, $matches) !== 1) {
            return 0;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    private function loadXml(string $xmlString): ?SimpleXMLElement
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlString, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return $xml instanceof SimpleXMLElement ? $xml : null;
    }
}
