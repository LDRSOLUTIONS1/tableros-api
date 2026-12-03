<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;
use RuntimeException;
use SimpleXMLElement;
use Throwable;
use XMLReader;
use ZipArchive;

/**
 * Lee archivos .xlsx y .csv en bloques (streaming) usando XMLReader / fgetcsv
 * para procesar archivos de 500,000+ filas con consumo mínimo y constante de RAM.
 */
class SpreadsheetChunkStreamer
{
    public function canStreamXlsx(): bool
    {
        return class_exists(ZipArchive::class) && class_exists(XMLReader::class);
    }

    /**
     * Transmite bloques de filas normalizadas como Collection<int, array<string, mixed>>.
     * La llave de cada fila corresponde a su índice 0-based (fila Excel - 2) para conservar
     * el número exacto de fila en mensajes de error.
     *
     * @param  Closure(Collection<int, array<string, mixed>>, array<string, mixed>): void  $onChunk
     */
    public function streamXlsx(
        string $filePath,
        bool $readAllSheets,
        int $chunkSize,
        Closure $onChunk
    ): int {
        $zip = new ZipArchive;

        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('No fue posible abrir el archivo XLSX.');
        }

        try {
            $sharedStrings = $this->loadSharedStrings($zip);
            $sheets = $this->resolveWorksheets($zip);

            $totalYielded = 0;

            foreach ($sheets as $sheetIndex => $sheet) {
                if (! $readAllSheets && $sheetIndex > 0) {
                    break;
                }

                $totalYielded += $this->streamWorksheetFromZip(
                    $zip,
                    $sheet['path'],
                    $sheet['name'],
                    $sharedStrings,
                    $readAllSheets,
                    $chunkSize,
                    $onChunk
                );
            }

            return $totalYielded;
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  Closure(Collection<int, array<string, mixed>>, array<string, mixed>): void  $onChunk
     */
    public function streamCsv(
        string $filePath,
        int $chunkSize,
        Closure $onChunk
    ): int {
        $handle = @fopen($filePath, 'rb');

        if ($handle === false) {
            throw new RuntimeException('No fue posible abrir el archivo CSV.');
        }

        try {
            $delimiter = $this->detectCsvDelimiter($handle);
            $headingSlugs = null;
            $groupedCols = [];
            $firstSampleRow = null;
            $buffer = [];
            $totalYielded = 0;
            $lineIndex = -1;

            while (($fields = fgetcsv($handle, 0, $delimiter)) !== false) {
                $lineIndex++;

                if ($lineIndex === 0 && isset($fields[0])) {
                    // Remover BOM UTF-8 si existe.
                    $fields[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $fields[0]);
                }

                if ($headingSlugs === null) {
                    $headingSlugs = HeadingRowFormatter::format($fields);
                    $counts = array_count_values($headingSlugs);

                    foreach ($headingSlugs as $i => $slug) {
                        $groupedCols[$i] = $counts[$slug] > 1;
                    }

                    continue;
                }

                $hasAny = false;
                foreach ($fields as $val) {
                    if ($val !== null && trim((string) $val) !== '') {
                        $hasAny = true;
                        break;
                    }
                }

                if (! $hasAny) {
                    continue;
                }

                $rowAssoc = $this->buildNormalizedRow($headingSlugs, $groupedCols, $fields, false, '');
                $excelZeroIndex = $lineIndex - 1;

                if ($firstSampleRow === null) {
                    $firstSampleRow = $rowAssoc;
                }

                $buffer[$excelZeroIndex] = $rowAssoc;
                $totalYielded++;

                if (count($buffer) >= $chunkSize) {
                    $onChunk(new Collection($buffer), $firstSampleRow);
                    $buffer = [];
                }
            }

            if (! empty($buffer) && $firstSampleRow !== null) {
                $onChunk(new Collection($buffer), $firstSampleRow);
            }

            return $totalYielded;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return list<string>
     */
    private function loadSharedStrings(ZipArchive $zip): array
    {
        if ($zip->locateName('xl/sharedStrings.xml') === false) {
            return [];
        }

        $tempPath = $this->extractEntryToTemp($zip, 'xl/sharedStrings.xml');

        try {
            $strings = [];
            $xr = new XMLReader;

            if (! $xr->open($tempPath, null, LIBXML_NONET | LIBXML_COMPACT)) {
                return [];
            }

            try {
                while ($xr->read()) {
                    if ($xr->nodeType === XMLReader::ELEMENT && $xr->name === 'si') {
                        $siXml = $xr->readOuterXML();
                        $si = new SimpleXMLElement($siXml, LIBXML_NONET | LIBXML_PARSEHUGE);

                        if (isset($si->t)) {
                            $strings[] = (string) $si->t;
                        } else {
                            $parts = [];
                            foreach ($si->r as $run) {
                                $parts[] = (string) $run->t;
                            }
                            $strings[] = implode('', $parts);
                        }

                        $xr->next('si');

                        // Si next('si') ya posicionó en el siguiente <si>, procesarlo sin saltar uno:
                        while ($xr->nodeType === XMLReader::ELEMENT && $xr->name === 'si') {
                            $siXml = $xr->readOuterXML();
                            $si = new SimpleXMLElement($siXml, LIBXML_NONET | LIBXML_PARSEHUGE);

                            if (isset($si->t)) {
                                $strings[] = (string) $si->t;
                            } else {
                                $parts = [];
                                foreach ($si->r as $run) {
                                    $parts[] = (string) $run->t;
                                }
                                $strings[] = implode('', $parts);
                            }

                            if (! $xr->next('si')) {
                                break;
                            }
                        }
                    }
                }
            } finally {
                $xr->close();
            }

            return $strings;
        } finally {
            @unlink($tempPath);
        }
    }

    /**
     * @param  list<string>  $sharedStrings
     * @param  Closure(Collection<int, array<string, mixed>>, array<string, mixed>): void  $onChunk
     */
    private function streamWorksheetFromZip(
        ZipArchive $zip,
        string $sheetPath,
        string $sheetTitle,
        array $sharedStrings,
        bool $includeSheetMeta,
        int $chunkSize,
        Closure $onChunk
    ): int {
        $tempPath = $this->extractEntryToTemp($zip, $sheetPath);

        try {
            $xr = new XMLReader;

            if (! $xr->open($tempPath, null, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE)) {
                throw new RuntimeException('No fue posible abrir la hoja de Excel.');
            }

            $headingSlugs = null;
            $groupedCols = [];
            $firstSampleRow = null;
            $buffer = [];
            $yielded = 0;
            $implicitRowNumber = 0;

            try {
                while ($xr->read()) {
                    if ($xr->nodeType !== XMLReader::ELEMENT || $xr->name !== 'row') {
                        continue;
                    }

                    while ($xr->nodeType === XMLReader::ELEMENT && $xr->name === 'row') {
                        $implicitRowNumber++;
                        $rAttr = $xr->getAttribute('r');
                        $rowNumber = $rAttr !== null ? (int) $rAttr : $implicitRowNumber;
                        $implicitRowNumber = $rowNumber;

                        if (! $xr->isEmptyElement) {
                            $cells = $this->parseRowCells($xr->readOuterXML(), $sharedStrings);

                            if ($rowNumber === 1) {
                                if (! empty($cells)) {
                                    $maxCol = max(array_keys($cells));
                                    $rawHeaders = [];
                                    for ($col = 0; $col <= $maxCol; $col++) {
                                        $rawHeaders[$col] = $cells[$col] ?? null;
                                    }
                                    $headingSlugs = HeadingRowFormatter::format($rawHeaders);
                                    $counts = array_count_values($headingSlugs);
                                    foreach ($headingSlugs as $i => $slug) {
                                        $groupedCols[$i] = $counts[$slug] > 1;
                                    }
                                }
                            } elseif ($headingSlugs !== null && ! empty($cells)) {
                                $hasAny = false;
                                foreach ($headingSlugs as $colIdx => $_) {
                                    $val = $cells[$colIdx] ?? null;
                                    if ($val !== null && trim((string) $val) !== '') {
                                        $hasAny = true;
                                        break;
                                    }
                                }

                                if ($hasAny) {
                                    $rowAssoc = $this->buildNormalizedRow(
                                        $headingSlugs,
                                        $groupedCols,
                                        $cells,
                                        $includeSheetMeta,
                                        $sheetTitle
                                    );

                                    if ($firstSampleRow === null) {
                                        $firstSampleRow = $rowAssoc;
                                    }

                                    $buffer[$rowNumber - 2] = $rowAssoc;
                                    $yielded++;

                                    if (count($buffer) >= $chunkSize) {
                                        $onChunk(new Collection($buffer), $firstSampleRow);
                                        $buffer = [];
                                    }
                                }
                            }
                        }

                        if (! $xr->next('row')) {
                            break;
                        }
                    }
                }

                if (! empty($buffer) && $firstSampleRow !== null) {
                    $onChunk(new Collection($buffer), $firstSampleRow);
                }

                return $yielded;
            } finally {
                $xr->close();
            }
        } finally {
            @unlink($tempPath);
        }
    }

    /**
     * Extrae las celdas de un nodo <row>...</row> retornando un arreglo 0-based por columna.
     *
     * @param  list<string>  $sharedStrings
     * @return array<int, mixed>
     */
    private function parseRowCells(string $rowXml, array $sharedStrings): array
    {
        $rowDom = new SimpleXMLElement($rowXml, LIBXML_NONET | LIBXML_PARSEHUGE);
        $cells = [];
        $nextCol = 0;

        foreach ($rowDom->c as $c) {
            $ref = (string) ($c['r'] ?? '');
            $colIndex = $ref !== '' ? $this->colRefToZeroIndex($ref) : $nextCol;
            $nextCol = $colIndex + 1;

            $type = (string) ($c['t'] ?? '');
            $value = null;

            if ($type === 's') {
                $idx = (int) $c->v;
                $value = $sharedStrings[$idx] ?? null;
            } elseif ($type === 'inlineStr') {
                if (isset($c->is->t)) {
                    $value = (string) $c->is->t;
                } elseif (isset($c->is->r)) {
                    $parts = [];
                    foreach ($c->is->r as $run) {
                        $parts[] = (string) $run->t;
                    }
                    $value = implode('', $parts);
                }
            } elseif ($type === 'b') {
                $value = ((string) $c->v) === '1';
            } elseif (isset($c->v)) {
                $raw = (string) $c->v;
                $value = ($type === '' || $type === 'n') && is_numeric($raw)
                    ? ($raw + 0)
                    : $raw;
            }

            if ($value !== null) {
                $cells[$colIndex] = $value;
            }
        }

        return $cells;
    }

    /**
     * @param  array<int, mixed>  $headingSlugs
     * @param  array<int, bool>  $groupedCols
     * @param  array<int, mixed>  $cells
     * @return array<string|int, mixed>
     */
    private function buildNormalizedRow(
        array $headingSlugs,
        array $groupedCols,
        array $cells,
        bool $includeSheetMeta,
        string $sheetTitle
    ): array {
        $groupedValues = [];
        $rowAssoc = [];
        $hasGrouped = false;

        foreach ($headingSlugs as $colIdx => $slug) {
            $val = $cells[$colIdx] ?? null;

            if ($groupedCols[$colIdx] ?? false) {
                $hasGrouped = true;
                $groupedValues[$slug][] = $val;
                if (! array_key_exists($slug, $rowAssoc)) {
                    $rowAssoc[$slug] = null; // reserva posición
                }
            } else {
                $rowAssoc[$slug] = $val;
            }
        }

        if ($hasGrouped) {
            $expanded = [];

            foreach ($rowAssoc as $key => $value) {
                if (! isset($groupedValues[$key])) {
                    $expanded[$key] = $value;

                    continue;
                }

                $values = $groupedValues[$key];
                $expanded[$key] = $values[0] ?? null;

                if (is_string($key) && $key !== '') {
                    for ($i = 1, $total = count($values); $i < $total; $i++) {
                        $suffix = $i + 1;
                        $candidateKey = "{$key}_{$suffix}";

                        while (array_key_exists($candidateKey, $expanded) || array_key_exists($candidateKey, $rowAssoc)) {
                            $suffix++;
                            $candidateKey = "{$key}_{$suffix}";
                        }

                        $expanded[$candidateKey] = $values[$i];
                    }
                }
            }

            $rowAssoc = $expanded;
        }

        if ($includeSheetMeta) {
            $rowAssoc['_sheet'] = $sheetTitle;
        }

        return $rowAssoc;
    }

    private function extractEntryToTemp(ZipArchive $zip, string $entryName): string
    {
        $sourceStream = $zip->getStream($entryName);

        if ($sourceStream === false) {
            throw new RuntimeException("No fue posible leer '{$entryName}' del archivo XLSX.");
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'xlsx_part_');

        if ($tempPath === false) {
            fclose($sourceStream);
            throw new RuntimeException('No fue posible crear archivo temporal para lectura en streaming.');
        }

        $destStream = @fopen($tempPath, 'wb');

        if ($destStream === false) {
            fclose($sourceStream);
            @unlink($tempPath);
            throw new RuntimeException('No fue posible abrir archivo temporal para escritura.');
        }

        try {
            stream_copy_to_stream($sourceStream, $destStream);
        } finally {
            fclose($sourceStream);
            fclose($destStream);
        }

        return $tempPath;
    }

    /**
     * @return list<array{name: string, path: string}>
     */
    private function resolveWorksheets(ZipArchive $zip): array
    {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relationsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXml === false || $relationsXml === false) {
            throw new RuntimeException('La estructura del archivo XLSX no es válida.');
        }

        $workbook = simplexml_load_string($workbookXml, SimpleXMLElement::class, LIBXML_NONET);
        $relations = simplexml_load_string($relationsXml, SimpleXMLElement::class, LIBXML_NONET);

        if (! $workbook || ! $relations) {
            throw new RuntimeException('No fue posible leer la estructura del libro.');
        }

        $workbook->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $relations->registerXPathNamespace('pkg', 'http://schemas.openxmlformats.org/package/2006/relationships');

        $relationTargets = [];
        foreach ($relations->xpath('/pkg:Relationships/pkg:Relationship') ?: [] as $rel) {
            $relationTargets[(string) $rel['Id']] = (string) $rel['Target'];
        }

        $sheets = [];
        foreach ($workbook->xpath('/main:workbook/main:sheets/main:sheet') ?: [] as $sheet) {
            $attrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $relId = (string) $attrs['id'];

            if (! isset($relationTargets[$relId])) {
                continue;
            }

            $target = str_replace('\\', '/', $relationTargets[$relId]);
            $path = str_starts_with($target, '/')
                ? ltrim($target, '/')
                : (str_starts_with($target, 'xl/') ? $target : 'xl/'.$target);

            $segments = [];
            foreach (explode('/', $path) as $segment) {
                if ($segment === '..') {
                    array_pop($segments);
                } elseif ($segment !== '' && $segment !== '.') {
                    $segments[] = $segment;
                }
            }

            $resolved = implode('/', $segments);

            if ($zip->locateName($resolved) !== false) {
                $sheets[] = [
                    'name' => (string) $sheet['name'],
                    'path' => $resolved,
                ];
            }
        }

        if (empty($sheets)) {
            throw new RuntimeException('El archivo no contiene hojas de Excel válidas.');
        }

        return $sheets;
    }

    private function colRefToZeroIndex(string $cellRef): int
    {
        $len = strlen($cellRef);
        $number = 0;

        for ($i = 0; $i < $len; $i++) {
            $ord = ord($cellRef[$i]);
            if ($ord >= 65 && $ord <= 90) {
                $number = $number * 26 + ($ord - 64);
            } elseif ($ord >= 97 && $ord <= 122) {
                $number = $number * 26 + ($ord - 96);
            } else {
                break;
            }
        }

        return max(0, $number - 1);
    }

    /**
     * @param  resource  $handle
     */
    private function detectCsvDelimiter($handle): string
    {
        $firstLine = fgets($handle);
        rewind($handle);

        if (! is_string($firstLine)) {
            return ',';
        }

        $commas = substr_count($firstLine, ',');
        $semicolons = substr_count($firstLine, ';');
        $tabs = substr_count($firstLine, "\t");

        if ($tabs > $commas && $tabs > $semicolons) {
            return "\t";
        }

        return $semicolons > $commas ? ';' : ',';
    }
}
