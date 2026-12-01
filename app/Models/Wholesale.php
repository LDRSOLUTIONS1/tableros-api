<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wholesale extends Model
{
    protected $table = 'wholesale';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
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
    ];

    protected function casts(): array
    {
        return [
            'fecha_de_creacion' => 'datetime:Y-m-d H:i:s',
            'anio' => 'integer',
            'mes' => 'integer',
            'anio_unidad' => 'integer',
            'pbv' => 'integer',
            'modelo' => 'integer',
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
