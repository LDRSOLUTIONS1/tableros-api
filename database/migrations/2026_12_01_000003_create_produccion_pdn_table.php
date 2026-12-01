<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produccion_pdn', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excel_import_version_id')
                ->constrained('excel_import_versions')
                ->cascadeOnDelete();

            $table->char('registro_hash', 64)
                ->unique('produccion_pdn_registro_hash_unique');

            $table->string('modelo', 100)->nullable();
            $table->string('vin', 30)->index();
            $table->string('cod_origen', 50)->nullable();
            $table->string('ein', 50)->nullable();
            $table->string('color', 50)->nullable();
            $table->date('fecha_recepcion')->nullable();
            $table->date('fecha_produccion')->nullable()->index();
            $table->date('mes_prod')->nullable();
            $table->unsignedSmallInteger('anio')->nullable()->index();
            $table->unsignedTinyInteger('mes')->nullable()->index();
            $table->string('modelo_2', 100)->nullable();
            $table->string('producto', 100)->nullable();
            $table->string('origen', 50)->nullable();
            $table->string('seg_inegi', 50)->nullable();
            $table->string('mod_inegi', 50)->nullable();
            $table->string('seg_pn', 50)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produccion_pdn');
    }
};
