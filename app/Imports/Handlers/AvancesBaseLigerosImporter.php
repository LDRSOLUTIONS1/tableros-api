<?php

namespace App\Imports\Handlers;

use App\Contracts\MultiSheetExcelSourceImporter;
use App\Imports\Concerns\TracksImportOccurrences;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AvancesBaseLigerosImporter implements MultiSheetExcelSourceImporter
{
    use TracksImportOccurrences;
    public function templateSheets(): array
    {
        return [
            'BASE_LIGEROS' => $this->templateHeadings(),
            'AÑOS' => [
                'Año',
                'Mes',
                'Mes_numero',
                'Ventas',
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
            'Modelo',
            'Tipo',
            'SegmentoInegi',
            'Origen',
            'País_origen',
            'Cantidad',
            'MercadoInegi',
            'MarcaMercadoFoton',
            'UnidadFotonInegi',
            'Seg_P&V',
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
            'modelo',
            'tipo',
            'segmentoinegi',
            'origen',
            'pais_origen',
            'cantidad',
            'mercadoinegi',
            'marcamercadofoton',
            'unidadfotoninegi',
            'seg_pv',
        ];
    }

    public function import(Collection $rows, int $versionId): int
    {
        $this->resetOccurrencesIfNotChunking();
        $records = [];
        $now = now()->toDateTimeString();

        foreach ($rows as $index => $row) {
            $row = is_array($row) ? $row : $row->toArray();

            $hasData = false;
            foreach ($row as $key => $value) {
                if ($key === '_sheet') {
                    continue;
                }
                if ($value !== null && trim((string) $value) !== '') {
                    $hasData = true;
                    break;
                }
            }

            if (! $hasData) {
                continue;
            }

            $sheetName = $this->scalarTextOrNull($row['_sheet'] ?? null, 30)
                ?? (array_key_exists('ventas', $row) && ! array_key_exists('tema', $row) ? 'AÑOS' : 'BASE_LIGEROS');

            $isAniosSheet = mb_strtoupper($sheetName, 'UTF-8') === 'AÑOS'
                || (array_key_exists('ventas', $row) && ($row['tema'] ?? null) === null);

            $data = [
                'hoja' => $sheetName,
                'tema' => $this->scalarTextOrNull($row['tema'] ?? null, 150),
                'anio' => $this->smallIntOrNull($row['ano'] ?? $row['anio'] ?? null),
                'mes' => $this->scalarTextOrNull($row['mes'] ?? null, 30),
                'mes_numero' => $this->tinyIntOrNull($row['mes_numero'] ?? null),
                'marca' => $this->scalarTextOrNull($row['marca'] ?? null, 100),
                'modelo' => $this->scalarTextOrNull($row['modelo'] ?? null, 150),
                'tipo' => $this->scalarTextOrNull($row['tipo'] ?? null, 100),
                'segmento_inegi' => $this->scalarTextOrNull($row['segmentoinegi'] ?? null, 100),
                'origen' => $this->scalarTextOrNull($row['origen'] ?? null, 50),
                'pais_origen' => $this->scalarTextOrNull($row['pais_origen'] ?? null, 100),
                'cantidad' => $this->signedIntOrNull($row['cantidad'] ?? null),
                'mercado_inegi' => $this->scalarTextOrNull($row['mercadoinegi'] ?? null, 100),
                'marca_mercado_foton' => $this->scalarTextOrNull($row['marcamercadofoton'] ?? null, 20),
                'unidad_foton_inegi' => $this->scalarTextOrNull($row['unidadfotoninegi'] ?? null, 100),
                'seg_pv' => $this->scalarTextOrNull($row['seg_pv'] ?? null, 100),
                'ventas' => $this->signedIntOrNull($row['ventas'] ?? null),
            ];

            if (! $isAniosSheet && $data['tema'] === null) {
                throw ValidationException::withMessages([
                    'archivo' => [
                        'Error en la fila Excel '.($index + 2)." (hoja {$sheetName}): El campo Tema es requerido.",
                    ],
                ]);
            }

            if ($isAniosSheet && $data['anio'] === null) {
                // En hojas con fórmulas auxiliares al margen fuera de la tabla, ignorar si no hay Año/Mes.
                if ($data['mes'] === null && $data['mes_numero'] === null && $data['ventas'] === null) {
                    continue;
                }

                throw ValidationException::withMessages([
                    'archivo' => [
                        'Error en la fila Excel '.($index + 2)." (hoja {$sheetName}): El campo Año es requerido.",
                    ],
                ]);
            }

            $baseIdentity = $isAniosSheet
                ? [
                    'hoja' => $this->normalizeIdentityText($data['hoja']),
                    'anio' => $data['anio'],
                    'mes_numero' => $data['mes_numero'],
                    'mes' => $this->normalizeIdentityText($data['mes']),
                ]
                : [
                    'hoja' => $this->normalizeIdentityText($data['hoja']),
                    'tema' => $this->normalizeIdentityText($data['tema']),
                    'anio' => $data['anio'],
                    'mes_numero' => $data['mes_numero'],
                    'marca' => $this->normalizeIdentityText($data['marca']),
                    'modelo' => $this->normalizeIdentityText($data['modelo']),
                    'tipo' => $this->normalizeIdentityText($data['tipo']),
                    'segmento_inegi' => $this->normalizeIdentityText($data['segmento_inegi']),
                    'origen' => $this->normalizeIdentityText($data['origen']),
                    'pais_origen' => $this->normalizeIdentityText($data['pais_origen']),
                    'mercado_inegi' => $this->normalizeIdentityText($data['mercado_inegi']),
                    'marca_mercado_foton' => $this->normalizeIdentityText($data['marca_mercado_foton']),
                    'unidad_foton_inegi' => $this->normalizeIdentityText($data['unidad_foton_inegi']),
                    'seg_pv' => $this->normalizeIdentityText($data['seg_pv']),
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
            'modelo',
            'tipo',
            'segmento_inegi',
            'origen',
            'pais_origen',
            'cantidad',
            'mercado_inegi',
            'marca_mercado_foton',
            'unidad_foton_inegi',
            'seg_pv',
            'ventas',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 500) as $chunk) {
            DB::table('avances_base_ligeros')->upsert(
                $chunk,
                ['registro_hash'],
                $updatedColumns
            );
        }

        return count($records);
    }

    private function normalizeIdentityText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/\s+/u', ' ', trim($value));

        return $value === '' ? null : mb_strtoupper($value, 'UTF-8');
    }

    private function scalarTextOrNull(mixed $value, int $maxLength = 255): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value)) {
            return mb_substr((string) $value, 0, $maxLength);
        }

        if (is_float($value)) {
            $formatted = floor($value) == $value && abs($value) < 1e18
                ? number_format($value, 0, '', '')
                : (string) $value;

            return mb_substr($formatted, 0, $maxLength);
        }

        $text = str_ireplace(['_x000D_', '_x000A_'], '', (string) $value);
        $text = preg_replace('/\s+/u', ' ', trim($text));

        return $text === '' ? null : mb_substr($text, 0, $maxLength);
    }

    private function smallIntOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '' || ! is_numeric($value)) {
            return null;
        }

        $int = (int) $value;

        return ((float) $value == $int && $int >= 0 && $int <= 65535) ? $int : null;
    }

    private function tinyIntOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '' || ! is_numeric($value)) {
            return null;
        }

        $int = (int) $value;

        return ((float) $value == $int && $int >= 1 && $int <= 12) ? $int : null;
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
