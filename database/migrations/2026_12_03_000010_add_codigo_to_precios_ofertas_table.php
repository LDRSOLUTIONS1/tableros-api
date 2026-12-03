<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('precios_ofertas')) {
            Schema::create('precios_ofertas', function (Blueprint $table) {
                $table->id();

                $table->foreignId('excel_import_version_id')
                    ->constrained('excel_import_versions')
                    ->cascadeOnDelete();

                $table->char('registro_hash', 64)
                    ->unique('precios_ofertas_registro_hash_unique');

                $table->string('codigo', 50)->nullable()->index();
                $table->string('company', 150)->nullable();
                $table->string('model', 150)->nullable();
                $table->string('version', 150)->nullable();
                $table->string('foton', 150)->nullable();
                $table->unsignedBigInteger('precio')->nullable();
                $table->unsignedBigInteger('bono')->nullable();
                $table->string('meses_sin_intereses', 50)->nullable();
                $table->decimal('cargo_por_apertura', 12, 4)->nullable();
                $table->decimal('tasas_de_interes', 8, 4)->nullable();

                $table->timestamps();
            });

            return;
        }

        Schema::table('precios_ofertas', function (Blueprint $table) {
            if (! Schema::hasColumn('precios_ofertas', 'codigo')) {
                $table->string('codigo', 50)->nullable()->after('registro_hash')->index();
            }
            $table->string('company', 150)->nullable()->change();
            $table->string('meses_sin_intereses', 50)->nullable()->change();
            $table->decimal('cargo_por_apertura', 12, 4)->nullable()->change();
            $table->decimal('tasas_de_interes', 8, 4)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('precios_ofertas')) {
            return;
        }

        Schema::table('precios_ofertas', function (Blueprint $table) {
            if (Schema::hasColumn('precios_ofertas', 'codigo')) {
                $table->dropIndex(['codigo']);
                $table->dropColumn('codigo');
            }
            $table->string('company', 150)->nullable(false)->change();
            $table->unsignedTinyInteger('meses_sin_intereses')->nullable()->change();
            $table->decimal('cargo_por_apertura', 12, 2)->nullable()->change();
            $table->decimal('tasas_de_interes', 5, 2)->nullable()->change();
        });
    }
};
