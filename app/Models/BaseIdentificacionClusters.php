<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BaseIdentificacionClusters extends Model
{
    protected $table = 'base_identificacion_clusters';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
        'fabricante',
        'pais',
        'colonia',
        'cp',
        'municipio',
        'estado',
        'ciudad',
        'segmento',
        'cantidad',
        'distribuidor',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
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
