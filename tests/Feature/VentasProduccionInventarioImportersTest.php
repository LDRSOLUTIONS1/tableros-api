<?php

namespace Tests\Feature;

use App\Imports\ExcelRowsReader;
use App\Imports\Handlers\InventariosImporter;
use App\Imports\Handlers\ProduccionPdnImporter;
use App\Imports\Handlers\RetailImporter;
use App\Imports\Handlers\WholesaleImporter;
use App\Models\Inventarios;
use App\Models\ProduccionPdn;
use App\Models\Retail;
use App\Models\Wholesale;
use Database\Seeders\ExcelSourcesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;
use Tests\TestCase;

class VentasProduccionInventarioImportersTest extends TestCase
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

    /**
     * Simula cómo Maatwebsite\Excel (WithHeadingRow + WithGroupedHeadingRow)
     * agrupa encabezados con el mismo slug y ExcelRowsReader los expande.
     */
    private function simulateReaderHeadings(array $templateHeadings): array
    {
        $slugs = HeadingRowFormatter::format($templateHeadings);
        $counts = array_count_values($slugs);
        $rawRow = [];

        foreach ($slugs as $slug) {
            if ($counts[$slug] > 1) {
                $rawRow[$slug][] = 'sample';
            } else {
                $rawRow[$slug] = 'sample';
            }
        }

        $reader = new ExcelRowsReader;
        $reader->collection(collect([collect($rawRow)]));

        return array_keys(collect($reader->rows->first())->toArray());
    }

    public function test_configuraciones_seeder_y_encabezados_de_los_cuatro_importadores(): void
    {
        $cases = [
            'INVENTARIOS' => [InventariosImporter::class, Inventarios::class],
            'PRODUCCION_PDN' => [ProduccionPdnImporter::class, ProduccionPdn::class],
            'RETAIL' => [RetailImporter::class, Retail::class],
            'WHOLESALE' => [WholesaleImporter::class, Wholesale::class],
        ];

        $this->seed(ExcelSourcesSeeder::class);

        foreach ($cases as $codigo => [$importerClass, $modelClass]) {
            $importer = new $importerClass;

            $this->assertSame($importerClass, config("excel_importers.{$codigo}"));
            $this->assertSame($modelClass, config("excel_datasets.{$codigo}.model"));
            $this->assertEqualsCanonicalizing(
                $importer->requiredHeadings(),
                $this->simulateReaderHeadings($importer->templateHeadings()),
                "Encabezados desalineados en {$codigo}"
            );
            $this->assertDatabaseHas('excel_sources', [
                'codigo' => $codigo,
                'estado' => 2,
            ]);
        }
    }

    public function test_inventarios_importa_y_actualiza_por_upsert(): void
    {
        $versionId = $this->createVersionFor('INVENTARIOS', 'Inventarios');
        $importer = new InventariosImporter;

        $row = array_fill_keys($importer->requiredHeadings(), null);
        $row['distribuidor'] = 'CAMIONES INNOVADORES DEL PACIFICO';
        $row['vin'] = '3LD34B4J0RA002102';
        $row['modelo'] = 'EST-A';
        $row['ano'] = 2024;
        $row['estatus'] = 'DEMO DISTRIBUIDOR';
        $row['enganche'] = '$286,930';
        $row['ano_r'] = 2025;
        $row['mes_r'] = 1;
        $row['veces_vin'] = 1;
        $row['clave_vehicular'] = '0981006';

        $this->assertSame(1, $importer->import(collect([$row]), $versionId));
        $this->assertSame('286930.00', Inventarios::first()->enganche);
        $this->assertSame('0981006', Inventarios::value('clave_vehicular'));

        $row['estatus'] = 'FACTURADO CLIENTE FINAL';
        $importer->import(collect([$row]), $versionId);
        $this->assertSame(1, Inventarios::count());
        $this->assertSame('FACTURADO CLIENTE FINAL', Inventarios::value('estatus'));
    }

    public function test_produccion_pdn_importa_columnas_duplicadas_y_fechas_con_x(): void
    {
        $versionId = $this->createVersionFor('PRODUCCION_PDN', 'Producción (PDN)');
        $importer = new ProduccionPdnImporter;

        $reader = new ExcelRowsReader;
        $reader->collection(collect([
            collect([
                'modelo' => ['View CS2 Royal', 'VIEW CS2'],
                'vin' => '3L9A1A1A0NA030016',
                'cod_origen' => 'LVCB2NWA9LS211270',
                'ein' => 82017424,
                'color' => 'BLANCO',
                'fecha_recepcion' => 'x',
                'fecha_produccion' => 44245,
                'mes_prod' => 44228,
                'ano' => 2021,
                'mes' => 2,
                'producto' => 0,
                'origen' => 'Nacional',
                'seg_inegi' => 'Vans',
                'mod_inegi' => 'VIEW',
                'seg_pn' => 'VANES',
            ]),
        ]));

        $this->assertSame(1, $importer->import($reader->rows, $versionId));

        $record = ProduccionPdn::first();
        $this->assertSame('View CS2 Royal', $record->modelo);
        $this->assertSame('VIEW CS2', $record->modelo_2);
        $this->assertNull($record->fecha_recepcion);
        $this->assertSame('2021-02-18', $record->fecha_produccion->format('Y-m-d'));
    }

    public function test_retail_y_wholesale_manejan_columnas_agrupadas_y_fechas_mixtas(): void
    {
        $retailVersion = $this->createVersionFor('RETAIL', 'Retail');
        $retailImporter = new RetailImporter;

        $retailRow = array_fill_keys($retailImporter->requiredHeadings(), null);
        $retailRow['distribuidor'] = 'VELCEN MOTORS';
        $retailRow['vin'] = 'LVAV2MWB6RU012036';
        $retailRow['modelo'] = 'TUNLAND E5';
        $retailRow['modelo_2'] = 2024;
        $retailRow['nombre_comercial'] = 'FOTON_Tepic';
        $retailRow['nombre_comercial_2'] = 'TUNLAND E5';
        $retailRow['fecha_de_facturacion'] = 'Liberada 31.07.2025';
        $retailRow['enganche'] = '$195,507';
        $retailRow['mes_retail'] = 45658;
        $retailRow['ano2'] = 2025;
        $retailRow['mes2'] = 1;

        $this->assertSame(1, $retailImporter->import(collect([$retailRow]), $retailVersion));
        $retail = Retail::first();
        $this->assertSame('2025-07-31', $retail->fecha_de_facturacion->format('Y-m-d'));
        $this->assertSame('FOTON_Tepic', $retail->nombre_comercial);
        $this->assertSame('TUNLAND E5', $retail->nombre_comercial_2);
        $this->assertSame(2024, $retail->modelo_anio);

        $wsVersion = $this->createVersionFor('WHOLESALE', 'Wholesale (WS)');
        $wsImporter = new WholesaleImporter;

        $wsRow = array_fill_keys($wsImporter->requiredHeadings(), null);
        $wsRow['fecha_de_creacion'] = 45302.5;
        $wsRow['ano'] = 2024;
        $wsRow['mes'] = 1;
        $wsRow['cliente'] = 'XIAN MOTORS';
        $wsRow['vin_relacionado'] = 'LVAV2MWB3RU012401';
        $wsRow['segmento'] = 'P&V';
        $wsRow['segmento_2'] = 'PICKUPS';
        $wsRow['pbv'] = '-';
        $wsRow['nombre_comer'] = true;
        $wsRow['modelo'] = 2024;

        $this->assertSame(1, $wsImporter->import(collect([$wsRow]), $wsVersion));
        $ws = Wholesale::first();
        $this->assertSame('2024-01-11 12:00:00', $ws->fecha_de_creacion->format('Y-m-d H:i:s'));
        $this->assertSame('P&V', $ws->segmento);
        $this->assertSame('PICKUPS', $ws->segmento_2);
        $this->assertNull($ws->pbv);
        $this->assertSame('1', $ws->nombre_comer);
    }
}
