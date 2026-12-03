<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImagenesPesados extends Model
{
    protected $table = 'imagenes_pesados';

    protected $fillable = [
        'excel_import_version_id',
        'registro_hash',
        'company',
        'model',
        'version',
        'foton',
        'image_url',
        'image_logo',
    ];

    public function version(): BelongsTo
    {
        return $this->belongsTo(
            ExcelImportVersion::class,
            'excel_import_version_id'
        );
    }
}
