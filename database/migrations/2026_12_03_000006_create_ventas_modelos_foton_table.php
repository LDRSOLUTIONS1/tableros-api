<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas_modelos_foton', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excel_import_version_id')
                ->constrained('excel_import_versions')
                ->cascadeOnDelete();

            $table->char('registro_hash', 64)
                ->unique('ventas_modelos_foton_registro_hash_unique');

            $table->unsignedBigInteger('id_registro')->index();
            $table->date('fecha_de_creacion')->nullable()->index();
            $table->unsignedSmallInteger('anio')->nullable()->index();
            $table->string('mes', 30)->nullable();
            $table->unsignedTinyInteger('mes_numero')->nullable()->index();
            $table->string('marca', 100)->nullable();
            $table->string('tipo_venta', 50)->nullable();
            $table->string('modelo_unidad', 150)->nullable();
            $table->string('modelo_generico', 100)->nullable();
            $table->string('modelo_detalle', 150)->nullable();
            $table->string('modelo_inegi', 100)->nullable();
            $table->string('nombre_comercial', 150)->nullable();
            $table->integer('ventas')->nullable();
            $table->string('clase', 100)->nullable();
            $table->string('segmento', 50)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas_modelos_foton');
    }
};
