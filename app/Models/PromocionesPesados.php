<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromocionesPesados extends Model
{
    protected $table = 'promociones_pesados';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
        'codigo',
        'company',
        'model',
        'version',
        'foton',
        'precio',
        'bono',
        'meses_sin_intereses',
        'cargo_por_apertura',
        'tasas_de_interes',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'bono' => 'decimal:2',
            'meses_sin_intereses' => 'integer',
            'cargo_por_apertura' => 'decimal:4',
            'tasas_de_interes' => 'decimal:4',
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
