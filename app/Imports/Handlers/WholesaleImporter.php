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

class WholesaleImporter implements ExcelSourceImporter
{
    use TracksImportOccurrences;

    public function templateHeadings(): array
    {
        return [
            'fecha_de_creacion',
            'año',
            'mes',
            'cliente',
            'vin_relacionado',
            'número_de_motor',
            'año_unidad',
            'modelo_de_unidad',
            'Modelo Generico',
            'Modelo_Comer',
            'XX',
            'reporte_inegi',
            'mercado_inegi',
            'Seg anpact',
            'segmento',
            'pbv',
            'clase',
            'combustible',
            'Urban',
            'Columna1',
            'Origen V',
            'Segmento',
            'Seg Comer',
            'Nombre Comercial',
            'Estado',
            'Mun',
            'SEG_BP2026',
            'NOMBRE_COMER',
            'MODELO',
            'Clave Vehicular',
            'Origen VIN',
            'mes_m',
        ];
    }

    public function requiredHeadings(): array
    {
        return [
            'fecha_de_creacion',
            'ano',
            'mes',
            'cliente',
            'vin_relacionado',
            'numero_de_motor',
            'ano_unidad',
            'modelo_de_unidad',
            'modelo_generico',
            'modelo_comer',
            'xx',
            'reporte_inegi',
            'mercado_inegi',
            'seg_anpact',
            'segmento',
            'pbv',
            'clase',
            'combustible',
            'urban',
            'columna1',
            'origen_v',
            'segmento_2',
            'seg_comer',
            'nombre_comercial',
            'estado',
            'mun',
            'seg_bp2026',
            'nombre_comer',
            'modelo',
            'clave_vehicular',
            'origen_vin',
            'mes_m',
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
                'fecha_de_creacion' => $this->flexibleDateTimeOrNull($row['fecha_de_creacion'] ?? null),
                'anio' => $this->smallIntOrNull($row['ano'] ?? null),
                'mes' => $this->tinyIntOrNull($row['mes'] ?? null),
                'cliente' => $this->scalarTextOrNull($row['cliente'] ?? null, 150),
                'vin_relacionado' => $this->scalarTextOrNull($row['vin_relacionado'] ?? null, 30),
                'numero_de_motor' => $this->scalarTextOrNull($row['numero_de_motor'] ?? null, 50),
                'anio_unidad' => $this->smallIntOrNull($row['ano_unidad'] ?? null),
                'modelo_de_unidad' => $this->scalarTextOrNull($row['modelo_de_unidad'] ?? null, 100),
                'modelo_generico' => $this->scalarTextOrNull($row['modelo_generico'] ?? null, 100),
                'modelo_comer' => $this->scalarTextOrNull($row['modelo_comer'] ?? null, 100),
                'xx' => $this->scalarTextOrNull($row['xx'] ?? null, 100),
                'reporte_inegi' => $this->scalarTextOrNull($row['reporte_inegi'] ?? null, 100),
                'mercado_inegi' => $this->scalarTextOrNull($row['mercado_inegi'] ?? null, 100),
                'seg_anpact' => $this->scalarTextOrNull($row['seg_anpact'] ?? null, 50),
                'segmento' => $this->scalarTextOrNull($row['segmento'] ?? null, 50),
                'pbv' => $this->unsignedIntOrNull($row['pbv'] ?? null),
                'clase' => $this->scalarTextOrNull($row['clase'] ?? null, 50),
                'combustible' => $this->scalarTextOrNull($row['combustible'] ?? null, 30),
                'urban' => $this->scalarTextOrNull($row['urban'] ?? null, 50),
                'columna1' => $this->scalarTextOrNull($row['columna1'] ?? null, 50),
                'origen_v' => $this->scalarTextOrNull($row['origen_v'] ?? null, 50),
                'segmento_2' => $this->scalarTextOrNull($row['segmento_2'] ?? null, 50),
                'seg_comer' => $this->scalarTextOrNull($row['seg_comer'] ?? null, 50),
                'nombre_comercial' => $this->scalarTextOrNull($row['nombre_comercial'] ?? null, 100),
                'estado' => $this->scalarTextOrNull($row['estado'] ?? null, 100),
                'mun' => $this->scalarTextOrNull($row['mun'] ?? null, 100),
                'seg_bp2026' => $this->scalarTextOrNull($row['seg_bp2026'] ?? null, 50),
                'nombre_comer' => $this->scalarTextOrNull($row['nombre_comer'] ?? null, 30),
                'modelo' => $this->smallIntOrNull($row['modelo'] ?? null),
                'clave_vehicular' => $this->scalarTextOrNull($row['clave_vehicular'] ?? null, 30),
                'origen_vin' => $this->scalarTextOrNull($row['origen_vin'] ?? null, 50),
                'mes_m' => $this->scalarTextOrNull($row['mes_m'] ?? null, 30),
            ];

            $rules = [
                'fecha_de_creacion' => ['nullable', 'date_format:Y-m-d H:i:s'],
                'anio' => ['nullable', 'integer', 'min:0'],
                'mes' => ['nullable', 'integer', 'between:1,12'],
                'cliente' => ['nullable', 'string', 'max:150'],
                'vin_relacionado' => ['required', 'string', 'max:30'],
                'numero_de_motor' => ['nullable', 'string', 'max:50'],
                'anio_unidad' => ['nullable', 'integer', 'min:0'],
                'modelo_de_unidad' => ['nullable', 'string', 'max:100'],
                'modelo_generico' => ['nullable', 'string', 'max:100'],
                'modelo_comer' => ['nullable', 'string', 'max:100'],
                'xx' => ['nullable', 'string', 'max:100'],
                'reporte_inegi' => ['nullable', 'string', 'max:100'],
                'mercado_inegi' => ['nullable', 'string', 'max:100'],
                'seg_anpact' => ['nullable', 'string', 'max:50'],
                'segmento' => ['nullable', 'string', 'max:50'],
                'pbv' => ['nullable', 'integer', 'min:0'],
                'clase' => ['nullable', 'string', 'max:50'],
                'combustible' => ['nullable', 'string', 'max:30'],
                'urban' => ['nullable', 'string', 'max:50'],
                'columna1' => ['nullable', 'string', 'max:50'],
                'origen_v' => ['nullable', 'string', 'max:50'],
                'segmento_2' => ['nullable', 'string', 'max:50'],
                'seg_comer' => ['nullable', 'string', 'max:50'],
                'nombre_comercial' => ['nullable', 'string', 'max:100'],
                'estado' => ['nullable', 'string', 'max:100'],
                'mun' => ['nullable', 'string', 'max:100'],
                'seg_bp2026' => ['nullable', 'string', 'max:50'],
                'nombre_comer' => ['nullable', 'string', 'max:30'],
                'modelo' => ['nullable', 'integer', 'min:0'],
                'clave_vehicular' => ['nullable', 'string', 'max:30'],
                'origen_vin' => ['nullable', 'string', 'max:50'],
                'mes_m' => ['nullable', 'string', 'max:30'],
            ];

            $attributes = [
                'vin_relacionado' => 'VIN relacionado',
                'anio' => 'año',
                'anio_unidad' => 'año unidad',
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
                'vin_relacionado' => $this->normalizeIdentityText($data['vin_relacionado']),
                'anio' => $data['anio'],
                'mes' => $data['mes'],
                'cliente' => $this->normalizeIdentityText($data['cliente']),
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
            'fecha_de_creacion',
            'anio',
            'mes',
            'cliente',
            'vin_relacionado',
            'numero_de_motor',
            'anio_unidad',
            'modelo_de_unidad',
            'modelo_generico',
            'modelo_comer',
            'xx',
            'reporte_inegi',
            'mercado_inegi',
            'seg_anpact',
            'segmento',
            'pbv',
            'clase',
            'combustible',
            'urban',
            'columna1',
            'origen_v',
            'segmento_2',
            'seg_comer',
            'nombre_comercial',
            'estado',
            'mun',
            'seg_bp2026',
            'nombre_comer',
            'modelo',
            'clave_vehicular',
            'origen_vin',
            'mes_m',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 300) as $chunk) {
            DB::table('wholesale')->upsert(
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

    private function unsignedIntOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '' || ! is_numeric($value)) {
            return null;
        }

        $int = (int) $value;

        if ((float) $value != $int || $int < 0) {
            return null;
        }

        return $int;
    }

    private function flexibleDateTimeOrNull(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d H:i:s');
        }

        if (is_numeric($value)) {
            $serial = (float) $value;

            if ($serial < 1 || $serial > 73050) {
                return null;
            }

            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject($serial))
                    ->format('Y-m-d H:i:s');
            } catch (Throwable) {
                return null;
            }
        }

        $text = trim((string) $value);
        $formatsWithTime = [
            'd/m/Y H:i:s',
            'd/m/Y H:i',
            'Y-m-d H:i:s',
            'Y-m-d H:i',
            'd-m-Y H:i:s',
        ];

        foreach ($formatsWithTime as $format) {
            try {
                $date = Carbon::createFromFormat($format, $text);
            } catch (Throwable) {
                continue;
            }

            if ($date !== false && $date->format($format) === $text) {
                return $date->format('Y-m-d H:i:s');
            }
        }

        $dateOnlyFormats = [
            'd/m/Y',
            'j/n/Y',
            'd-m-Y',
            'Y-m-d',
        ];

        foreach ($dateOnlyFormats as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $text);
            } catch (Throwable) {
                continue;
            }

            if ($date !== false && $date->format($format) === $text) {
                return $date->format('Y-m-d H:i:s');
            }
        }

        return null;
    }
}
