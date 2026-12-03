<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComparativosPesados extends Model
{
    protected $table = 'comparativos_pesados';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
        'codigo',
        'company',
        'model',
        'version',
        'year',
        'price',
        'bonus',
        'price_with_bonus',
        'precio_hp',
        'precio_lb_pie',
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
        'battery_capacity_kw_h',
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
        'range_precio',
        'charging_time_hrs',
        'payload_precio',
        'n_airbags',
        'n_adas',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'price' => 'decimal:2',
            'bonus' => 'decimal:2',
            'price_with_bonus' => 'decimal:2',
            'precio_hp' => 'decimal:2',
            'precio_lb_pie' => 'decimal:2',
            'range_precio' => 'decimal:2',
            'payload_precio' => 'decimal:2',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(
            ExcelImportVersion::class,
            'excel_import_version_id'
        );
    }
}
