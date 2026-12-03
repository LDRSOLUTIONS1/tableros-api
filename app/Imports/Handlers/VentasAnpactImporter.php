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

class VentasAnpactImporter implements ExcelSourceImporter
{
    public function templateHeadings(): array
    {
        return [
            'id',
            'Fecha',
            'Año',
            'Mes',
            'mes_numero',
            'Segmento',
            'Clase',
            'Mayoreo',
            'Menudeo',
        ];
    }

    public function requiredHeadings(): array
    {
        return [
            'id',
            'fecha',
            'ano',
            'mes',
            'mes_numero',
            'segmento',
            'clase',
            'mayoreo',
            'menudeo',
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

            $data = [
                'id_registro' => $this->unsignedIntOrNull($row['id'] ?? null),
                'fecha' => $this->flexibleDateOrNull($row['fecha'] ?? null),
                'anio' => $this->smallIntOrNull($row['ano'] ?? null),
                'mes' => $this->cleanTextOrNull($row['mes'] ?? null, 30),
                'mes_numero' => $this->tinyIntOrNull($row['mes_numero'] ?? null),
                'segmento' => $this->cleanTextOrNull($row['segmento'] ?? null, 50),
                'clase' => $this->cleanTextOrNull($row['clase'] ?? null, 100),
                'mayoreo' => $this->signedIntOrNull($row['mayoreo'] ?? null),
                'menudeo' => $this->signedIntOrNull($row['menudeo'] ?? null),
            ];

            $rules = [
                'id_registro' => ['required', 'integer', 'min:1'],
                'fecha' => ['nullable', 'date_format:Y-m-d'],
                'anio' => ['nullable', 'integer', 'min:0'],
                'mes' => ['nullable', 'string', 'max:30'],
                'mes_numero' => ['nullable', 'integer', 'between:1,12'],
                'segmento' => ['nullable', 'string', 'max:50'],
                'clase' => ['nullable', 'string', 'max:100'],
                'mayoreo' => ['nullable', 'integer'],
                'menudeo' => ['nullable', 'integer'],
            ];

            $validator = Validator::make(
                $data,
                $rules,
                ExcelValidation::messages(),
                ['id_registro' => 'id', 'anio' => 'Año']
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

            $registroHash = hash(
                'sha256',
                json_encode(
                    ['id_registro' => (int) $data['id_registro']],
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
            'id_registro',
            'fecha',
            'anio',
            'mes',
            'mes_numero',
            'segmento',
            'clase',
            'mayoreo',
            'menudeo',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 500) as $chunk) {
            DB::table('ventas_anpact')->upsert(
                $chunk,
                ['registro_hash'],
                $updatedColumns
            );
        }

        return count($records);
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

    private function unsignedIntOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '' || ! is_numeric($value)) {
            return null;
        }

        $int = (int) $value;

        return ((float) $value == $int && $int >= 0) ? $int : null;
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

        foreach (['d/m/Y', 'j/n/Y', 'd-m-Y', 'Y-m-d', 'd/m/y'] as $format) {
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
