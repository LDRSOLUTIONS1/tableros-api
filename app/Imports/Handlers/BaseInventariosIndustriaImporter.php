<?php

namespace App\Imports\Handlers;

use App\Contracts\MultiSheetExcelSourceImporter;
use App\Imports\Concerns\TracksImportOccurrences;
use App\Support\ExcelValidation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class BaseInventariosIndustriaImporter implements MultiSheetExcelSourceImporter
{
    use TracksImportOccurrences;
    public function templateSheets(): array
    {
        return [
            'PN' => [
                'Tema',
                'Año',
                'Mes',
                'mes_ numero',
                'Marca',
                'Segmento',
                'Clase',
                'Unidades',
            ],
            'IMP' => [
                'Tema',
                'Año',
                'Mes',
                'mes_numero',
                'Marca',
                'Segmento',
                'Clase',
                'País origen',
                'Unidades',
            ],
            'EXPO' => [
                'Tema',
                'Año',
                'Mes',
                'mes_numero',
                'Marca',
                'Segmento',
                'Clase',
                'País destino',
                'Unidades',
            ],
            'VNTA' => [
                'Tema',
                'Año',
                'Mes',
                'mes_numero',
                'Marca',
                'Segmento',
                'Clase',
                'Menudeo',
                'Mayoreo',
            ],
        ];
    }

    public function templateHeadings(): array
    {
        return [
            'Tema',
            'Año',
            'Mes',
            'mes_numero',
            'Marca',
            'Segmento',
            'Clase',
            'País origen',
            'País destino',
            'Unidades',
            'Menudeo',
            'Mayoreo',
        ];
    }

    public function requiredHeadings(): array
    {
        return [
            'tema',
            'ano',
            'mes',
            'mes_numero',
            'marca',
            'segmento',
            'clase',
        ];
    }

    public function import(Collection $rows, int $versionId): int
    {
        $this->resetOccurrencesIfNotChunking();
        $records = [];
        $now = now()->toDateTimeString();

        foreach ($rows as $index => $row) {
            $row = collect($row)->toArray();

            $hasData = collect($row)->except(['_sheet'])->contains(
                fn ($value) => $value !== null && trim((string) $value) !== ''
            );

            if (! $hasData) {
                continue;
            }

            $tema = $this->cleanTextOrNull($row['tema'] ?? null, 150);
            $sheetName = $this->cleanTextOrNull($row['_sheet'] ?? null, 30)
                ?? $this->inferSheetFromRow($row, $tema);

            $data = [
                'hoja' => $sheetName,
                'tema' => $tema,
                'anio' => $this->smallIntOrNull($row['ano'] ?? $row['anio'] ?? null),
                'mes' => $this->cleanTextOrNull($row['mes'] ?? null, 30),
                'mes_numero' => $this->tinyIntOrNull($row['mes_numero'] ?? null),
                'marca' => $this->cleanTextOrNull($row['marca'] ?? null, 100),
                'segmento' => $this->cleanTextOrNull($row['segmento'] ?? null, 50),
                'clase' => $this->cleanTextOrNull($row['clase'] ?? null, 100),
                'pais_origen' => $this->cleanTextOrNull($row['pais_origen'] ?? null, 100),
                'pais_destino' => $this->cleanTextOrNull($row['pais_destino'] ?? null, 100),
                'unidades' => $this->signedIntOrNull($row['unidades'] ?? null),
                'menudeo' => $this->signedIntOrNull($row['menudeo'] ?? null),
                'mayoreo' => $this->signedIntOrNull($row['mayoreo'] ?? null),
            ];

            $rules = [
                'hoja' => ['required', 'string', 'max:30'],
                'tema' => ['required', 'string', 'max:150'],
                'anio' => ['nullable', 'integer', 'min:0'],
                'mes' => ['nullable', 'string', 'max:30'],
                'mes_numero' => ['nullable', 'integer', 'between:1,12'],
                'marca' => ['nullable', 'string', 'max:100'],
                'segmento' => ['nullable', 'string', 'max:50'],
                'clase' => ['nullable', 'string', 'max:100'],
                'pais_origen' => ['nullable', 'string', 'max:100'],
                'pais_destino' => ['nullable', 'string', 'max:100'],
                'unidades' => ['nullable', 'integer'],
                'menudeo' => ['nullable', 'integer'],
                'mayoreo' => ['nullable', 'integer'],
            ];

            $attributes = [
                'hoja' => 'hoja',
                'tema' => 'Tema',
                'anio' => 'Año',
                'mes_numero' => 'mes_numero',
            ];

            $validator = Validator::make(
                $data,
                $rules,
                ExcelValidation::messages(),
                $attributes
            );

            if ($validator->fails()) {
                $sheetPrefix = $sheetName ? " (hoja {$sheetName})" : '';

                throw ValidationException::withMessages([
                    'archivo' => [
                        'Error en la fila Excel '
                            .($index + 2)
                            .$sheetPrefix
                            .': '
                            .implode(' ', $validator->errors()->all()),
                    ],
                ]);
            }

            $baseIdentity = [
                'hoja' => $this->normalizeIdentityText($data['hoja']),
                'tema' => $this->normalizeIdentityText($data['tema']),
                'anio' => $data['anio'],
                'mes_numero' => $data['mes_numero'],
                'marca' => $this->normalizeIdentityText($data['marca']),
                'segmento' => $this->normalizeIdentityText($data['segmento']),
                'clase' => $this->normalizeIdentityText($data['clase']),
                'pais_origen' => $this->normalizeIdentityText($data['pais_origen']),
                'pais_destino' => $this->normalizeIdentityText($data['pais_destino']),
            ];

            $baseKey = json_encode(
                $baseIdentity,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );

            $identity = array_merge($baseIdentity, [
                'ocurrencia' => $this->nextOccurrence($baseKey),
            ]);

            $registroHash = hash(
                'sha256',
                json_encode(
                    $identity,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                )
            );

            $records[$registroHash] = array_merge($data, [
                'registro_hash' => $registroHash,
                'excel_import_version_id' => $versionId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (empty($records)) {
            throw ValidationException::withMessages([
                'archivo' => [
                    'El archivo no contiene registros válidos.',
                ],
            ]);
        }

        $updatedColumns = [
            'hoja',
            'tema',
            'anio',
            'mes',
            'mes_numero',
            'marca',
            'segmento',
            'clase',
            'pais_origen',
            'pais_destino',
            'unidades',
            'menudeo',
            'mayoreo',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 400) as $chunk) {
            DB::table('base_inventarios_industria')->upsert(
                $chunk,
                ['registro_hash'],
                $updatedColumns
            );
        }

        return count($records);
    }

    private function inferSheetFromRow(array $row, ?string $tema): string
    {
        if (array_key_exists('menudeo', $row) || array_key_exists('mayoreo', $row)) {
            return 'VNTA';
        }

        if (array_key_exists('pais_origen', $row) && ($row['pais_origen'] ?? null) !== null) {
            return 'IMP';
        }

        if (array_key_exists('pais_destino', $row) && ($row['pais_destino'] ?? null) !== null) {
            return 'EXPO';
        }

        $upper = mb_strtoupper((string) $tema, 'UTF-8');

        if (str_contains($upper, 'IMPORT')) {
            return 'IMP';
        }

        if (str_contains($upper, 'EXPORT')) {
            return 'EXPO';
        }

        if (str_contains($upper, 'VENTA')) {
            return 'VNTA';
        }

        return 'PN';
    }

    private function normalizeIdentityText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/\s+/u', ' ', trim($value));

        return $value === '' ? null : mb_strtoupper($value, 'UTF-8');
    }

    private function cleanTextOrNull(mixed $value, int $maxLength = 255): ?string
    {
        if ($value === null) {
            return null;
        }

        $cleaned = str_ireplace(['_x000D_', '_x000A_'], '', (string) $value);
        $cleaned = preg_replace('/\s+/u', ' ', trim($cleaned));

        return $cleaned === '' ? null : mb_substr($cleaned, 0, $maxLength);
    }

    private function smallIntOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '' || ! is_numeric($value)) {
            return null;
        }

        $int = (int) $value;

        if ((float) $value != $int || $int < 0 || $int > 65535) {
            return null;
        }

        return $int;
    }

    private function tinyIntOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '' || ! is_numeric($value)) {
            return null;
        }

        $int = (int) $value;

        if ((float) $value != $int || $int < 1 || $int > 12) {
            return null;
        }

        return $int;
    }

    private function signedIntOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '' || ! is_numeric($value)) {
            return null;
        }

        $int = (int) $value;

        return (float) $value == $int ? $int : null;
    }
}
