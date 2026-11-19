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
        Schema::create('estudiantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('programa_id')->constrained('programas')->restrictOnDelete();
            $table->char('dni', 8)->unique();
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->unsignedTinyInteger('ciclo_actual')->default(1);
            $table->enum('tipo_ingreso', TipoIngreso::values());
            $table->year('anio_ingreso');
            $table->enum('estado', EstadoEstudiante::values())->default(EstadoEstudiante::ACTIVO->value);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estudiantes');
    }
};
