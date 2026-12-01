<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fichas_notas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->restrictOnDelete();
            $table->foreignId('periodo_id')->constrained('periodos')->restrictOnDelete();
            $table->dateTime('generada_en');
            $table->timestamps();
            $table->unique(['estudiante_id', 'periodo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fichas_notas');
    }
};
