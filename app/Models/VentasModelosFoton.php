<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VentasModelosFoton extends Model
{
    protected $table = 'ventas_modelos_foton';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
        'id_registro',
        'fecha_de_creacion',
        'anio',
        'mes',
        'mes_numero',
        'marca',
        'tipo_venta',
        'modelo_unidad',
        'modelo_generico',
        'modelo_detalle',
        'modelo_inegi',
        'nombre_comercial',
        'ventas',
        'clase',
        'segmento',
    ];

    protected function casts(): array
    {
        return [
            'id_registro' => 'integer',
            'fecha_de_creacion' => 'date:Y-m-d',
            'anio' => 'integer',
            'mes_numero' => 'integer',
            'ventas' => 'integer',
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
