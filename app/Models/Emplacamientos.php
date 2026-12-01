<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Emplacamientos extends Model
{
    protected $table = 'emplacamientos';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
        'empresa',
        'rfc',
        'id_registro',
        'estado',
        'departamento',
        'registro',
        'modelo',
        'marca',
        'clase',
        'estructura',
    ];

    protected function casts(): array
    {
        return [
            'id_registro' => 'integer',
            'registro' => 'date:Y-m-d',
            'modelo' => 'integer',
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
