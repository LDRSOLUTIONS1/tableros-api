<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emplacamientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excel_import_version_id')
                ->constrained('excel_import_versions')
                ->cascadeOnDelete();

            $table->char('registro_hash', 64)
                ->unique('emplacamientos_registro_hash_unique');

            $table->string('empresa', 255)->nullable();
            $table->string('rfc', 50)->nullable();
            $table->unsignedBigInteger('id_registro')->index();
            $table->string('estado', 100)->nullable();
            $table->string('departamento', 150)->nullable();
            $table->date('registro')->nullable();
            $table->unsignedSmallInteger('modelo')->nullable();
            $table->string('marca', 100)->nullable();
            $table->string('clase', 150)->nullable();
            $table->string('estructura', 100)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emplacamientos');
    }
};
