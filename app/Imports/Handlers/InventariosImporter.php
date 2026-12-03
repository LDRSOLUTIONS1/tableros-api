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

class InventariosImporter implements ExcelSourceImporter
{
    use TracksImportOccurrences;

    public function templateHeadings(): array
    {
        return [
            'DISTRIBUIDOR',
            'VIN',
            'MODELO',
            'AÑO',
            'TIPO',
            'ESTATUS ',
            'OBSERVACIONES',
            'FECHA DE FACTURACIÓN',
            'FOLIO FISCAL',
            'NOMBRE O RAZÓN SOCIAL',
            'R.F.C.',
            'DIRECCIÓN',
            'CODIGO POSTAL',
            'X',
            'Y',
            'TIPO DE PAGO',
            'INSTITUCIÓN',
            'ENGANCHE',
            'PLAZO',
            'NOMBRE DEL VENDEDOR',
            'MODELO HOMO',
            'MOTOR',
            'AÑO R',
            'MES R',
            'SEGMENTO',
            'SEGMENTO INEGI',
            'Modelo_de_unidad',
            'AÑO MODELO',
            '# VECES VIN',
            'CLAVE VEHICULAR',
            'MES_l',
        ];
    }

    public function requiredHeadings(): array
    {
        return [
            'distribuidor',
            'vin',
            'modelo',
            'ano',
            'tipo',
            'estatus',
            'observaciones',
            'fecha_de_facturacion',
            'folio_fiscal',
            'nombre_o_razon_social',
            'rfc',
            'direccion',
            'codigo_postal',
            'x',
            'y',
            'tipo_de_pago',
            'institucion',
            'enganche',
            'plazo',
            'nombre_del_vendedor',
            'modelo_homo',
            'motor',
            'ano_r',
            'mes_r',
            'segmento',
            'segmento_inegi',
            'modelo_de_unidad',
            'ano_modelo',
            'veces_vin',
            'clave_vehicular',
            'mes_l',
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
                'distribuidor' => $this->scalarTextOrNull($row['distribuidor'] ?? null, 150),
                'vin' => $this->scalarTextOrNull($row['vin'] ?? null, 30),
                'modelo' => $this->scalarTextOrNull($row['modelo'] ?? null, 100),
                'anio' => $this->smallIntOrNull($row['ano'] ?? null),
                'tipo' => $this->scalarTextOrNull($row['tipo'] ?? null, 100),
                'estatus' => $this->scalarTextOrNull($row['estatus'] ?? null, 100),
                'observaciones' => $this->scalarTextOrNull($row['observaciones'] ?? null, 255),
                'fecha_de_facturacion' => $this->flexibleDateOrNull($row['fecha_de_facturacion'] ?? null),
                'folio_fiscal' => $this->scalarTextOrNull($row['folio_fiscal'] ?? null, 100),
                'nombre_o_razon_social' => $this->scalarTextOrNull($row['nombre_o_razon_social'] ?? null, 255),
                'rfc' => $this->scalarTextOrNull($row['rfc'] ?? null, 50),
                'direccion' => $this->scalarTextOrNull($row['direccion'] ?? null, 300),
                'codigo_postal' => $this->scalarTextOrNull($row['codigo_postal'] ?? null, 30),
                'x' => $this->scalarTextOrNull($row['x'] ?? null, 50),
                'y' => $this->scalarTextOrNull($row['y'] ?? null, 50),
                'tipo_de_pago' => $this->scalarTextOrNull($row['tipo_de_pago'] ?? null, 100),
                'institucion' => $this->scalarTextOrNull($row['institucion'] ?? null, 150),
                'enganche' => $this->currencyDecimalOrNull($row['enganche'] ?? null),
                'plazo' => $this->scalarTextOrNull($row['plazo'] ?? null, 50),
                'nombre_del_vendedor' => $this->scalarTextOrNull($row['nombre_del_vendedor'] ?? null, 150),
                'modelo_homo' => $this->scalarTextOrNull($row['modelo_homo'] ?? null, 100),
                'motor' => $this->scalarTextOrNull($row['motor'] ?? null, 50),
                'anio_r' => $this->smallIntOrNull($row['ano_r'] ?? null),
                'mes_r' => $this->tinyIntOrNull($row['mes_r'] ?? null),
                'segmento' => $this->scalarTextOrNull($row['segmento'] ?? null, 50),
                'segmento_inegi' => $this->scalarTextOrNull($row['segmento_inegi'] ?? null, 50),
                'modelo_de_unidad' => $this->scalarTextOrNull($row['modelo_de_unidad'] ?? null, 100),
                'anio_modelo' => $this->smallIntOrNull($row['ano_modelo'] ?? null),
                'veces_vin' => $this->unsignedIntOrNull($row['veces_vin'] ?? null),
                'clave_vehicular' => $this->scalarTextOrNull($row['clave_vehicular'] ?? null, 30),
                'mes_l' => $this->scalarTextOrNull($row['mes_l'] ?? null, 30),
            ];

            $rules = [
                'distribuidor' => ['required', 'string', 'max:150'],
                'vin' => ['required', 'string', 'max:30'],
                'modelo' => ['nullable', 'string', 'max:100'],
                'anio' => ['nullable', 'integer', 'min:0'],
                'tipo' => ['nullable', 'string', 'max:100'],
                'estatus' => ['nullable', 'string', 'max:100'],
                'observaciones' => ['nullable', 'string', 'max:255'],
                'fecha_de_facturacion' => ['nullable', 'date_format:Y-m-d'],
                'folio_fiscal' => ['nullable', 'string', 'max:100'],
                'nombre_o_razon_social' => ['nullable', 'string', 'max:255'],
                'rfc' => ['nullable', 'string', 'max:50'],
                'direccion' => ['nullable', 'string', 'max:300'],
                'codigo_postal' => ['nullable', 'string', 'max:30'],
                'x' => ['nullable', 'string', 'max:50'],
                'y' => ['nullable', 'string', 'max:50'],
                'tipo_de_pago' => ['nullable', 'string', 'max:100'],
                'institucion' => ['nullable', 'string', 'max:150'],
                'enganche' => ['nullable', 'numeric'],
                'plazo' => ['nullable', 'string', 'max:50'],
                'nombre_del_vendedor' => ['nullable', 'string', 'max:150'],
                'modelo_homo' => ['nullable', 'string', 'max:100'],
                'motor' => ['nullable', 'string', 'max:50'],
                'anio_r' => ['nullable', 'integer', 'min:0'],
                'mes_r' => ['nullable', 'integer', 'between:1,12'],
                'segmento' => ['nullable', 'string', 'max:50'],
                'segmento_inegi' => ['nullable', 'string', 'max:50'],
                'modelo_de_unidad' => ['nullable', 'string', 'max:100'],
                'anio_modelo' => ['nullable', 'integer', 'min:0'],
                'veces_vin' => ['nullable', 'integer', 'min:0'],
                'clave_vehicular' => ['nullable', 'string', 'max:30'],
                'mes_l' => ['nullable', 'string', 'max:30'],
            ];

            $attributes = [
                'distribuidor' => 'distribuidor',
                'vin' => 'VIN',
                'anio' => 'año',
                'anio_r' => 'año R',
                'mes_r' => 'mes R',
                'anio_modelo' => 'año modelo',
                'veces_vin' => '# veces VIN',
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
                'anio_r' => $data['anio_r'],
                'mes_r' => $data['mes_r'],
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
            'distribuidor',
            'vin',
            'modelo',
            'anio',
            'tipo',
            'estatus',
            'observaciones',
            'fecha_de_facturacion',
            'folio_fiscal',
            'nombre_o_razon_social',
            'rfc',
            'direccion',
            'codigo_postal',
            'x',
            'y',
            'tipo_de_pago',
            'institucion',
            'enganche',
            'plazo',
            'nombre_del_vendedor',
            'modelo_homo',
            'motor',
            'anio_r',
            'mes_r',
            'segmento',
            'segmento_inegi',
            'modelo_de_unidad',
            'anio_modelo',
            'veces_vin',
            'clave_vehicular',
            'mes_l',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 300) as $chunk) {
            DB::table('inventarios')->upsert(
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

    private function currencyDecimalOrNull(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return abs((float) $value) < 1e12 ? round((float) $value, 2) : null;
        }

        $cleaned = str_replace(['$', ',', ' '], '', trim((string) $value));

        if ($cleaned === '' || ! is_numeric($cleaned)) {
            return null;
        }

        $num = (float) $cleaned;

        return abs($num) < 1e12 ? round($num, 2) : null;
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
        $candidates = [$text];

        if (preg_match('/\b(\d{1,2}[\/.\-]\d{1,2}[\/.\-]\d{2,4})\b/', $text, $matches)) {
            $candidates[] = $matches[1];
        }

        $formats = [
            'd/m/Y',
            'j/n/Y',
            'j/m/Y',
            'd/n/Y',
            'd.m.Y',
            'j.n.Y',
            'd-m-Y',
            'Y-m-d',
            'd/m/y',
        ];

        foreach (array_unique($candidates) as $candidate) {
            foreach ($formats as $format) {
                try {
                    $date = Carbon::createFromFormat('!'.$format, $candidate);
                } catch (Throwable) {
                    continue;
                }

                if ($date !== false && $date->format($format) === $candidate) {
                    return $date->format('Y-m-d');
                }
            }
        }

        return null;
    }
}
