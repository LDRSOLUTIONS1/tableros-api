<?php

return [
    // queue: lo procesa un worker (php artisan queue:work).
    // after_response: se ejecuta tras responder, sin worker.
    'mode' => env('EXCEL_IMPORT_MODE', 'after_response'),

    // Tamaño máximo permitido por archivo en kilobytes (65536 KB = 64 MB).
    'max_upload_kb' => (int) env('EXCEL_MAX_UPLOAD_KB', 65536),

    // Filas por bloque al procesar archivos en streaming para acotar uso de RAM.
    'chunk_size' => (int) env('EXCEL_IMPORT_CHUNK_SIZE', 2500),
];
