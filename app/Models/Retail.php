<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Retail extends Model
{
    protected $table = 'retail';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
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
    ];

    protected function casts(): array
    {
        return [
            'anio_modelo' => 'integer',
            'fecha_de_facturacion' => 'date:Y-m-d',
            'enganche' => 'decimal:2',
            'mes_retail' => 'date:Y-m-d',
            'anio2' => 'integer',
            'mes2' => 'integer',
            'modelo_anio' => 'integer',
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
