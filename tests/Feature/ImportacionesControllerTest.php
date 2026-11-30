<?php

namespace Tests\Feature;

use App\Models\ExcelImportVersion;
use App\Models\ExcelSource;
use App\Models\ExportacionVehiculo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImportacionesControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['jwt.require_intranet_cookie' => false]);

        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'Super Administrador', 'estado' => 2],
            ['id' => 2, 'name' => 'Administrador', 'estado' => 2],
            ['id' => 3, 'name' => 'Limitado', 'estado' => 2],
            ['id' => 4, 'name' => 'Consultor', 'estado' => 2],
        ]);

        $this->admin = User::create([
            'role_id' => 2,
            'external_rh_id' => 'RH-9001',
            'collaborator_number' => '9001',
            'name' => 'Admin Pruebas',
            'email' => 'admin.pruebas@ldrhumanresources.com',
            'password' => Hash::make('secret-password'),
            'estado' => 2,
        ]);
    }

    public function test_show_returns_only_source_metadata_without_loading_versions_or_dataset_rows(): void
    {
        $source = ExcelSource::create([
            'codigo' => 'EXPORTACION',
            'nombre' => 'Exportación de vehículos',
            'descripcion' => 'Archivo de exportación utilizado en la página Producción y Expo.',
            'estado' => 2,
        ]);

        $version = ExcelImportVersion::create([
            'excel_source_id' => $source->id,
            'version_number' => 1,
            'original_filename' => 'exportacion.xlsx',
            'file_path' => 'excel-imports/EXPORTACION/exportacion.xlsx',
            'file_hash' => hash('sha256', 'exportacion-v1'),
            'status' => 'completed',
            'total_rows' => 1,
            'imported_by' => $this->admin->id,
            'imported_at' => now(),
        ]);

        $source->update(['current_version_id' => $version->id]);

        ExportacionVehiculo::create([
            'excel_import_version_id' => $version->id,
            'registro_hash' => hash('sha256', 'row-1'),
            'prod_est' => 'INEGI',
            'anio' => 2026,
            'mes_numero' => 1,
            'mes' => 'Enero',
            'marca' => 'FOTON',
            'modelo' => 'S3',
            'exportacion' => 100,
        ]);

        $token = $this->admin->createToken('auth_token')->plainTextToken;

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->withToken($token)
            ->getJson("/api/importaciones/{$source->id}");

        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $response->assertStatus(200)
            ->assertJson([
                'id' => $source->id,
                'codigo' => 'EXPORTACION',
                'nombre' => 'Exportación de vehículos',
                'descripcion' => 'Archivo de exportación utilizado en la página Producción y Expo.',
                'current_version_id' => $version->id,
                'estado' => 2,
            ])
            ->assertJsonMissingPath('versions')
            ->assertJsonMissingPath('current_version');

        $this->assertFalse(
            $queries->contains(fn (string $sql) => str_contains($sql, 'exportacion_vehiculos')),
            'show() no debe consultar la tabla exportacion_vehiculos.'
        );

        $this->assertFalse(
            $queries->contains(fn (string $sql) => str_contains($sql, 'excel_import_versions')),
            'show() no debe consultar la tabla excel_import_versions.'
        );
    }

    public function test_show_returns_not_found_for_deleted_source(): void
    {
        $source = ExcelSource::create([
            'codigo' => 'ELIMINADA',
            'nombre' => 'Fuente eliminada',
            'descripcion' => 'No visible',
            'estado' => 0,
        ]);

        $token = $this->admin->createToken('auth_token')->plainTextToken;

        $this->withToken($token)
            ->getJson("/api/importaciones/{$source->id}")
            ->assertStatus(404);
    }

    public function test_update_modifies_excel_source_metadata(): void
    {
        $source = ExcelSource::create([
            'codigo' => 'EXPORTACION',
            'nombre' => 'Exportación de vehículos',
            'descripcion' => 'Descripción inicial',
            'estado' => 2,
        ]);

        $token = $this->admin->createToken('auth_token')->plainTextToken;

        $this->withToken($token)
            ->putJson("/api/importaciones/{$source->id}", [
                'codigo' => 'EXPORTACION',
                'nombre' => 'Exportación de vehículos actualizada',
                'descripcion' => 'Descripción actualizada',
                'estado' => 1,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.nombre', 'Exportación de vehículos actualizada')
            ->assertJsonPath('data.estado', 1);

        $this->assertDatabaseHas('excel_sources', [
            'id' => $source->id,
            'nombre' => 'Exportación de vehículos actualizada',
            'descripcion' => 'Descripción actualizada',
            'estado' => 1,
        ]);
    }
}
