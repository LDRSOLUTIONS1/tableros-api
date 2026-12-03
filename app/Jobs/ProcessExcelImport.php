<?php

namespace App\Jobs;

use App\Contracts\FormatsExcelHeadings;
use App\Contracts\MultiSheetExcelSourceImporter;
use App\Imports\ExcelRowsReader;
use App\Models\ExcelImportVersion;
use App\Models\ExcelSource;
use App\Support\SpreadsheetChunkStreamer;
use App\Support\XlsxTrailingRowsCleaner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;
use Throwable;

class ProcessExcelImport implements ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(
        public int $versionId,
        public string $handlerClass,
        public string $extension
    ) {}

    public function handle(): void
    {
        set_time_limit(0);
        @ini_set('memory_limit', '2048M');

        $version = ExcelImportVersion::find($this->versionId);

        if (! $version || $version->status !== 'processing') {
            return;
        }

        $tempImportPath = null;
        $customHeadingFormatter = false;
        $handler = null;

        try {
            $originalPath = Storage::disk('local')->path(
                $version->file_path
            );

            $handler = app($this->handlerClass);
            $isMultiSheet = $handler instanceof MultiSheetExcelSourceImporter;
            $ext = strtolower($this->extension);
            $chunkSize = max((int) config('excel_import.chunk_size', 2500), 500);

            // Permite que el importador defina su propia normalización
            // de encabezados (p. ej. para evitar colisiones con símbolos).
            if ($handler instanceof FormatsExcelHeadings) {
                HeadingRowFormatter::extend(
                    'excel_source_importer',
                    fn ($value, $key) => $handler->formatHeading($value, $key)
                );
                HeadingRowFormatter::default('excel_source_importer');
                $customHeadingFormatter = true;
            }

            if (method_exists($handler, 'setChunking')) {
                $handler->setChunking(true);
            }

            $streamer = app(SpreadsheetChunkStreamer::class);

            if ($ext === 'xlsx' && $streamer->canStreamXlsx()) {
                $total = $this->importViaStreaming(
                    fn ($onChunk) => $streamer->streamXlsx($originalPath, $isMultiSheet, $chunkSize, $onChunk),
                    $handler,
                    $version
                );
            } elseif ($ext === 'csv') {
                $total = $this->importViaStreaming(
                    fn ($onChunk) => $streamer->streamCsv($originalPath, $chunkSize, $onChunk),
                    $handler,
                    $version
                );
            } else {
                $importPath = $originalPath;

                if ($ext === 'xlsx') {
                    $tempImportPath = app(XlsxTrailingRowsCleaner::class)
                        ->cleanCopy($originalPath);
                    $importPath = $tempImportPath;
                }

                $reader = new ExcelRowsReader($isMultiSheet);
                Excel::import($reader, $importPath);

                $rows = $reader->rows
                    ->filter(function ($row) {
                        return collect($row)->except(['_sheet'])->contains(
                            fn ($value) => $value !== null
                                && trim((string) $value) !== ''
                        );
                    })
                    ->values();

                $reader->rows = collect();

                if ($rows->isEmpty()) {
                    throw ValidationException::withMessages([
                        'archivo' => ['El archivo no contiene registros.'],
                    ]);
                }

                $this->assertRequiredHeadings(
                    $handler->requiredHeadings(),
                    collect($rows->first())->toArray()
                );

                $total = DB::transaction(function () use ($handler, $rows, $version, $chunkSize) {
                    $importedCount = 0;

                    foreach ($rows->chunk($chunkSize) as $chunk) {
                        $importedCount += $handler->import($chunk, $version->id);
                    }

                    $this->finalizeVersion($version, $importedCount);

                    return $importedCount;
                });
            }
        } catch (ValidationException $e) {
            $this->markFailed(
                $version,
                implode(' ', collect($e->errors())->flatten()->all())
            );
        } catch (Throwable $e) {
            report($e);

            $this->markFailed($version, $e->getMessage());
        } finally {
            if ($handler && method_exists($handler, 'setChunking')) {
                $handler->setChunking(false);
            }

            // El formateador es estático: restaurarlo para no afectar
            // a otras importaciones procesadas por el mismo worker.
            if ($customHeadingFormatter) {
                HeadingRowFormatter::reset();
            }

            if ($tempImportPath && is_file($tempImportPath)) {
                @unlink($tempImportPath);
            }
        }
    }

    /**
     * Ejecuta la lectura por bloques dentro de una transacción de BD para que
     * cualquier error de validación en la fila 400,000 revierta todo limpiamente.
     */
    private function importViaStreaming(
        callable $runStream,
        object $handler,
        ExcelImportVersion $version
    ): int {
        return DB::transaction(function () use ($runStream, $handler, $version) {
            $headingsValidated = false;
            $importedCount = 0;

            $streamedRows = $runStream(function (Collection $chunk, array $firstRow) use (
                $handler,
                $version,
                &$headingsValidated,
                &$importedCount
            ): void {
                if (! $headingsValidated) {
                    $this->assertRequiredHeadings($handler->requiredHeadings(), $firstRow);
                    $headingsValidated = true;
                }

                $importedCount += $handler->import($chunk, $version->id);
            });

            if ($streamedRows === 0 || $importedCount === 0) {
                throw ValidationException::withMessages([
                    'archivo' => ['El archivo no contiene registros.'],
                ]);
            }

            $this->finalizeVersion($version, $importedCount);

            return $importedCount;
        });
    }

    private function assertRequiredHeadings(array $requiredHeadings, array $firstRow): void
    {
        $missing = array_diff(
            $requiredHeadings,
            array_keys($firstRow)
        );

        if (! empty($missing)) {
            throw ValidationException::withMessages([
                'archivo' => [
                    'Faltan las columnas requeridas: '
                        .implode(', ', $missing),
                ],
            ]);
        }
    }

    private function finalizeVersion(ExcelImportVersion $version, int $total): void
    {
        $version->update([
            'status' => 'completed',
            'total_rows' => $total,
            'imported_at' => now(),
            'error_message' => null,
        ]);

        $source = ExcelSource::whereKey($version->excel_source_id)
            ->lockForUpdate()
            ->firstOrFail();

        $currentVersionNumber = 0;

        if ($source->current_version_id) {
            $currentVersionNumber = (int) ExcelImportVersion::whereKey(
                $source->current_version_id
            )->value('version_number');
        }

        // Evita que una importación anterior que termina tarde
        // reemplace una versión más reciente.
        if ($version->version_number > $currentVersionNumber) {
            $source->update([
                'current_version_id' => $version->id,
            ]);
        }
    }

    /**
     * Se ejecuta si el worker mata el job (timeout, memoria, etc.).
     */
    public function failed(?Throwable $exception): void
    {
        $version = ExcelImportVersion::find($this->versionId);

        if ($version && $version->status === 'processing') {
            $this->markFailed(
                $version,
                $exception?->getMessage() ?? 'La importación fue interrumpida.'
            );
        }
    }

    private function markFailed(ExcelImportVersion $version, string $message): void
    {
        $version->update([
            'status' => 'failed',
            'error_message' => mb_substr($message, 0, 60000),
        ]);
    }
}
