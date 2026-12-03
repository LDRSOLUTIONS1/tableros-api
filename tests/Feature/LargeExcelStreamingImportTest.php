<?php

namespace Tests\Feature;

use App\Jobs\ProcessExcelImport;
use App\Models\Emplacamientos;
use App\Models\ExcelImportVersion;
use App\Models\ExcelSource;
use App\Support\SpreadsheetChunkStreamer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LargeExcelStreamingImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_streaming_csv_por_bloques_importa_miles_de_filas_y_conserva_numero_de_fila_en_error(): void
    {
        Storage::fake('local');
        config(['excel_import.chunk_size' => 500]);

        $source = ExcelSource::create([
            'codigo' => 'EMPLACAMIENTOS',
            'nombre' => 'Emplacamientos',
            'estado' => 2,
        ]);

        // Generar CSV con 3,200 filas para forzar 7 bloques en streaming.
        $lines = ["Empresa,RFC,id,Estado,Departamento,Registro,Modelo,Marca,Clase,Estructura"];
        for ($i = 1; $i <= 3200; $i++) {
            $lines[] = "EXPRESS MACE,EMC990730892,{$i},NUEVO LEON,Monterrey,29/08/2016,2016,KENWORTH,TRACTOR,MEDIANA";
        }

        Storage::disk('local')->put('excel-imports/EMPLACAMIENTOS/masivo.csv', implode("\n", $lines));

        $version = ExcelImportVersion::create([
            'excel_source_id' => $source->id,
            'version_number' => 1,
            'original_filename' => 'masivo.csv',
            'file_path' => 'excel-imports/EMPLACAMIENTOS/masivo.csv',
            'status' => 'processing',
        ]);

        (new ProcessExcelImport(
            $version->id,
            \App\Imports\Handlers\EmplacamientosImporter::class,
            'csv'
        ))->handle();

        $version->refresh();
        $this->assertSame('completed', $version->status);
        $this->assertSame(3200, $version->total_rows);
        $this->assertSame(3200, Emplacamientos::count());

        // Si falla la fila 1,205 (bloque 3), debe revertir todo y reportar la fila exacta (1206 en Excel).
        $lines[1205] = 'EXPRESS MACE,EMC990730892,999999,NUEVO LEON,Monterrey,FECHA_INVALIDA,2016,KENWORTH,TRACTOR,MEDIANA';
        Storage::disk('local')->put('excel-imports/EMPLACAMIENTOS/con_error.csv', implode("\n", $lines));

        $versionError = ExcelImportVersion::create([
            'excel_source_id' => $source->id,
            'version_number' => 2,
            'original_filename' => 'con_error.csv',
            'file_path' => 'excel-imports/EMPLACAMIENTOS/con_error.csv',
            'status' => 'processing',
        ]);

        (new ProcessExcelImport(
            $versionError->id,
            \App\Imports\Handlers\EmplacamientosImporter::class,
            'csv'
        ))->handle();

        $versionError->refresh();
        $this->assertSame('failed', $versionError->status);
        $this->assertStringContainsString('Error en la fila Excel 1206', (string) $versionError->error_message);
        $this->assertSame(3200, Emplacamientos::count());
    }

    public function test_limite_configurado_es_64_mb(): void
    {
        $this->assertSame(65536, config('excel_import.max_upload_kb'));
        $this->assertInstanceOf(SpreadsheetChunkStreamer::class, app(SpreadsheetChunkStreamer::class));
    }
}
