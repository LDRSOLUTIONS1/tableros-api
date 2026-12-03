<?php

namespace App\Imports\Handlers;

use App\Contracts\ExcelSourceImporter;
use App\Imports\Concerns\TracksImportOccurrences;
use App\Support\ExcelValidation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class VentasVehiculosPesadosImporter implements ExcelSourceImporter
{
    use TracksImportOccurrences;

    public function templateHeadings(): array
    {
        return [
            'Tema',
            'Año',
            'Mes',
            'Marca',
            'Segmento',
            'Clase',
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
            'marca',
            'segmento',
            'clase',
            'menudeo',
            'mayoreo',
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
                'anio' => $this->smallIntOrNull($row['ano'] ?? $row['anio'] ?? null),
                'mes' => $this->cleanTextOrNull($row['mes'] ?? null, 30),
                'marca' => $this->cleanTextOrNull($row['marca'] ?? null, 100),
                'segmento' => $this->cleanTextOrNull($row['segmento'] ?? null, 50),
                'clase' => $this->cleanTextOrNull($row['clase'] ?? null, 100),
                'menudeo' => $this->signedIntOrNull($row['menudeo'] ?? null),
                'mayoreo' => $this->signedIntOrNull($row['mayoreo'] ?? null),
            ];

            $rules = [
                'tema' => ['required', 'string', 'max:150'],
                'anio' => ['nullable', 'integer', 'min:0'],
                'mes' => ['nullable', 'string', 'max:30'],
                'marca' => ['nullable', 'string', 'max:100'],
                'segmento' => ['nullable', 'string', 'max:50'],
                'clase' => ['nullable', 'string', 'max:100'],
                'menudeo' => ['nullable', 'integer'],
                'mayoreo' => ['nullable', 'integer'],
            ];

            $validator = Validator::make(
                $data,
                $rules,
                ExcelValidation::messages(),
                ['anio' => 'Año']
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
                'mes' => $this->normalizeIdentityText($data['mes']),
                'marca' => $this->normalizeIdentityText($data['marca']),
                'segmento' => $this->normalizeIdentityText($data['segmento']),
                'clase' => $this->normalizeIdentityText($data['clase']),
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
            'marca',
            'segmento',
            'clase',
            'menudeo',
            'mayoreo',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 500) as $chunk) {
            DB::table('ventas_vehiculos_pesados')->upsert(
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

    private function signedIntOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '' || ! is_numeric($value)) {
            return null;
        }

        $int = (int) $value;

        return (float) $value == $int ? $int : null;
    }
}
