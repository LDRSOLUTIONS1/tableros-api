<?php

namespace App\Http\Controllers;

use App\Contracts\ExcelSourceImporter;
use App\Imports\ExcelRowsReader;
use App\Models\ExcelImportVersion;
use App\Models\ExcelSource;
use App\Jobs\ProcessExcelImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Database\Eloquent\Model;
use App\Support\XlsxTrailingRowsCleaner;
use Throwable;

class ExcelImportController extends Controller
{
    public function store(Request $request, ExcelSource $excelSource)
    {
        if ((int) $excelSource->estado !== 2) {
            return response()->json([
                'message' => 'La fuente de Excel no está activa.',
            ], 422);
        }

        // Resolver el procesador usando el código de la fuente.
        $handlerClass = config(
            'excel_importers.' . $excelSource->codigo
        );

        if (
            !$handlerClass
            || !is_a(
                $handlerClass,
                ExcelSourceImporter::class,
                true
            )
        ) {
            return response()->json([
                'message' => 'Esta fuente no tiene un procesador configurado.',
            ], 422);
        }

        $maxUploadKb = max((int) config('excel_import.max_upload_kb', 65536), 1024);
        $maxUploadMb = (int) round($maxUploadKb / 1024);

        $request->validate([
            'archivo' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv',
                'max:' . $maxUploadKb,
            ],
        ], [
            'archivo.required' => 'Debes seleccionar un archivo.',
            'archivo.file' => 'El archivo no se recibió correctamente.',
            'archivo.mimes' => 'El archivo debe ser XLSX, XLS o CSV.',
            'archivo.max' => "El archivo no debe superar los {$maxUploadMb} MB.",
        ]);

        $file = $request->file('archivo');
        $fileHash = hash_file('sha256', $file->getRealPath());

        // No aceptar exactamente el mismo archivo para la fuente.
        if (
            $excelSource->versions()
            ->where('file_hash', $fileHash)
            ->exists()
        ) {
            return response()->json([
                'message' => 'Este archivo ya fue registrado para esta fuente.',
            ], 409);
        }

        $filePath = $file->store(
            'excel-imports/' . $excelSource->codigo,
            'local'
        );

        if (!$filePath) {
            return response()->json([
                'message' => 'No fue posible almacenar el archivo.',
            ], 500);
        }

        try {
            // Crear una versión antes del procesamiento para conservar
            // también los intentos que terminen en error.
            $version = DB::transaction(function () use (
                $excelSource,
                $file,
                $fileHash,
                $filePath
            ) {
                $source = ExcelSource::whereKey($excelSource->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Revalidar duplicados bajo el bloqueo de la fuente.
                if (
                    $source->versions()
                    ->where('file_hash', $fileHash)
                    ->exists()
                ) {
                    throw new \RuntimeException(
                        'DUPLICATE_EXCEL_FILE'
                    );
                }

                $nextVersion = (int) $source->versions()
                    ->max('version_number') + 1;

                return $source->versions()->create([
                    'version_number' => $nextVersion,
                    'original_filename' => mb_substr(
                        $file->getClientOriginalName(),
                        0,
                        255
                    ),
                    'file_path' => $filePath,
                    'file_hash' => $fileHash,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'status' => 'processing',
                    'total_rows' => 0,
                    'imported_by' => Auth::id(),
                    'error_message' => null,
                    'imported_at' => null,
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($filePath);

            if (
                $excelSource->versions()
                ->where('file_hash', $fileHash)
                ->exists()
            ) {
                return response()->json([
                    'message' => 'Este archivo ya fue registrado para esta fuente.',
                ], 409);
            }

            report($e);

            return response()->json([
                'message' => 'No fue posible registrar la versión del archivo.',
            ], 500);
        }

        // El procesamiento (lectura, validación e inserción) puede tardar
        // minutos con archivos grandes, por lo que se ejecuta fuera de la
        // petición HTTP para evitar 504 Gateway Timeout.
        try {
            $job = ProcessExcelImport::dispatch(
                $version->id,
                $handlerClass,
                $file->getClientOriginalExtension()
            );

            if (config('excel_import.mode') === 'queue') {
                // Lo procesa un worker: php artisan queue:work
            } else {
                // Se ejecuta tras enviar la respuesta, sin requerir worker.
                $job->afterResponse();
            }
        } catch (Throwable $e) {
            report($e);

            $version->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 60000),
            ]);

            return response()->json([
                'message' => 'No fue posible iniciar el procesamiento del archivo.',
                'data' => [
                    'version_id' => $version->id,
                    'version_number' => $version->version_number,
                    'status' => 'failed',
                ],
            ], 500);
        }

        return response()->json([
            'message' => 'Archivo recibido. La importación se está procesando en segundo plano.',
            'data' => [
                'source_id' => $excelSource->id,
                'version_id' => $version->id,
                'version_number' => $version->version_number,
                'status' => 'processing',
            ],
        ], 202);
    }

    public function datosActuales(Request $request, ExcelSource $excelSource)
    {
        $config = config(
            'excel_datasets.' . $excelSource->codigo
        );

        if (
            !$config ||
            !isset($config['model']) ||
            !class_exists($config['model']) ||
            !is_subclass_of($config['model'], Model::class)
        ) {
            return response()->json([
                'message' => 'La fuente no tiene un conjunto de datos configurado.',
            ], 422);
        }

        $modelClass = $config['model'];

        $version = $excelSource
            ->currentVersion()
            ->with('importedBy:id,name,email')
            ->first();

        $columns = array_values(array_diff(
            (new $modelClass())->getFillable(),
            [
                'excel_import_version_id',
                'registro_hash',
            ]
        ));

        if (!empty($config['columns'])) {
            $columns = $config['columns'];
        }

        $pagination = [
            'current_page' => 1,
            'per_page' => min(
                max($request->integer('per_page', 25), 1),
                100
            ),
            'total' => 0,
            'last_page' => 1,
        ];

        $rows = [];

        if ($version && $version->status === 'completed') {
            $perPage = $pagination['per_page'];

            $registros = $modelClass::query()
                ->select(array_values(array_unique([
                    'id',
                    ...$columns,
                ])))
                ->orderBy('id')
                ->paginate($perPage);

            $rows = $registros->items();

            $pagination = [
                'current_page' => $registros->currentPage(),
                'per_page' => $registros->perPage(),
                'total' => $registros->total(),
                'last_page' => $registros->lastPage(),
            ];
        }

        return response()->json([
            'source' => [
                'id' => $excelSource->id,
                'codigo' => $excelSource->codigo,
                'nombre' => $excelSource->nombre,
                'descripcion' => $excelSource->descripcion,
                'estado' => $excelSource->estado,
            ],

            'dataset' => [
                'label' => $config['label'] ?? $excelSource->nombre,
                'columns' => $columns,
            ],

            'version' => $version ? [
                'id' => $version->id,
                'version_number' => $version->version_number,
                'original_filename' => $version->original_filename,
                'status' => $version->status,
                'total_rows' => $version->total_rows,
                'imported_at' => $version->imported_at,
                'imported_by' => $version->importedBy ? [
                    'id' => $version->importedBy->id,
                    'name' => $version->importedBy->name,
                    'email' => $version->importedBy->email,
                ] : null,
            ] : null,

            'rows' => $rows,

            'pagination' => $pagination,

            'download_url' => $version
                ? $this->generarUrlDescarga($excelSource, $version)
                : null,
        ]);
    }

    public function versiones(ExcelSource $excelSource)
    {
        $versions = $excelSource->versions()
            ->select([
                'id',
                'excel_source_id',
                'version_number',
                'original_filename',
                'status',
                'total_rows',
                'imported_by',
                'error_message',
                'imported_at',
                'created_at',
            ])
            ->with('importedBy:id,name,email')
            ->orderByDesc('version_number')
            ->get();

        return response()->json([
            'source' => [
                'id' => $excelSource->id,
                'codigo' => $excelSource->codigo,
                'nombre' => $excelSource->nombre,
                'current_version_id' => $excelSource->current_version_id,
            ],

            'versions' => $versions->map(function ($version) use ($excelSource) {
                return [
                    'id' => $version->id,
                    'version_number' => $version->version_number,
                    'original_filename' => $version->original_filename,
                    'status' => $version->status,
                    'total_rows' => $version->total_rows,
                    'error_message' => $version->error_message,
                    'imported_at' => $version->imported_at,
                    'created_at' => $version->created_at,

                    'is_current' => (
                        $version->id === $excelSource->current_version_id
                    ),

                    'imported_by' => $version->importedBy ? [
                        'id' => $version->importedBy->id,
                        'name' => $version->importedBy->name,
                        'email' => $version->importedBy->email,
                    ] : null,

                    'download_url' => $this->generarUrlDescarga(
                        $excelSource,
                        $version
                    ),
                ];
            })->values(),
        ]);
    }

    public function descargar(ExcelSource $excelSource, ExcelImportVersion $version)
    {
        abort_unless(
            (int) $version->excel_source_id === (int) $excelSource->id,
            404
        );

        $disk = Storage::disk('local');
        $path = $version->file_path;

        if (!$path || !$disk->exists($path)) {
            return response()->json([
                'message' => 'El archivo de esta versión ya no existe o no está disponible.',
            ], 404);
        }

        $filename = $version->original_filename ?: basename($path);

        return $disk->download($path, $filename);
    }

    private function generarUrlDescarga(ExcelSource $excelSource, ExcelImportVersion $version): string
    {
        $path = route(
            'importaciones.versiones.descargar',
            [
                'excelSource' => $excelSource->id,
                'version' => $version->id,
            ],
            false
        );

        return rtrim(config('app.url'), '/')
            . '/'
            . ltrim($path, '/');
    }
}
