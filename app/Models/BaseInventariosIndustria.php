<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BaseInventariosIndustria extends Model
{
    protected $table = 'base_inventarios_industria';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
        'hoja',
        'tema',
        'anio',
        'mes',
        'mes_numero',
        'marca',
        'segmento',
        'clase',
        'pais_origen',
        'pais_destino',
        'unidades',
        'menudeo',
        'mayoreo',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'mes_numero' => 'integer',
            'unidades' => 'integer',
            'menudeo' => 'integer',
            'mayoreo' => 'integer',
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
