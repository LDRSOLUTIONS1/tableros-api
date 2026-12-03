<?php

namespace App\Imports\Handlers;

use App\Contracts\ExcelSourceImporter;
use App\Imports\Concerns\TracksImportOccurrences;
use App\Support\ExcelValidation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PreciosOfertasImporter implements ExcelSourceImporter
{
    use TracksImportOccurrences;

    public function templateHeadings(): array
    {
        return [
            'ID',
            'Company',
            'Model',
            'Version',
            'Foton',
            'Precio',
            'Bono',
            'Meses sin Intereses',
            'Cargo por Apertura',
            'Tasas de Interés',
        ];
    }

    public function requiredHeadings(): array
    {
        return [
            'id',
            'company',
            'model',
            'version',
            'foton',
            'precio',
            'bono',
            'meses_sin_intereses',
            'cargo_por_apertura',
            'tasas_de_interes',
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
                fn ($value) => $value !== null
                    && trim((string) $value) !== ''
            );

            if (! $hasData) {
                continue;
            }

            $data = [
                'codigo' => $this->scalarTextOrNull(
                    $row['id'] ?? null,
                    50
                ),
                'company' => $this->scalarTextOrNull(
                    $row['company'] ?? null,
                    150
                ),
                'model' => $this->scalarTextOrNull(
                    $row['model'] ?? null,
                    150
                ),
                'version' => $this->scalarTextOrNull(
                    $row['version'] ?? null,
                    150
                ),
                'foton' => $this->scalarTextOrNull(
                    $row['foton'] ?? null,
                    150
                ),
                'precio' => $this->integerOrNull(
                    $row['precio'] ?? null
                ),
                'bono' => $this->integerOrNull(
                    $row['bono'] ?? null
                ),
                'meses_sin_intereses' => $this->scalarTextOrNull(
                    $row['meses_sin_intereses'] ?? null,
                    50
                ),
                'cargo_por_apertura' => $this->decimalOrNull(
                    $row['cargo_por_apertura'] ?? null,
                    4,
                    1e8
                ),
                'tasas_de_interes' => $this->decimalOrNull(
                    $row['tasas_de_interes'] ?? null,
                    4,
                    1e4
                ),
            ];

            $rules = [
                'codigo' => ['nullable', 'string', 'max:50'],
                'company' => ['nullable', 'string', 'max:150'],
                'model' => ['nullable', 'string', 'max:150'],
                'version' => ['nullable', 'string', 'max:150'],
                'foton' => ['nullable', 'string', 'max:150'],
                'precio' => ['nullable', 'integer', 'min:0'],
                'bono' => ['nullable', 'integer', 'min:0'],
                'meses_sin_intereses' => ['nullable', 'string', 'max:50'],
                'cargo_por_apertura' => ['nullable', 'numeric'],
                'tasas_de_interes' => ['nullable', 'numeric'],
            ];

            $attributes = [
                'codigo' => 'ID',
                'company' => 'Company',
                'model' => 'Model',
                'version' => 'Version',
                'foton' => 'Foton',
                'precio' => 'precio',
                'bono' => 'bono',
                'meses_sin_intereses' => 'meses sin intereses',
                'cargo_por_apertura' => 'cargo por apertura',
                'tasas_de_interes' => 'tasa de interés',
            ];

            $validator = Validator::make(
                $data,
                $rules,
                ExcelValidation::messages(),
                $attributes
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
                'codigo' => $this->normalizeIdentityText($data['codigo']),
                'company' => $this->normalizeIdentityText($data['company']),
                'model' => $this->normalizeIdentityText($data['model']),
                'version' => $this->normalizeIdentityText($data['version']),
                'foton' => $this->normalizeIdentityText($data['foton']),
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
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                        | JSON_THROW_ON_ERROR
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
            'codigo',
            'company',
            'model',
            'version',
            'foton',
            'precio',
            'bono',
            'meses_sin_intereses',
            'cargo_por_apertura',
            'tasas_de_interes',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 500) as $chunk) {
            DB::table('precios_ofertas')->upsert(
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

        $value = preg_replace(
            '/\s+/u',
            ' ',
            trim($value)
        );

        if ($value === '') {
            return null;
        }

        return mb_strtoupper($value, 'UTF-8');
    }

    private function scalarTextOrNull(mixed $value, int $maxLength = 255): ?string
    {
        if ($value === null) {
            return null;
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

    private function integerOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $cleaned = str_replace(['$', ',', ' '], '', trim((string) $value));

        if (
            ! is_numeric($cleaned)
            || (float) $cleaned != (int) $cleaned
        ) {
            return null;
        }

        return (int) $cleaned;
    }

    private function decimalOrNull(mixed $value, int $precision = 4, float $maxAbs = 1e8): ?float
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return abs((float) $value) < $maxAbs ? round((float) $value, $precision) : null;
        }

        $cleaned = str_replace(['$', '%', ',', ' '], '', trim((string) $value));

        if ($cleaned === '' || ! is_numeric($cleaned)) {
            return null;
        }

        $num = (float) $cleaned;

        return abs($num) < $maxAbs ? round($num, $precision) : null;
    }
}
