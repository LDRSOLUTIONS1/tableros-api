<?php

namespace Tests\Feature;

use App\Imports\Handlers\PreciosOfertasImporter;
use App\Models\PreciosOfertas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;
use Tests\TestCase;

class PreciosOfertasImporterTest extends TestCase
{
    use RefreshDatabase;

    private int $versionId;

    protected function setUp(): void
    {
        parent::setUp();

        $sourceId = DB::table('excel_sources')->insertGetId([
            'codigo' => 'PRECIOSOFERTAS',
            'nombre' => 'Precios y ofertas',
            'estado' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->versionId = DB::table('excel_import_versions')->insertGetId([
            'excel_source_id' => $sourceId,
            'version_number' => 1,
            'original_filename' => 'precios-ofertas.xlsx',
            'file_path' => 'imports/precios-ofertas.xlsx',
            'status' => 'processing',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_encabezados_e_importacion_con_id_rangos_msi_y_cuatro_decimales(): void
    {
        $importer = new PreciosOfertasImporter;

        $this->assertSame(
            $importer->requiredHeadings(),
            HeadingRowFormatter::format($importer->templateHeadings())
        );

        $rows = collect([
            [
                'id' => 'F0133',
                'company' => 'WEICHAI',
                'model' => 'C3.5',
                'version' => 'Rodado sencillo',
                'foton' => 'Aumark S3',
                'precio' => '469000',
                'bono' => '0',
                'meses_sin_intereses' => null,
                'cargo_por_apertura' => null,
                'tasas_de_interes' => null,
            ],
            [
                'id' => null,
                'company' => 'TOYOTA',
                'model' => 'Hilux',
                'version' => 'Doble Cabina Base',
                'foton' => 'Tunland E5 GSL 4X2 MT',
                'precio' => 550700,
                'bono' => 0,
                'meses_sin_intereses' => '12 a 72',
                'cargo_por_apertura' => 0,
                'tasas_de_interes' => 0.1199,
            ],
        ]);

        $this->assertSame(2, $importer->import($rows, $this->versionId));
        $this->assertSame(2, PreciosOfertas::count());
        $this->assertSame('F0133', PreciosOfertas::where('company', 'WEICHAI')->value('codigo'));
        $this->assertSame('12 a 72', PreciosOfertas::where('company', 'TOYOTA')->value('meses_sin_intereses'));
        $this->assertSame('0.1199', PreciosOfertas::where('company', 'TOYOTA')->first()->tasas_de_interes);
    }
}
