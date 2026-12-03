<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promociones_pesados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excel_import_version_id')
                ->constrained('excel_import_versions')
                ->cascadeOnDelete();

            $table->char('registro_hash', 64)
                ->unique('promociones_pesados_registro_hash_unique');

            $table->string('codigo', 50)->nullable()->index();
            $table->string('company', 150);
            $table->string('model', 150)->nullable();
            $table->string('version', 150)->nullable();
            $table->string('foton', 150)->nullable();
            $table->decimal('precio', 14, 2)->nullable();
            $table->decimal('bono', 14, 2)->nullable();
            $table->unsignedSmallInteger('meses_sin_intereses')->nullable();
            $table->decimal('cargo_por_apertura', 12, 4)->nullable();
            $table->decimal('tasas_de_interes', 8, 4)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promociones_pesados');
    }
};
