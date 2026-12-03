<?php

namespace App\Imports\Handlers;

use App\Contracts\ExcelSourceImporter;
use App\Support\ExcelValidation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ImagenesPesadosImporter implements ExcelSourceImporter
{
    public function templateHeadings(): array
    {
        return [
            'Company',
            'Model',
            'Version',
            'Foton',
            'ImageURL',
            'ImageLogo',
        ];
    }

    public function requiredHeadings(): array
    {
        return [
            'company',
            'model',
            'version',
            'foton',
            'imageurl',
            'imagelogo',
        ];
    }

    public function import(Collection $rows, int $versionId): int
    {
        $records = [];
        $occurrences = [];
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
                'company' => $this->scalarTextOrNull($row['company'] ?? null, 150),
                'model' => $this->scalarTextOrNull($row['model'] ?? null, 150),
                'version' => $this->scalarTextOrNull($row['version'] ?? null, 150),
                'foton' => $this->scalarTextOrNull($row['foton'] ?? null, 150),
                'image_url' => $this->scalarTextOrNull($row['imageurl'] ?? null, 500),
                'image_logo' => $this->scalarTextOrNull($row['imagelogo'] ?? null, 500),
            ];

            $rules = [
                'company' => ['required', 'string', 'max:150'],
                'model' => ['nullable', 'string', 'max:150'],
                'version' => ['nullable', 'string', 'max:150'],
                'foton' => ['nullable', 'string', 'max:150'],
                'image_url' => ['nullable', 'string', 'max:500'],
                'image_logo' => ['nullable', 'string', 'max:500'],
            ];

            $validator = Validator::make(
                $data,
                $rules,
                ExcelValidation::messages(),
                ['company' => 'Company']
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
                'company' => $this->normalizeIdentityText($data['company']),
                'model' => $this->normalizeIdentityText($data['model']),
                'version' => $this->normalizeIdentityText($data['version']),
                'foton' => $this->normalizeIdentityText($data['foton']),
            ];

            $baseKey = json_encode(
                $baseIdentity,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );

            $occurrences[$baseKey] = ($occurrences[$baseKey] ?? 0) + 1;

            $identity = array_merge($baseIdentity, [
                'ocurrencia' => $occurrences[$baseKey],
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
            'company',
            'model',
            'version',
            'foton',
            'image_url',
            'image_logo',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 400) as $chunk) {
            DB::table('imagenes_pesados')->upsert(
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

    private function scalarTextOrNull(mixed $value, int $maxLength = 500): ?string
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
}
