<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AvancesBaseLigeros extends Model
{
    protected $table = 'avances_base_ligeros';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
        'hoja',
        'tema',
        'anio',
        'mes',
        'mes_numero',
        'marca',
        'modelo',
        'tipo',
        'segmento_inegi',
        'origen',
        'pais_origen',
        'cantidad',
        'mercado_inegi',
        'marca_mercado_foton',
        'unidad_foton_inegi',
        'seg_pv',
        'ventas',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'mes_numero' => 'integer',
            'cantidad' => 'integer',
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
