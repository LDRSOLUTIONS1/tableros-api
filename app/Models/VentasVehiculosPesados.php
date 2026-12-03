<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VentasVehiculosPesados extends Model
{
    protected $table = 'ventas_vehiculos_pesados';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
        'tema',
        'anio',
        'mes',
        'marca',
        'segmento',
        'clase',
        'menudeo',
        'mayoreo',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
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
