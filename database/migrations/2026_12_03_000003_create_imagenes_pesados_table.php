<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imagenes_pesados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excel_import_version_id')
                ->constrained('excel_import_versions')
                ->cascadeOnDelete();

            $table->char('registro_hash', 64)
                ->unique('imagenes_pesados_registro_hash_unique');

            $table->string('company', 150);
            $table->string('model', 150)->nullable();
            $table->string('version', 150)->nullable();
            $table->string('foton', 150)->nullable();
            $table->string('image_url', 500)->nullable();
            $table->string('image_logo', 500)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imagenes_pesados');
    }
};
