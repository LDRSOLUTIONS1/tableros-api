<?php

namespace App\Imports\Handlers;

use App\Contracts\ExcelSourceImporter;
use App\Imports\Concerns\TracksImportOccurrences;
use App\Support\ExcelValidation;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class ProduccionPdnImporter implements ExcelSourceImporter
{
    use TracksImportOccurrences;

    public function templateHeadings(): array
    {
        return [
            'MODELO',
            'VIN',
            'COD_ORIGEN*',
            'EIN',
            'COLOR',
            'Fecha_Recepcion',
            'Fecha_Producción',
            'Mes_Prod',
            'AÑO',
            'MES',
            'Modelo.',
            'Producto',
            'Origen',
            'SEG_INEGI',
            'MOD_INEGI',
            'SEG_PN',
        ];
    }

    public function requiredHeadings(): array
    {
        return [
            'modelo',
            'vin',
            'cod_origen',
            'ein',
            'color',
            'fecha_recepcion',
            'fecha_produccion',
            'mes_prod',
            'ano',
            'mes',
            'modelo_2',
            'producto',
            'origen',
            'seg_inegi',
            'mod_inegi',
            'seg_pn',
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
                'modelo' => $this->scalarTextOrNull($row['modelo'] ?? null, 100),
                'vin' => $this->scalarTextOrNull($row['vin'] ?? null, 30),
                'cod_origen' => $this->scalarTextOrNull($row['cod_origen'] ?? null, 50),
                'ein' => $this->scalarTextOrNull($row['ein'] ?? null, 50),
                'color' => $this->scalarTextOrNull($row['color'] ?? null, 50),
                'fecha_recepcion' => $this->flexibleDateOrNull($row['fecha_recepcion'] ?? null),
                'fecha_produccion' => $this->flexibleDateOrNull($row['fecha_produccion'] ?? null),
                'mes_prod' => $this->flexibleDateOrNull($row['mes_prod'] ?? null),
                'anio' => $this->smallIntOrNull($row['ano'] ?? null),
                'mes' => $this->tinyIntOrNull($row['mes'] ?? null),
                'modelo_2' => $this->scalarTextOrNull($row['modelo_2'] ?? null, 100),
                'producto' => $this->scalarTextOrNull($row['producto'] ?? null, 100),
                'origen' => $this->scalarTextOrNull($row['origen'] ?? null, 50),
                'seg_inegi' => $this->scalarTextOrNull($row['seg_inegi'] ?? null, 50),
                'mod_inegi' => $this->scalarTextOrNull($row['mod_inegi'] ?? null, 50),
                'seg_pn' => $this->scalarTextOrNull($row['seg_pn'] ?? null, 50),
            ];

            $rules = [
                'modelo' => ['nullable', 'string', 'max:100'],
                'vin' => ['required', 'string', 'max:30'],
                'cod_origen' => ['nullable', 'string', 'max:50'],
                'ein' => ['nullable', 'string', 'max:50'],
                'color' => ['nullable', 'string', 'max:50'],
                'fecha_recepcion' => ['nullable', 'date_format:Y-m-d'],
                'fecha_produccion' => ['nullable', 'date_format:Y-m-d'],
                'mes_prod' => ['nullable', 'date_format:Y-m-d'],
                'anio' => ['nullable', 'integer', 'min:0'],
                'mes' => ['nullable', 'integer', 'between:1,12'],
                'modelo_2' => ['nullable', 'string', 'max:100'],
                'producto' => ['nullable', 'string', 'max:100'],
                'origen' => ['nullable', 'string', 'max:50'],
                'seg_inegi' => ['nullable', 'string', 'max:50'],
                'mod_inegi' => ['nullable', 'string', 'max:50'],
                'seg_pn' => ['nullable', 'string', 'max:50'],
            ];

            $attributes = [
                'vin' => 'VIN',
                'cod_origen' => 'COD_ORIGEN*',
                'ein' => 'EIN',
                'fecha_recepcion' => 'fecha de recepción',
                'fecha_produccion' => 'fecha de producción',
                'anio' => 'año',
                'modelo_2' => 'Modelo.',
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
                'vin' => $this->normalizeIdentityText($data['vin']),
                'cod_origen' => $this->normalizeIdentityText($data['cod_origen']),
                'fecha_produccion' => $data['fecha_produccion'],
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
            'modelo',
            'vin',
            'cod_origen',
            'ein',
            'color',
            'fecha_recepcion',
            'fecha_produccion',
            'mes_prod',
            'anio',
            'mes',
            'modelo_2',
            'producto',
            'origen',
            'seg_inegi',
            'mod_inegi',
            'seg_pn',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 400) as $chunk) {
            DB::table('produccion_pdn')->upsert(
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

        $text = preg_replace('/\s+/u', ' ', trim((string) $value));

        return $text === '' ? null : mb_substr($text, 0, $maxLength);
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

    private function flexibleDateOrNull(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (is_numeric($value)) {
            $serial = (float) $value;

            if ($serial < 1 || $serial > 73050) {
                return null;
            }

            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject($serial))
                    ->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        $text = trim((string) $value);
        $formats = [
            'd/m/Y',
            'j/n/Y',
            'j/m/Y',
            'd/n/Y',
            'd.m.Y',
            'd-m-Y',
            'Y-m-d',
            'd/m/y',
        ];

        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $text);
            } catch (Throwable) {
                continue;
            }

            if ($date !== false && $date->format($format) === $text) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }
}
