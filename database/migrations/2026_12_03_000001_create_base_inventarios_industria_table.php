<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_inventarios_industria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excel_import_version_id')
                ->constrained('excel_import_versions', 'id', 'base_inv_ind_version_id_fk')
                ->cascadeOnDelete();

            $table->char('registro_hash', 64)
                ->unique('base_inv_ind_registro_hash_unique');

            $table->string('hoja', 30)->index();
            $table->string('tema', 150);
            $table->unsignedSmallInteger('anio')->nullable()->index();
            $table->string('mes', 30)->nullable();
            $table->unsignedTinyInteger('mes_numero')->nullable()->index();
            $table->string('marca', 100)->nullable()->index();
            $table->string('segmento', 50)->nullable();
            $table->string('clase', 100)->nullable();
            $table->string('pais_origen', 100)->nullable();
            $table->string('pais_destino', 100)->nullable();
            $table->integer('unidades')->nullable();
            $table->integer('menudeo')->nullable();
            $table->integer('mayoreo')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_inventarios_industria');
    }
};
