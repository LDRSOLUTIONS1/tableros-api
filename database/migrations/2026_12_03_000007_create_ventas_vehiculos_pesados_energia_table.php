<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas_vehiculos_pesados_energia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excel_import_version_id')
                ->constrained('excel_import_versions', 'id', 'vvp_energia_version_id_fk')
                ->cascadeOnDelete();

            $table->char('registro_hash', 64)
                ->unique('vvp_energia_registro_hash_unique');

            $table->string('tema', 150);
            $table->unsignedSmallInteger('anio')->nullable()->index();
            $table->string('mes', 30)->nullable();
            $table->unsignedTinyInteger('mes_numero')->nullable()->index();
            $table->string('marca', 100)->nullable()->index();
            $table->string('segmento', 50)->nullable();
            $table->string('fuente_energia', 100)->nullable();
            $table->integer('ventas_menudeo')->nullable();
            $table->integer('ventas_mayoreo')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas_vehiculos_pesados_energia');
    }
};
