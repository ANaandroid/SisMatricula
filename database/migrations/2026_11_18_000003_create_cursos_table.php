<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programa_id')->constrained('programas')->restrictOnDelete();
            $table->string('nombre', 150);
            $table->unsignedTinyInteger('ciclo');
            $table->unsignedTinyInteger('creditos');
            $table->unsignedTinyInteger('horas');
            $table->boolean('estado')->default(true);
            $table->timestamps();
            $table->index(['programa_id', 'ciclo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cursos');
    }
};
