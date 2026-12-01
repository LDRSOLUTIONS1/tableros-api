<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_identificacion_clusters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excel_import_version_id')
                ->constrained('excel_import_versions')
                ->cascadeOnDelete();

            $table->char('registro_hash', 64)
                ->unique('base_identificacion_clusters_registro_hash_unique');

            $table->string('fabricante', 150)->index();
            $table->string('pais', 100)->nullable();
            $table->string('colonia', 255)->nullable();
            $table->string('cp', 20)->nullable();
            $table->string('municipio', 150)->nullable();
            $table->string('estado', 100)->nullable()->index();
            $table->string('ciudad', 150)->nullable();
            $table->string('segmento', 100)->nullable();
            $table->unsignedBigInteger('cantidad')->nullable();
            $table->string('distribuidor', 255)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_identificacion_clusters');
    }
};
