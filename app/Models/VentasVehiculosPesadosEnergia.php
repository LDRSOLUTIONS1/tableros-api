<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VentasVehiculosPesadosEnergia extends Model
{
    protected $table = 'ventas_vehiculos_pesados_energia';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
        'tema',
        'anio',
        'mes',
        'mes_numero',
        'marca',
        'segmento',
        'fuente_energia',
        'ventas_menudeo',
        'ventas_mayoreo',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'mes_numero' => 'integer',
            'ventas_menudeo' => 'integer',
            'ventas_mayoreo' => 'integer',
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
