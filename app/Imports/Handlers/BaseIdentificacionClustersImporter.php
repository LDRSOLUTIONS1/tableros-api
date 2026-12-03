<?php

namespace App\Imports\Handlers;

use App\Contracts\ExcelSourceImporter;
use App\Imports\Concerns\TracksImportOccurrences;
use App\Support\ExcelValidation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class BaseIdentificacionClustersImporter implements ExcelSourceImporter
{
    use TracksImportOccurrences;

    public function templateHeadings(): array
    {
        return [
            'FABRICANTE',
            'PAIS',
            'COLONIA',
            'CP',
            'MUNICIPIO',
            'ESTADO',
            'CIUDAD',
            'SEGMENTO',
            'CANTIDAD',
            'DISTRIBUIDOR',
        ];
    }

    public function requiredHeadings(): array
    {
        return [
            'fabricante',
            'pais',
            'colonia',
            'cp',
            'municipio',
            'estado',
            'ciudad',
            'segmento',
            'cantidad',
            'distribuidor',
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

            $rawCantidad = $row['cantidad'] ?? null;

            $data = [
                'fabricante' => $this->textOrNull($row['fabricante'] ?? null),
                'pais' => $this->textOrNull($row['pais'] ?? null),
                'colonia' => $this->textOrNull($row['colonia'] ?? null),
                'cp' => $this->postalCodeOrNull($row['cp'] ?? null),
                'municipio' => $this->textOrNull($row['municipio'] ?? null),
                'estado' => $this->textOrNull($row['estado'] ?? null),
                'ciudad' => $this->textOrNull($row['ciudad'] ?? null),
                'segmento' => $this->textOrNull($row['segmento'] ?? null),
                'cantidad' => $this->integerOrNull($rawCantidad),
                'distribuidor' => $this->textOrNull($row['distribuidor'] ?? null),
            ];

            $rules = [
                'fabricante' => ['required', 'string', 'max:150'],
                'pais' => ['nullable', 'string', 'max:100'],
                'colonia' => ['nullable', 'string', 'max:255'],
                'cp' => ['nullable', 'string', 'max:20'],
                'municipio' => ['nullable', 'string', 'max:150'],
                'estado' => ['nullable', 'string', 'max:100'],
                'ciudad' => ['nullable', 'string', 'max:150'],
                'segmento' => ['nullable', 'string', 'max:100'],
                'cantidad' => ['nullable', 'integer', 'min:0'],
                'distribuidor' => ['nullable', 'string', 'max:255'],
            ];

            $attributes = [
                'fabricante' => 'fabricante',
                'pais' => 'país',
                'colonia' => 'colonia',
                'cp' => 'CP',
                'municipio' => 'municipio',
                'estado' => 'estado',
                'ciudad' => 'ciudad',
                'segmento' => 'segmento',
                'cantidad' => 'cantidad',
                'distribuidor' => 'distribuidor',
            ];

            $validator = Validator::make(
                $data,
                $rules,
                ExcelValidation::messages(),
                $attributes
            );

            $validator->after(function ($validator) use ($rawCantidad, $data) {
                if ($data['cantidad'] === null && $this->textOrNull($rawCantidad) !== null) {
                    $validator->errors()->add(
                        'cantidad',
                        'El campo cantidad debe ser un número entero.'
                    );
                }
            });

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
                'fabricante' => $this->normalizeIdentityText($data['fabricante']),
                'pais' => $this->normalizeIdentityText($data['pais']),
                'colonia' => $this->normalizeIdentityText($data['colonia']),
                'cp' => $this->normalizeIdentityText($data['cp']),
                'municipio' => $this->normalizeIdentityText($data['municipio']),
                'estado' => $this->normalizeIdentityText($data['estado']),
                'ciudad' => $this->normalizeIdentityText($data['ciudad']),
                'segmento' => $this->normalizeIdentityText($data['segmento']),
                'distribuidor' => $this->normalizeIdentityText($data['distribuidor']),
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
            'fabricante',
            'pais',
            'colonia',
            'cp',
            'municipio',
            'estado',
            'ciudad',
            'segmento',
            'cantidad',
            'distribuidor',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 500) as $chunk) {
            DB::table('base_identificacion_clusters')->upsert(
                $chunk,
                ['registro_hash'],
                $updatedColumns
            );
        }

        return count($records);
    }

    private function normalizeIdentityText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/\s+/u', ' ', trim((string) $value));

        if ($value === '') {
            return null;
        }

        return mb_strtoupper($value, 'UTF-8');
    }

    private function textOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/\s+/u', ' ', trim((string) $value));

        return $value === '' ? null : $value;
    }

    /**
     * Conserva ceros iniciales cuando CP viene como texto en Excel (ej. '06600')
     * y evita sufijo decimal (.0) si viene como celda numérica.
     */
    private function postalCodeOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value) && (float) (int) $value === $value) {
            return (string) (int) $value;
        }

        return $this->textOrNull($value);
    }

    private function integerOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (! is_numeric($value) || (float) $value != (int) $value) {
            return null;
        }

        return (int) $value;
    }
}
