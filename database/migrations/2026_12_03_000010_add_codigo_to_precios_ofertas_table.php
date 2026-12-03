<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('precios_ofertas', function (Blueprint $table) {
            $table->string('codigo', 50)->nullable()->after('registro_hash')->index();
            $table->string('company', 150)->nullable()->change();
            $table->string('meses_sin_intereses', 50)->nullable()->change();
            $table->decimal('cargo_por_apertura', 12, 4)->nullable()->change();
            $table->decimal('tasas_de_interes', 8, 4)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('precios_ofertas', function (Blueprint $table) {
            $table->dropIndex(['codigo']);
            $table->dropColumn('codigo');
            $table->string('company', 150)->nullable(false)->change();
            $table->unsignedTinyInteger('meses_sin_intereses')->nullable()->change();
            $table->decimal('cargo_por_apertura', 12, 2)->nullable()->change();
            $table->decimal('tasas_de_interes', 5, 2)->nullable()->change();
        });
    }
};
