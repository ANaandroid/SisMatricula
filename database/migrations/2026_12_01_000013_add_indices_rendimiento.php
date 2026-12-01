<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Índices para las consultas más frecuentes (bandejas de Secretaría, Tesorería, inicio y auditoría). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matriculas', function (Blueprint $table) {
            $table->index(['periodo_id', 'estado']);
        });
        Schema::table('notas', function (Blueprint $table) {
            $table->index(['estudiante_id', 'estado']);
        });
        Schema::table('auditoria', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('auditoria', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });
        Schema::table('notas', function (Blueprint $table) {
            $table->dropIndex(['estudiante_id', 'estado']);
        });
        Schema::table('matriculas', function (Blueprint $table) {
            // MySQL usa el índice compuesto para la llave foránea de periodo_id: se repone antes de quitarlo.
            $table->index('periodo_id', 'matriculas_periodo_id_foreign');
            $table->dropIndex(['periodo_id', 'estado']);
        });
    }
};
