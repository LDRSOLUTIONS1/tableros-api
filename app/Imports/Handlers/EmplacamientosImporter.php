<?php

namespace App\Imports\Handlers;

use App\Contracts\ExcelSourceImporter;
use App\Support\ExcelValidation;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class EmplacamientosImporter implements ExcelSourceImporter
{
    public function templateHeadings(): array
    {
        return [
            'Empresa',
            'RFC',
            'id',
            'Estado',
            'Departamento',
            'Registro',
            'Modelo',
            'Marca',
            'Clase',
            'Estructura',
        ];
    }

    public function requiredHeadings(): array
    {
        return [
            'empresa',
            'rfc',
            'id',
            'estado',
            'departamento',
            'registro',
            'modelo',
            'marca',
            'clase',
            'estructura',
        ];
    }

    public function import(Collection $rows, int $versionId): int
    {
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

            $rawRegistro = $row['registro'] ?? null;

            $data = [
                'empresa' => $this->textOrNull($row['empresa'] ?? null),
                'rfc' => $this->textOrNull($row['rfc'] ?? null),
                'id_registro' => $this->integerOrNull($row['id'] ?? null),
                'estado' => $this->textOrNull($row['estado'] ?? null),
                'departamento' => $this->textOrNull($row['departamento'] ?? null),
                'registro' => $this->dateOrNull($rawRegistro),
                'modelo' => $this->integerOrNull($row['modelo'] ?? null),
                'marca' => $this->textOrNull($row['marca'] ?? null),
                'clase' => $this->textOrNull($row['clase'] ?? null),
                'estructura' => $this->textOrNull($row['estructura'] ?? null),
            ];

            // Vía rápida para archivos masivos (500k+ filas): evita instanciar
            // Validator::make() en cada fila válida y conserva mensajes idénticos si falla.
            $rawRegistroHasText = $data['registro'] === null && $this->textOrNull($rawRegistro) !== null;
            $isValidFast = $data['id_registro'] !== null
                && $data['id_registro'] >= 1
                && ! $rawRegistroHasText
                && ($data['modelo'] === null || ($data['modelo'] >= 1900 && $data['modelo'] <= 2100))
                && ($data['empresa'] === null || mb_strlen($data['empresa']) <= 255)
                && ($data['rfc'] === null || mb_strlen($data['rfc']) <= 50)
                && ($data['estado'] === null || mb_strlen($data['estado']) <= 100)
                && ($data['departamento'] === null || mb_strlen($data['departamento']) <= 150)
                && ($data['marca'] === null || mb_strlen($data['marca']) <= 100)
                && ($data['clase'] === null || mb_strlen($data['clase']) <= 150)
                && ($data['estructura'] === null || mb_strlen($data['estructura']) <= 100);

            if (! $isValidFast) {
                $rules = [
                    'empresa' => ['nullable', 'string', 'max:255'],
                    'rfc' => ['nullable', 'string', 'max:50'],
                    'id_registro' => ['required', 'integer', 'min:1'],
                    'estado' => ['nullable', 'string', 'max:100'],
                    'departamento' => ['nullable', 'string', 'max:150'],
                    'registro' => ['nullable', 'date_format:Y-m-d'],
                    'modelo' => ['nullable', 'integer', 'between:1900,2100'],
                    'marca' => ['nullable', 'string', 'max:100'],
                    'clase' => ['nullable', 'string', 'max:150'],
                    'estructura' => ['nullable', 'string', 'max:100'],
                ];

                $attributes = [
                    'empresa' => 'empresa',
                    'rfc' => 'RFC',
                    'id_registro' => 'id',
                    'estado' => 'estado',
                    'departamento' => 'departamento',
                    'registro' => 'registro',
                    'modelo' => 'modelo',
                    'marca' => 'marca',
                    'clase' => 'clase',
                    'estructura' => 'estructura',
                ];

                $validator = Validator::make(
                    $data,
                    $rules,
                    ExcelValidation::messages(),
                    $attributes
                );

                // Fecha con valor pero no interpretable.
                $validator->after(function ($validator) use ($rawRegistroHasText) {
                    if ($rawRegistroHasText) {
                        $validator->errors()->add(
                            'registro',
                            'El campo registro debe ser una fecha válida (dd/mm/aaaa).'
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
            }

            $identity = [
                'id_registro' => (int) $data['id_registro'],
            ];

            $registroHash = hash(
                'sha256',
                json_encode(
                    $identity,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                )
            );

            // Si el id se repite dentro del mismo archivo, prevalece la última fila.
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
            'empresa',
            'rfc',
            'id_registro',
            'estado',
            'departamento',
            'registro',
            'modelo',
            'marca',
            'clase',
            'estructura',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 500) as $chunk) {
            DB::table('emplacamientos')->upsert(
                $chunk,
                ['registro_hash'],
                $updatedColumns
            );
        }

        return count($records);
    }

    private function textOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/\s+/u', ' ', trim((string) $value));

        return $value === '' ? null : $value;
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

    /**
     * Acepta fechas seriales de Excel (ej. 42611) o texto dd/mm/aaaa, dd-mm-aaaa, aaaa-mm-dd.
     */
    private function dateOrNull(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))
                    ->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        $value = trim((string) $value);

        $formats = [
            'd/m/Y',
            'j/n/Y',
            'j/m/Y',
            'd/n/Y',
            'd-m-Y',
            'j-n-Y',
            'Y-m-d',
            'd/m/y',
            'd/m/Y H:i:s',
            'Y-m-d H:i:s',
            'd-m-Y H:i:s',
        ];

        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value);
            } catch (Throwable) {
                continue;
            }

            if ($date !== false && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }
}
