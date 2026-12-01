<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wholesale', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excel_import_version_id')
                ->constrained('excel_import_versions')
                ->cascadeOnDelete();

            $table->char('registro_hash', 64)
                ->unique('wholesale_registro_hash_unique');

            $table->dateTime('fecha_de_creacion')->nullable()->index();
            $table->unsignedSmallInteger('anio')->nullable()->index();
            $table->unsignedTinyInteger('mes')->nullable()->index();
            $table->string('cliente', 150)->nullable();
            $table->string('vin_relacionado', 30)->index();
            $table->string('numero_de_motor', 50)->nullable();
            $table->unsignedSmallInteger('anio_unidad')->nullable();
            $table->string('modelo_de_unidad', 100)->nullable();
            $table->string('modelo_generico', 100)->nullable();
            $table->string('modelo_comer', 100)->nullable();
            $table->string('xx', 100)->nullable();
            $table->string('reporte_inegi', 100)->nullable();
            $table->string('mercado_inegi', 100)->nullable();
            $table->string('seg_anpact', 50)->nullable();
            $table->string('segmento', 50)->nullable();
            $table->unsignedInteger('pbv')->nullable();
            $table->string('clase', 50)->nullable();
            $table->string('combustible', 30)->nullable();
            $table->string('urban', 50)->nullable();
            $table->string('columna1', 50)->nullable();
            $table->string('origen_v', 50)->nullable();
            $table->string('segmento_2', 50)->nullable();
            $table->string('seg_comer', 50)->nullable();
            $table->string('nombre_comercial', 100)->nullable();
            $table->string('estado', 100)->nullable()->index();
            $table->string('mun', 100)->nullable();
            $table->string('seg_bp2026', 50)->nullable();
            $table->string('nombre_comer', 30)->nullable();
            $table->unsignedSmallInteger('modelo')->nullable();
            $table->string('clave_vehicular', 30)->nullable();
            $table->string('origen_vin', 50)->nullable();
            $table->string('mes_m', 30)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wholesale');
    }
};
