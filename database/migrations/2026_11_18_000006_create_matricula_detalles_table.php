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
        Schema::create('matricula_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained('matriculas')->cascadeOnDelete();
            $table->foreignId('curso_id')->constrained('cursos')->restrictOnDelete();
            $table->enum('tipo', TipoDetalle::values());
            $table->timestamps();
            $table->unique(['matricula_id', 'curso_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matricula_detalles');
    }
};
