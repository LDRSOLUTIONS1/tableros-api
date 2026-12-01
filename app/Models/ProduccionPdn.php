<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProduccionPdn extends Model
{
    protected $table = 'produccion_pdn';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
        'modelo',
        'vin',
        'cod_origen',
        'ein',
        'color',
        'fecha_recepcion',
        'fecha_produccion',
        'mes_prod',
        'anio',
        'mes',
        'modelo_2',
        'producto',
        'origen',
        'seg_inegi',
        'mod_inegi',
        'seg_pn',
    ];

    protected function casts(): array
    {
        return [
            'fecha_recepcion' => 'date:Y-m-d',
            'fecha_produccion' => 'date:Y-m-d',
            'mes_prod' => 'date:Y-m-d',
            'anio' => 'integer',
            'mes' => 'integer',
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
