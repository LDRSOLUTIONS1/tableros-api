<?php

namespace Tests\Feature;

use App\Imports\Handlers\AvancesBaseLigerosImporter;
use App\Models\AvancesBaseLigeros;
use Database\Seeders\ExcelSourcesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;
use Tests\TestCase;

class AvancesBaseLigerosImporterTest extends TestCase
{
    use RefreshDatabase;

    private int $versionId;

    protected function setUp(): void
    {
        parent::setUp();

        $sourceId = DB::table('excel_sources')->insertGetId([
            'codigo' => 'AVANCES_BASE_LIGEROS',
            'nombre' => 'Avances - Base ligeros',
            'estado' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->versionId = DB::table('excel_import_versions')->insertGetId([
            'excel_source_id' => $sourceId,
            'version_number' => 1,
            'original_filename' => 'base-ligeros.xlsx',
            'file_path' => 'imports/base-ligeros.xlsx',
            'status' => 'processing',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_configuracion_seeder_y_encabezados(): void
    {
        $importer = new AvancesBaseLigerosImporter;

        $this->assertSame(AvancesBaseLigerosImporter::class, config('excel_importers.AVANCES_BASE_LIGEROS'));
        $this->assertSame(AvancesBaseLigeros::class, config('excel_datasets.AVANCES_BASE_LIGEROS.model'));
        $this->assertSame(
            $importer->requiredHeadings(),
            HeadingRowFormatter::format($importer->templateHeadings())
        );

        $this->seed(ExcelSourcesSeeder::class);
        $this->assertDatabaseHas('excel_sources', [
            'codigo' => 'AVANCES_BASE_LIGEROS',
            'estado' => 2,
        ]);
    }

    public function test_importa_ambas_hojas_limpia_x000d_y_soporta_guion_o_negativos(): void
    {
        $importer = new AvancesBaseLigerosImporter;

        $rows = collect([
            [
                '_sheet' => 'BASE_LIGEROS',
                'tema' => 'Venta al público de vehículos',
                'ano' => 2018,
                'mes' => 'Enero',
                'mes_numero' => 1,
                'marca' => 'Foton',
                'modelo' => '007',
                'tipo' => 'Camiones ligeros',
                'segmentoinegi' => 'Clase 3',
                'origen' => 'Importado',
                'pais_origen' => 'China',
                'cantidad' => -5,
                'mercadoinegi' => 'Clase 3',
                'marcamercadofoton' => 'si',
                'unidadfotoninegi' => 'S3_x000D_',
                'seg_pv' => null,
            ],
            [
                '_sheet' => 'BASE_LIGEROS',
                'tema' => 'Venta al público de vehículos',
                'ano' => 2018,
                'mes' => 'Febrero',
                'mes_numero' => 2,
                'marca' => 'Acura',
                'modelo' => 'ILX',
                'tipo' => 'Automóviles',
                'segmentoinegi' => 'De Lujo',
                'origen' => 'Importado',
                'pais_origen' => 'Estados Unidos',
                'cantidad' => '-',
                'mercadoinegi' => null,
                'marcamercadofoton' => 'no',
                'unidadfotoninegi' => '_x000D_',
                'seg_pv' => null,
            ],
            [
                '_sheet' => 'AÑOS',
                'ano' => 2026,
                'mes' => 'Octubre',
                'mes_numero' => 10,
                'ventas' => 137410,
            ],
        ]);

        $this->assertSame(3, $importer->import($rows, $this->versionId));
        $this->assertSame(3, AvancesBaseLigeros::count());
        $this->assertSame('S3', AvancesBaseLigeros::where('marca', 'Foton')->value('unidad_foton_inegi'));
        $this->assertSame('007', AvancesBaseLigeros::where('marca', 'Foton')->value('modelo'));
        $this->assertSame(-5, AvancesBaseLigeros::where('marca', 'Foton')->value('cantidad'));
        $this->assertNull(AvancesBaseLigeros::where('marca', 'Acura')->value('cantidad'));
        $this->assertNull(AvancesBaseLigeros::where('marca', 'Acura')->value('unidad_foton_inegi'));
        $this->assertSame(137410, AvancesBaseLigeros::where('hoja', 'AÑOS')->value('ventas'));
    }
}
