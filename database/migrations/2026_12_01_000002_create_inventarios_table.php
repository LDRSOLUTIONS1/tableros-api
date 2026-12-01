<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excel_import_version_id')
                ->constrained('excel_import_versions')
                ->cascadeOnDelete();

            $table->char('registro_hash', 64)
                ->unique('inventarios_registro_hash_unique');

            $table->string('distribuidor', 150)->index();
            $table->string('vin', 30)->index();
            $table->string('modelo', 100)->nullable();
            $table->unsignedSmallInteger('anio')->nullable();
            $table->string('tipo', 100)->nullable();
            $table->string('estatus', 100)->nullable();
            $table->string('observaciones', 255)->nullable();
            $table->date('fecha_de_facturacion')->nullable();
            $table->string('folio_fiscal', 100)->nullable();
            $table->string('nombre_o_razon_social', 255)->nullable();
            $table->string('rfc', 50)->nullable();
            $table->string('direccion', 300)->nullable();
            $table->string('codigo_postal', 30)->nullable();
            $table->string('x', 50)->nullable();
            $table->string('y', 50)->nullable();
            $table->string('tipo_de_pago', 100)->nullable();
            $table->string('institucion', 150)->nullable();
            $table->decimal('enganche', 14, 2)->nullable();
            $table->string('plazo', 50)->nullable();
            $table->string('nombre_del_vendedor', 150)->nullable();
            $table->string('modelo_homo', 100)->nullable();
            $table->string('motor', 50)->nullable();
            $table->unsignedSmallInteger('anio_r')->nullable()->index();
            $table->unsignedTinyInteger('mes_r')->nullable()->index();
            $table->string('segmento', 50)->nullable();
            $table->string('segmento_inegi', 50)->nullable();
            $table->string('modelo_de_unidad', 100)->nullable();
            $table->unsignedSmallInteger('anio_modelo')->nullable();
            $table->unsignedInteger('veces_vin')->nullable();
            $table->string('clave_vehicular', 30)->nullable();
            $table->string('mes_l', 30)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventarios');
    }
};
