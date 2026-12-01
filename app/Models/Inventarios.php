<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventarios extends Model
{
    protected $table = 'inventarios';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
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
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'fecha_de_facturacion' => 'date:Y-m-d',
            'enganche' => 'decimal:2',
            'anio_r' => 'integer',
            'mes_r' => 'integer',
            'anio_modelo' => 'integer',
            'veces_vin' => 'integer',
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
