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

class RetailImporter implements ExcelSourceImporter
{
    use TracksImportOccurrences;

    public function templateHeadings(): array
    {
        return [
            'DISTRIBUIDOR',
            'VIN',
            'MODELO',
            'AÑO modelo',
            'TIPO',
            'ESTATUS ',
            'OBSERVACIONES',
            'FECHA DE FACTURACIÓN',
            'FOLIO FISCAL',
            'NOMBRE O RAZÓN SOCIAL',
            'R.F.C.',
            'DIRECCIÓN',
            'CODIGO POSTAL',
            'TELEFONO',
            'E-MAIL',
            'TIPO DE PAGO',
            'INSTITUCIÓN',
            'ENGANCHE',
            'PLAZO',
            'NOMBRE DEL VENDEDOR',
            'MODELO GEN',
            'MOTOR',
            'MES RETAIL',
            'Modelo de Unidad',
            'Modelo Generico',
            'Modelo_Comer',
            'SEGMENTO',
            'SEG EV',
            'Nombre Comercial',
            'Estado',
            'Mun',
            'SEG_INEGI',
            'MOD_INEGI',
            'AÑO2',
            'MES2',
            'NOMBRE_COMERCIAL',
            'Clave Vehicular',
            'Modelo',
            'Clase ANTPAC',
            'Segmento ANTPAC',
            'Origen VIN',
            'MES_L',
        ];
    }

    public function requiredHeadings(): array
    {
        return [
            'distribuidor',
            'vin',
            'modelo',
            'ano_modelo',
            'tipo',
            'estatus',
            'observaciones',
            'fecha_de_facturacion',
            'folio_fiscal',
            'nombre_o_razon_social',
            'rfc',
            'direccion',
            'codigo_postal',
            'telefono',
            'e_mail',
            'tipo_de_pago',
            'institucion',
            'enganche',
            'plazo',
            'nombre_del_vendedor',
            'modelo_gen',
            'motor',
            'mes_retail',
            'modelo_de_unidad',
            'modelo_generico',
            'modelo_comer',
            'segmento',
            'seg_ev',
            'nombre_comercial',
            'estado',
            'mun',
            'seg_inegi',
            'mod_inegi',
            'ano2',
            'mes2',
            'nombre_comercial_2',
            'clave_vehicular',
            'modelo_2',
            'clase_antpac',
            'segmento_antpac',
            'origen_vin',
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
                'anio_modelo' => $this->smallIntOrNull($row['ano_modelo'] ?? null),
                'tipo' => $this->scalarTextOrNull($row['tipo'] ?? null, 100),
                'estatus' => $this->scalarTextOrNull($row['estatus'] ?? null, 100),
                'observaciones' => $this->scalarTextOrNull($row['observaciones'] ?? null, 255),
                'fecha_de_facturacion' => $this->flexibleDateOrNull($row['fecha_de_facturacion'] ?? null),
                'folio_fiscal' => $this->scalarTextOrNull($row['folio_fiscal'] ?? null, 100),
                'nombre_o_razon_social' => $this->scalarTextOrNull($row['nombre_o_razon_social'] ?? null, 255),
                'rfc' => $this->scalarTextOrNull($row['rfc'] ?? null, 120),
                'direccion' => $this->scalarTextOrNull($row['direccion'] ?? null, 300),
                'codigo_postal' => $this->scalarTextOrNull($row['codigo_postal'] ?? null, 50),
                'telefono' => $this->scalarTextOrNull($row['telefono'] ?? null, 50),
                'e_mail' => $this->scalarTextOrNull($row['e_mail'] ?? null, 150),
                'tipo_de_pago' => $this->scalarTextOrNull($row['tipo_de_pago'] ?? null, 100),
                'institucion' => $this->scalarTextOrNull($row['institucion'] ?? null, 150),
                'enganche' => $this->currencyDecimalOrNull($row['enganche'] ?? null),
                'plazo' => $this->scalarTextOrNull($row['plazo'] ?? null, 50),
                'nombre_del_vendedor' => $this->scalarTextOrNull($row['nombre_del_vendedor'] ?? null, 150),
                'modelo_gen' => $this->scalarTextOrNull($row['modelo_gen'] ?? null, 100),
                'motor' => $this->scalarTextOrNull($row['motor'] ?? null, 50),
                'mes_retail' => $this->flexibleDateOrNull($row['mes_retail'] ?? null),
                'modelo_de_unidad' => $this->scalarTextOrNull($row['modelo_de_unidad'] ?? null, 100),
                'modelo_generico' => $this->scalarTextOrNull($row['modelo_generico'] ?? null, 100),
                'modelo_comer' => $this->scalarTextOrNull($row['modelo_comer'] ?? null, 100),
                'segmento' => $this->scalarTextOrNull($row['segmento'] ?? null, 50),
                'seg_ev' => $this->scalarTextOrNull($row['seg_ev'] ?? null, 50),
                'nombre_comercial' => $this->scalarTextOrNull($row['nombre_comercial'] ?? null, 100),
                'estado' => $this->scalarTextOrNull($row['estado'] ?? null, 100),
                'mun' => $this->scalarTextOrNull($row['mun'] ?? null, 100),
                'seg_inegi' => $this->scalarTextOrNull($row['seg_inegi'] ?? null, 50),
                'mod_inegi' => $this->scalarTextOrNull($row['mod_inegi'] ?? null, 50),
                'anio2' => $this->smallIntOrNull($row['ano2'] ?? null),
                'mes2' => $this->tinyIntOrNull($row['mes2'] ?? null),
                'nombre_comercial_2' => $this->scalarTextOrNull($row['nombre_comercial_2'] ?? null, 100),
                'clave_vehicular' => $this->scalarTextOrNull($row['clave_vehicular'] ?? null, 30),
                'modelo_anio' => $this->smallIntOrNull($row['modelo_2'] ?? null),
                'clase_antpac' => $this->scalarTextOrNull($row['clase_antpac'] ?? null, 50),
                'segmento_antpac' => $this->scalarTextOrNull($row['segmento_antpac'] ?? null, 50),
                'origen_vin' => $this->scalarTextOrNull($row['origen_vin'] ?? null, 50),
                'mes_l' => $this->scalarTextOrNull($row['mes_l'] ?? null, 30),
            ];

            $rules = [
                'distribuidor' => ['required', 'string', 'max:150'],
                'vin' => ['required', 'string', 'max:30'],
                'modelo' => ['nullable', 'string', 'max:100'],
                'anio_modelo' => ['nullable', 'integer', 'min:0'],
                'tipo' => ['nullable', 'string', 'max:100'],
                'estatus' => ['nullable', 'string', 'max:100'],
                'observaciones' => ['nullable', 'string', 'max:255'],
                'fecha_de_facturacion' => ['nullable', 'date_format:Y-m-d'],
                'folio_fiscal' => ['nullable', 'string', 'max:100'],
                'nombre_o_razon_social' => ['nullable', 'string', 'max:255'],
                'rfc' => ['nullable', 'string', 'max:120'],
                'direccion' => ['nullable', 'string', 'max:300'],
                'codigo_postal' => ['nullable', 'string', 'max:50'],
                'telefono' => ['nullable', 'string', 'max:50'],
                'e_mail' => ['nullable', 'string', 'max:150'],
                'tipo_de_pago' => ['nullable', 'string', 'max:100'],
                'institucion' => ['nullable', 'string', 'max:150'],
                'enganche' => ['nullable', 'numeric'],
                'plazo' => ['nullable', 'string', 'max:50'],
                'nombre_del_vendedor' => ['nullable', 'string', 'max:150'],
                'modelo_gen' => ['nullable', 'string', 'max:100'],
                'motor' => ['nullable', 'string', 'max:50'],
                'mes_retail' => ['nullable', 'date_format:Y-m-d'],
                'modelo_de_unidad' => ['nullable', 'string', 'max:100'],
                'modelo_generico' => ['nullable', 'string', 'max:100'],
                'modelo_comer' => ['nullable', 'string', 'max:100'],
                'segmento' => ['nullable', 'string', 'max:50'],
                'seg_ev' => ['nullable', 'string', 'max:50'],
                'nombre_comercial' => ['nullable', 'string', 'max:100'],
                'estado' => ['nullable', 'string', 'max:100'],
                'mun' => ['nullable', 'string', 'max:100'],
                'seg_inegi' => ['nullable', 'string', 'max:50'],
                'mod_inegi' => ['nullable', 'string', 'max:50'],
                'anio2' => ['nullable', 'integer', 'min:0'],
                'mes2' => ['nullable', 'integer', 'between:1,12'],
                'nombre_comercial_2' => ['nullable', 'string', 'max:100'],
                'clave_vehicular' => ['nullable', 'string', 'max:30'],
                'modelo_anio' => ['nullable', 'integer', 'min:0'],
                'clase_antpac' => ['nullable', 'string', 'max:50'],
                'segmento_antpac' => ['nullable', 'string', 'max:50'],
                'origen_vin' => ['nullable', 'string', 'max:50'],
                'mes_l' => ['nullable', 'string', 'max:30'],
            ];

            $attributes = [
                'distribuidor' => 'distribuidor',
                'vin' => 'VIN',
                'anio_modelo' => 'año modelo',
                'anio2' => 'AÑO2',
                'mes2' => 'MES2',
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
                'anio2' => $data['anio2'],
                'mes2' => $data['mes2'],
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
            'anio_modelo',
            'tipo',
            'estatus',
            'observaciones',
            'fecha_de_facturacion',
            'folio_fiscal',
            'nombre_o_razon_social',
            'rfc',
            'direccion',
            'codigo_postal',
            'telefono',
            'e_mail',
            'tipo_de_pago',
            'institucion',
            'enganche',
            'plazo',
            'nombre_del_vendedor',
            'modelo_gen',
            'motor',
            'mes_retail',
            'modelo_de_unidad',
            'modelo_generico',
            'modelo_comer',
            'segmento',
            'seg_ev',
            'nombre_comercial',
            'estado',
            'mun',
            'seg_inegi',
            'mod_inegi',
            'anio2',
            'mes2',
            'nombre_comercial_2',
            'clave_vehicular',
            'modelo_anio',
            'clase_antpac',
            'segmento_antpac',
            'origen_vin',
            'mes_l',
            'excel_import_version_id',
            'updated_at',
        ];

        foreach (array_chunk(array_values($records), 250) as $chunk) {
            DB::table('retail')->upsert(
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
