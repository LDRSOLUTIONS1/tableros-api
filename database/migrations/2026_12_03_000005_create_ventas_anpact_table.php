<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas_anpact', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excel_import_version_id')
                ->constrained('excel_import_versions')
                ->cascadeOnDelete();

            $table->char('registro_hash', 64)
                ->unique('ventas_anpact_registro_hash_unique');

            $table->unsignedBigInteger('id_registro')->index();
            $table->date('fecha')->nullable()->index();
            $table->unsignedSmallInteger('anio')->nullable()->index();
            $table->string('mes', 30)->nullable();
            $table->unsignedTinyInteger('mes_numero')->nullable()->index();
            $table->string('segmento', 50)->nullable();
            $table->string('clase', 100)->nullable();
            $table->integer('mayoreo')->nullable();
            $table->integer('menudeo')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas_anpact');
    }
};
