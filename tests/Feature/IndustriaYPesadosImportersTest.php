<?php

namespace Tests\Feature;

use App\Contracts\FormatsExcelHeadings;
use App\Exports\ExcelSourceMultiSheetLayoutExport;
use App\Imports\Handlers\BaseInventariosIndustriaImporter;
use App\Imports\Handlers\ComparativosPesadosImporter;
use App\Imports\Handlers\ImagenesPesadosImporter;
use App\Imports\Handlers\PromocionesPesadosImporter;
use App\Imports\Handlers\VentasAnpactImporter;
use App\Imports\Handlers\VentasModelosFotonImporter;
use App\Imports\Handlers\VentasVehiculosPesadosEnergiaImporter;
use App\Imports\Handlers\VentasVehiculosPesadosImporter;
use App\Models\BaseInventariosIndustria;
use App\Models\ComparativosPesados;
use App\Models\ExcelSource;
use App\Models\ImagenesPesados;
use App\Models\PromocionesPesados;
use App\Models\User;
use App\Models\VentasAnpact;
use App\Models\VentasModelosFoton;
use App\Models\VentasVehiculosPesados;
use App\Models\VentasVehiculosPesadosEnergia;
use Database\Seeders\ExcelSourcesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;
use Tests\TestCase;

class IndustriaYPesadosImportersTest extends TestCase
{
    use RefreshDatabase;

    private function createVersionFor(string $codigo, string $nombre): int
    {
        $sourceId = DB::table('excel_sources')->insertGetId([
            'codigo' => $codigo,
            'nombre' => $nombre,
            'estado' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('excel_import_versions')->insertGetId([
            'excel_source_id' => $sourceId,
            'version_number' => 1,
            'original_filename' => strtolower($codigo).'.xlsx',
            'file_path' => 'imports/'.strtolower($codigo).'.xlsx',
            'status' => 'processing',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_ocho_fuentes_registradas_en_configs_seeder_y_encabezados(): void
    {
        $cases = [
            'BASE_INVENTARIOS_INDUSTRIA' => [BaseInventariosIndustriaImporter::class, BaseInventariosIndustria::class],
            'COMPARATIVOS_PESADOS' => [ComparativosPesadosImporter::class, ComparativosPesados::class],
            'IMAGENES_PESADOS' => [ImagenesPesadosImporter::class, ImagenesPesados::class],
            'PROMOCIONES_PESADOS' => [PromocionesPesadosImporter::class, PromocionesPesados::class],
            'VENTAS_ANPACT' => [VentasAnpactImporter::class, VentasAnpact::class],
            'VENTAS_MODELOS_FOTON' => [VentasModelosFotonImporter::class, VentasModelosFoton::class],
            'VENTAS_PESADOS_ENERGIA' => [VentasVehiculosPesadosEnergiaImporter::class, VentasVehiculosPesadosEnergia::class],
            'VENTAS_VEHICULOS_PESADOS' => [VentasVehiculosPesadosImporter::class, VentasVehiculosPesados::class],
        ];

        $this->seed(ExcelSourcesSeeder::class);

        foreach ($cases as $codigo => [$importerClass, $modelClass]) {
            $importer = new $importerClass;

            $this->assertSame($importerClass, config("excel_importers.{$codigo}"));
            $this->assertSame($modelClass, config("excel_datasets.{$codigo}.model"));
            $this->assertDatabaseHas('excel_sources', [
                'codigo' => $codigo,
                'estado' => 2,
            ]);

            if ($importer instanceof FormatsExcelHeadings) {
                HeadingRowFormatter::extend(
                    'test_heading_fmt',
                    fn ($v, $k) => $importer->formatHeading($v, $k)
                );
                HeadingRowFormatter::default('test_heading_fmt');
            } else {
                HeadingRowFormatter::reset();
            }

            $formatted = HeadingRowFormatter::format($importer->templateHeadings());
            HeadingRowFormatter::reset();

            $this->assertEmpty(
                array_diff($importer->requiredHeadings(), $formatted),
                "Faltan encabezados requeridos en {$codigo}"
            );
        }
    }

    public function test_base_inventarios_industria_importa_las_cuatro_hojas(): void
    {
        $versionId = $this->createVersionFor('BASE_INVENTARIOS_INDUSTRIA', 'Inventarios de la industria (BASE)');
        $importer = new BaseInventariosIndustriaImporter;

        $rows = collect([
            ['_sheet' => 'PN', 'tema' => 'Producción de vehículos pesados', 'ano' => 2025, 'mes' => 'Enero', 'mes_numero' => 1, 'marca' => 'Foton', 'segmento' => 'Carga', 'clase' => 'Carga - Resto', 'unidades' => 75],
            ['_sheet' => 'IMP', 'tema' => 'Importación de vehículos pesados', 'ano' => 2025, 'mes' => 'Enero', 'mes_numero' => 1, 'marca' => 'Foton', 'segmento' => 'Carga', 'clase' => 'Carga - Resto', 'pais_origen' => 'China', 'unidades' => 20],
            ['_sheet' => 'EXPO', 'tema' => 'Exportación de vehículos pesados', 'ano' => 2025, 'mes' => 'Enero', 'mes_numero' => 1, 'marca' => 'Dina', 'segmento' => 'Carga', 'clase' => 'Carga - Tractocamión', 'pais_destino' => 'Colombia', 'unidades' => 5],
            ['_sheet' => 'VNTA', 'tema' => 'Venta al menudeo y mayoreo de vehículos pesados', 'ano' => 2025, 'mes' => 'Enero', 'mes_numero' => 1, 'marca' => 'Foton', 'segmento' => 'Carga', 'clase' => 'Carga - Resto', 'menudeo' => -3, 'mayoreo' => 42],
        ]);

        $this->assertSame(4, $importer->import($rows, $versionId));
        $this->assertSame(4, BaseInventariosIndustria::count());
        $this->assertSame(-3, BaseInventariosIndustria::where('hoja', 'VNTA')->value('menudeo'));
    }

    public function test_pesados_manejan_mojibake_saltos_xml_negativos_y_filas_sin_id(): void
    {
        // Comparativos pesados con ID nulo en varias filas y columnas $/HP vs HP
        $compVer = $this->createVersionFor('COMPARATIVOS_PESADOS', 'Comparativos pesados');
        $compImporter = new ComparativosPesadosImporter;
        $r1 = array_fill_keys($compImporter->requiredHeadings(), null);
        $r1['company'] = 'JAC';
        $r1['model'] = 'K7';
        $r1['price'] = 2638000;
        $r1['price_per_hp'] = 5710;
        $r1['hp'] = 560;
        $r2 = $r1;
        $r2['model'] = 'K7 EV';

        $this->assertSame(2, $compImporter->import(collect([$r1, $r2]), $compVer));
        $this->assertSame('5710.00', ComparativosPesados::first()->precio_hp);
        $this->assertSame('560', ComparativosPesados::first()->hp);

        // Promociones pesados con 4 decimales en cargo_por_apertura (0.025)
        $promoVer = $this->createVersionFor('PROMOCIONES_PESADOS', 'Promociones pesados');
        $promoImporter = new PromocionesPesadosImporter;
        $this->assertSame(1, $promoImporter->import(collect([[
            'id' => null,
            'company' => 'FOTON',
            'model' => 'EST-A',
            'version' => '6X4',
            'foton' => 'AUMAN EST-A',
            'precio' => 2500000,
            'bono' => 100000,
            'meses_sin_intereses' => 24,
            'cargo_por_apertura' => 0.025,
            'tasas_de_interes' => 0,
        ]]), $promoVer));
        $this->assertSame('0.0250', PromocionesPesados::first()->cargo_por_apertura);

        // Ventas Modelos Foton con encabezado mojibake 'AÃ±o' y sufijo '_x000D_'
        $fotonImporter = new VentasModelosFotonImporter;
        $this->assertSame('ano', $fotonImporter->formatHeading('AÃ±o', 2));
        $fotonVer = $this->createVersionFor('VENTAS_MODELOS_FOTON', 'Ventas de modelos de FOTON');
        $this->assertSame(1, $fotonImporter->import(collect([[
            'id' => 1,
            'fecha_de_creacion' => 45292,
            'ano' => 2024,
            'mes' => 'Enero',
            'mes_numero' => 1,
            'marca' => 'Foton',
            'tipoventa' => 'Mayoreo',
            'modelo_unidad' => 'EST-A 6X4',
            'modelo_generico' => 'Auman EST-A',
            'modelo_detalle' => 'AUMAN EST-A 6X4',
            'modelo_inegi' => 'Sin Clasificacion INEGI',
            'nombre_comercial' => 'EST A ISG',
            'ventas' => 7,
            'clase' => 'TRACTOCAMION',
            'segmento' => 'CARGA_x000D_',
        ]]), $fotonVer));
        $this->assertSame('CARGA', VentasModelosFoton::value('segmento'));

        // Ventas ANPACT con valores negativos en mayoreo
        $anpactVer = $this->createVersionFor('VENTAS_ANPACT', 'Ventas ANPACT');
        $this->assertSame(1, (new VentasAnpactImporter)->import(collect([[
            'id' => 10,
            'fecha' => 37987,
            'ano' => 2004,
            'mes' => 'Enero',
            'mes_numero' => 1,
            'segmento' => 'Carga',
            'clase' => 'Clase 8',
            'mayoreo' => -13,
            'menudeo' => 0,
        ]]), $anpactVer));
        $this->assertSame(-13, VentasAnpact::value('mayoreo'));
    }

    public function test_descarga_layout_multi_hoja_genera_xlsx_valido(): void
    {
        config([
            'jwt.require_intranet_cookie' => false,
            'excel.temporary_files.local_path' => sys_get_temp_dir(),
        ]);

        // Verifica que Writer::export(Export $export) acepte ExcelSourceMultiSheetLayoutExport y genere XLSX válido.
        foreach ([new BaseInventariosIndustriaImporter, new \App\Imports\Handlers\AvancesBaseLigerosImporter] as $importer) {
            $export = new ExcelSourceMultiSheetLayoutExport($importer->templateSheets());
            $this->assertInstanceOf(\Maatwebsite\Excel\Concerns\Export::class, $export);

            $bytes = Excel::raw($export, ExcelFormat::XLSX);
            $this->assertStringStartsWith('PK', $bytes);
        }

        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'Super Administrador', 'estado' => 2],
        ]);

        $admin = User::create([
            'role_id' => 1,
            'external_rh_id' => 'RH-1',
            'collaborator_number' => '1',
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret'),
            'estado' => 2,
        ]);

        $this->seed(ExcelSourcesSeeder::class);
        $source = ExcelSource::where('codigo', 'BASE_INVENTARIOS_INDUSTRIA')->firstOrFail();

        $mockBinaryResponse = \Mockery::mock(\Symfony\Component\HttpFoundation\BinaryFileResponse::class)->shouldIgnoreMissing();
        $mockBinaryResponse->headers = new \Symfony\Component\HttpFoundation\ResponseHeaderBag;
        $mockBinaryResponse->shouldReceive('getStatusCode')->andReturn(200);

        Excel::shouldReceive('download')
            ->once()
            ->withArgs(fn ($export, $filename) => $export instanceof ExcelSourceMultiSheetLayoutExport
                && $export instanceof \Maatwebsite\Excel\Concerns\Export
                && $filename === 'base-inventarios-industria-layout.xlsx'
                && count($export->sheets()) === 4)
            ->andReturn($mockBinaryResponse);

        $this->actingAs($admin, 'sanctum')
            ->get("/api/importaciones/{$source->id}/layout")
            ->assertOk();
    }
}
