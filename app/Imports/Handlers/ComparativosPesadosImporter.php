<?php

namespace App\Imports\Handlers;

use App\Contracts\ExcelSourceImporter;
use App\Contracts\FormatsExcelHeadings;
use App\Support\ExcelValidation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ComparativosPesadosImporter implements ExcelSourceImporter, FormatsExcelHeadings
{
    private const HEADING_ALIASES = [
        '$/hp' => 'price_per_hp',
        '$/lb-pie' => 'price_per_lb_pie',
        'batterycapacity(kw/h)' => 'battery_capacity_kwh',
        'range$' => 'range_price',
        'chargingtime(hrs)' => 'charging_time_hours',
        'payloadcapacity/$' => 'payload_per_dollar',
        'n.airbags' => 'n_airbags',
        'n.adas' => 'n_adas',
    ];

    public function formatHeading(mixed $value, int|string|null $key): mixed
    {
        if ($value === null || trim((string) $value) === '') {
            return $key;
        }

        $heading = trim((string) $value);
        $lookup = mb_strtolower(preg_replace('/\s+/u', '', $heading), 'UTF-8');

        return self::HEADING_ALIASES[$lookup] ?? Str::slug($heading, '_');
    }

    public function templateHeadings(): array
    {
        return [
            'ID',
            'Company',
            'Model',
            'Version',
            'Year',
            'Price',
            'Bonus',
            'Price_With_Bonus',
            '$/HP',
            '$/LB-PIE',
            'Market_Share_By_Segment',
            'Foton',
            'Origin',
            'Avaliable',
            'Segment',
            'Sub Segment',
            'Bodywork',
            'Drive',
            'Energy System',
            'Engine_Brand',
            'Engine_Baterry',
            'Displacement',
            'Battery Capacity (kW/h)',
            'Transmission',
            'Transmission_Model',
            'Overdrive',
            'Last Gear Relationship',
            'Turbo',
            'Autonomy',
            'Aceleration Time',
            'Maximum Speed',
            'HP',
            'LB-FT',
            'Long',
            'Tank',
            'Payload Capacity',
            'Towing Capacity',
            'Seats',
            'Vol M3',
            'Class',
            'GWV',
            'Emission Standard',
            'Tags',
            'Range',
            'Range$',
            'Charging Time (Hrs)',
            'Payload Capacity/$',
            'N.Airbags',
            'N.ADAS',
        ];
    }

    public function requiredHeadings(): array
    {
        return [
            'id',
            'company',
            'model',
            'version',
            'year',
            'price',
            'bonus',
            'price_with_bonus',
            'price_per_hp',
            'price_per_lb_pie',
            'market_share_by_segment',
            'foton',
            'origin',
            'avaliable',
            'segment',
            'sub_segment',
            'bodywork',
            'drive',
            'energy_system',
            'engine_brand',
            'engine_baterry',
            'displacement',
            'battery_capacity_kwh',
            'transmission',
            'transmission_model',
            'overdrive',
            'last_gear_relationship',
            'turbo',
            'autonomy',
            'aceleration_time',
            'maximum_speed',
            'hp',
            'lb_ft',
            'long',
            'tank',
            'payload_capacity',
            'towing_capacity',
            'seats',
            'vol_m3',
            'class',
            'gwv',
            'emission_standard',
            'tags',
            'range',
            'range_price',
            'charging_time_hours',
            'payload_per_dollar',
            'n_airbags',
            'n_adas',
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
                'codigo' => $this->scalarTextOrNull($row['id'] ?? null, 50),
                'company' => $this->scalarTextOrNull($row['company'] ?? null, 150),
                'model' => $this->scalarTextOrNull($row['model'] ?? null, 150),
                'version' => $this->scalarTextOrNull($row['version'] ?? null, 150),
                'year' => $this->smallIntOrNull($row['year'] ?? null),
                'price' => $this->decimalOrNull($row['price'] ?? null),
                'bonus' => $this->decimalOrNull($row['bonus'] ?? null),
                'price_with_bonus' => $this->decimalOrNull($row['price_with_bonus'] ?? null),
                'precio_hp' => $this->decimalOrNull($row['price_per_hp'] ?? null),
                'precio_lb_pie' => $this->decimalOrNull($row['price_per_lb_pie'] ?? null),
                'market_share_by_segment' => $this->scalarTextOrNull($row['market_share_by_segment'] ?? null, 100),
                'foton' => $this->scalarTextOrNull($row['foton'] ?? null, 150),
                'origin' => $this->scalarTextOrNull($row['origin'] ?? null, 100),
                'avaliable' => $this->scalarTextOrNull($row['avaliable'] ?? null, 100),
                'segment' => $this->scalarTextOrNull($row['segment'] ?? null, 100),
                'sub_segment' => $this->scalarTextOrNull($row['sub_segment'] ?? null, 100),
                'bodywork' => $this->scalarTextOrNull($row['bodywork'] ?? null, 100),
                'drive' => $this->scalarTextOrNull($row['drive'] ?? null, 50),
                'energy_system' => $this->scalarTextOrNull($row['energy_system'] ?? null, 50),
                'engine_brand' => $this->scalarTextOrNull($row['engine_brand'] ?? null, 150),
                'engine_baterry' => $this->scalarTextOrNull($row['engine_baterry'] ?? null, 255),
                'displacement' => $this->scalarTextOrNull($row['displacement'] ?? null, 50),
                'battery_capacity_kw_h' => $this->scalarTextOrNull($row['battery_capacity_kwh'] ?? null, 50),
                'transmission' => $this->scalarTextOrNull($row['transmission'] ?? null, 100),
                'transmission_model' => $this->scalarTextOrNull($row['transmission_model'] ?? null, 150),
                'overdrive' => $this->scalarTextOrNull($row['overdrive'] ?? null, 50),
                'last_gear_relationship' => $this->scalarTextOrNull($row['last_gear_relationship'] ?? null, 100),
                'turbo' => $this->scalarTextOrNull($row['turbo'] ?? null, 50),
                'autonomy' => $this->scalarTextOrNull($row['autonomy'] ?? null, 50),
                'aceleration_time' => $this->scalarTextOrNull($row['aceleration_time'] ?? null, 50),
                'maximum_speed' => $this->scalarTextOrNull($row['maximum_speed'] ?? null, 50),
                'hp' => $this->scalarTextOrNull($row['hp'] ?? null, 50),
                'lb_ft' => $this->scalarTextOrNull($row['lb_ft'] ?? null, 50),
                'long' => $this->scalarTextOrNull($row['long'] ?? null, 50),
                'tank' => $this->scalarTextOrNull($row['tank'] ?? null, 50),
                'payload_capacity' => $this->scalarTextOrNull($row['payload_capacity'] ?? null, 50),
                'towing_capacity' => $this->scalarTextOrNull($row['towing_capacity'] ?? null, 50),
                'seats' => $this->scalarTextOrNull($row['seats'] ?? null, 50),
                'vol_m3' => $this->scalarTextOrNull($row['vol_m3'] ?? null, 50),
                'class' => $this->scalarTextOrNull($row['class'] ?? null, 100),
                'gwv' => $this->scalarTextOrNull($row['gwv'] ?? null, 50),
                'emission_standard' => $this->scalarTextOrNull($row['emission_standard'] ?? null, 100),
                'tags' => $this->scalarTextOrNull($row['tags'] ?? null, 255),
                'range' => $this->scalarTextOrNull($row['range'] ?? null, 100),
                'range_precio' => $this->decimalOrNull($row['range_price'] ?? null),
                'charging_time_hrs' => $this->scalarTextOrNull($row['charging_time_hours'] ?? null, 50),
                'payload_precio' => $this->decimalOrNull($row['payload_per_dollar'] ?? null),
                'n_airbags' => $this->scalarTextOrNull($row['n_airbags'] ?? null, 50),
                'n_adas' => $this->scalarTextOrNull($row['n_adas'] ?? null, 100),
            ];

            $rules = [
                'company' => ['required', 'string', 'max:150'],
                'codigo' => ['nullable', 'string', 'max:50'],
            ];

            $validator = Validator::make(
                $data,
                $rules,
                ExcelValidation::messages(),
                ['company' => 'Company', 'codigo' => 'ID']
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

            $baseIdentity = $data['codigo'] !== null
                ? ['codigo' => $this->normalizeIdentityText($data['codigo'])]
                : [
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

        $updatedColumns = array_merge(array_keys($data), [
            'excel_import_version_id',
            'updated_at',
        ]);

        foreach (array_chunk(array_values($records), 200) as $chunk) {
            DB::table('comparativos_pesados')->upsert(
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

        $text = str_ireplace(['_x000D_', '_x000A_'], '', (string) $value);
        $text = preg_replace('/\s+/u', ' ', trim($text));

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

    private function decimalOrNull(mixed $value): ?float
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
}
