<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VentasAnpact extends Model
{
    protected $table = 'ventas_anpact';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
        'id_registro',
        'fecha',
        'anio',
        'mes',
        'mes_numero',
        'segmento',
        'clase',
        'mayoreo',
        'menudeo',
    ];

    protected function casts(): array
    {
        return [
            'id_registro' => 'integer',
            'fecha' => 'date:Y-m-d',
            'anio' => 'integer',
            'mes_numero' => 'integer',
            'mayoreo' => 'integer',
            'menudeo' => 'integer',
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
