<?php

use App\Enums\EstadoMatricula;
use App\Enums\EstadoEstudiante;
use App\Enums\EstadoNota;
use App\Enums\EstadoPago;
use App\Enums\EstadoPeriodo;
use App\Enums\TipoDetalle;
use App\Enums\TipoIngreso;
use App\Enums\TipoPago;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->restrictOnDelete();
            $table->foreignId('curso_id')->constrained('cursos')->restrictOnDelete();
            $table->foreignId('periodo_id')->constrained('periodos')->restrictOnDelete();
            $table->decimal('nota', 4, 2);
            $table->enum('estado', EstadoNota::values());
            $table->timestamps();
            $table->unique(['estudiante_id', 'curso_id', 'periodo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notas');
    }
};
