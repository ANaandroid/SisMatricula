<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RF-27 / RB-18: cursos de repitencia agregados después de pagar la matrícula.
 * Quedan «pendientes de pago» hasta que Tesorería confirma su pago de repitencia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matricula_detalles', function (Blueprint $table) {
            $table->boolean('pendiente_pago')->default(false)->after('tipo');
        });
    }

    public function down(): void
    {
        Schema::table('matricula_detalles', function (Blueprint $table) {
            $table->dropColumn('pendiente_pago');
        });
    }
};
