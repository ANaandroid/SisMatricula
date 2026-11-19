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
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->restrictOnDelete();
            $table->foreignId('periodo_id')->constrained('periodos')->restrictOnDelete();
            $table->foreignId('matricula_id')->nullable()->constrained('matriculas')->restrictOnDelete();
            $table->enum('tipo', TipoPago::values());
            $table->decimal('monto', 8, 2);
            $table->dateTime('fecha_pago');
            $table->string('n_operacion', 30);
            $table->string('comprobante');
            $table->string('motivo_rechazo')->nullable();
            $table->enum('estado', EstadoPago::values())->default(EstadoPago::PENDIENTE->value);
            $table->timestamps();
            $table->index(['estado', 'periodo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
