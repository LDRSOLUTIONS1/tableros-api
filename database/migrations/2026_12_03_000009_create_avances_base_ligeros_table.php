<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avances_base_ligeros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excel_import_version_id')
                ->constrained('excel_import_versions', 'id', 'avances_base_ligeros_version_fk')
                ->cascadeOnDelete();

            $table->char('registro_hash', 64)
                ->unique('avances_base_ligeros_registro_hash_unique');

            $table->string('hoja', 30)->index();
            $table->string('tema', 150)->nullable();
            $table->unsignedSmallInteger('anio')->nullable()->index();
            $table->string('mes', 30)->nullable();
            $table->unsignedTinyInteger('mes_numero')->nullable()->index();
            $table->string('marca', 100)->nullable()->index();
            $table->string('modelo', 150)->nullable();
            $table->string('tipo', 100)->nullable();
            $table->string('segmento_inegi', 100)->nullable();
            $table->string('origen', 50)->nullable();
            $table->string('pais_origen', 100)->nullable();
            $table->integer('cantidad')->nullable();
            $table->string('mercado_inegi', 100)->nullable();
            $table->string('marca_mercado_foton', 20)->nullable();
            $table->string('unidad_foton_inegi', 100)->nullable();
            $table->string('seg_pv', 100)->nullable();
            $table->integer('ventas')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avances_base_ligeros');
    }
};
