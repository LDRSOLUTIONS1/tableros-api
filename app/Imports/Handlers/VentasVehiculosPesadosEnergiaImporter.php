<?php

namespace App\Imports\Handlers;

use App\Contracts\ExcelSourceImporter;
use App\Imports\Concerns\TracksImportOccurrences;
use App\Support\ExcelValidation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class VentasVehiculosPesadosEnergiaImporter implements ExcelSourceImporter
{
    use TracksImportOccurrences;

    public function templateHeadings(): array
    {
        return [
            'tema',
            'anio',
            'mes',
            'mes_numero',
            'marca',
            'segmento',
            'fuente_energia',
            'ventas_menudeo',
            'ventas_mayoreo',
        ];
    }

    public function requiredHeadings(): array
    {
        return [
            'tema',
            'anio',
            'mes',
            'mes_numero',
            'marca',
            'segmento',
            'fuente_energia',
            'ventas_menudeo',
            'ventas_mayoreo',
        ];
    }

    public function import(Collection $rows, int $versionId): int
    {
        $this->resetOccurrencesIfNotChunking();
        $records = [];
        $now = now()->toDateTimeString();

        foreach ($rows as $index => $row) {
            $row = collect($row)->toArray();

            $hasData = collect($row)->contains(
                fn ($value) => $value !== null && trim((string) $value) !== ''
            );

            if (! $hasData) {
                continue;
            }

            $data = [
                'tema' => $this->cleanTextOrNull($row['tema'] ?? null, 150),
                'anio' => $this->smallIntOrNull($row['anio'] ?? $row['ano'] ?? null),
                'mes' => $this->cleanTextOrNull($row['mes'] ?? null, 30),
                'mes_numero' => $this->tinyIntOrNull($row['mes_numero'] ?? null),
                'marca' => $this->cleanTextOrNull($row['marca'] ?? null, 100),
                'segmento' => $this->cleanTextOrNull($row['segmento'] ?? null, 50),
                'fuente_energia' => $this->cleanTextOrNull($row['fuente_energia'] ?? null, 100),
                'ventas_menudeo' => $this->signedIntOrNull($row['ventas_menudeo'] ?? null),
                'ventas_mayoreo' => $this->signedIntOrNull($row['ventas_mayoreo'] ?? null),
            ];

            $rules = [
                'tema' => ['required', 'string', 'max:150'],
                'anio' => ['nullable', 'integer', 'min:0'],
                'mes' => ['nullable', 'string', 'max:30'],
                'mes_numero' => ['nullable', 'integer', 'between:1,12'],
                'marca' => ['nullable', 'string', 'max:100'],
                'segmento' => ['nullable', 'string', 'max:50'],
                'fuente_energia' => ['nullable', 'string', 'max:100'],
                'ventas_menudeo' => ['nullable', 'integer'],
                'ventas_mayoreo' => ['nullable', 'integer'],
            ];

            $validator = Validator::make(
                $data,
                $rules,
                ExcelValidation::messages(),
                ['anio' => 'año', 'fuente_energia' => 'fuente de energía']
            );

            if ($validator->fails()) {
                throw ValidationException::withMessages([
                    'archivo' => [
                        'Error en la fila Excel '
                            .($index + 2)
                            .': '
                            .implode(' ', $validator->errors()->all()),
                    ],
                ]);
            }

            $baseIdentity = [
                'tema' => $this->normalizeIdentityText($data['tema']),
                'anio' => $data['anio'],
                'mes_numero' => $data['mes_numero'],
                'marca' => $this->normalizeIdentityText($data['marca']),
                'segmento' => $this->normalizeIdentityText($data['segmento']),
                'fuente_energia' => $this->normalizeIdentityText($data['fuente_energia']),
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
            'tema',
            'anio',
            'mes',
            'mes_numero',
            'marca',
            'segmento',
            'fuente_energia',
            'ventas_menudeo',
            'ventas_mayoreo',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 500) as $chunk) {
            DB::table('ventas_vehiculos_pesados_energia')->upsert(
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
