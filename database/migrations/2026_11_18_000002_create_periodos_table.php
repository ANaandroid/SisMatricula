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
        Schema::create('periodos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 10)->unique();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->date('fecha_inicio_matricula');
            $table->date('fecha_fin_matricula');
            $table->enum('estado', EstadoPeriodo::values())->default(EstadoPeriodo::INACTIVO->value);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periodos');
    }
};
