<?php

use App\Enums\OrigenNota;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RF-29 / RF-30: integración con el Sistema Académico por API.
 * - clientes_api: sistemas externos autorizados (dueños de los tokens Sanctum; no son usuarios que inician sesión).
 * - actas_recibidas: cada acta de notas recibida, para que un reenvío no duplique nada (idempotencia).
 * - notas.origen / notas.acta_codigo: de dónde viene la última versión de cada nota.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes_api', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60)->unique();
            $table->boolean('estado')->default(true);
            $table->timestamps();
        });

        Schema::create('actas_recibidas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->foreignId('cliente_api_id')->constrained('clientes_api')->restrictOnDelete();
            $table->foreignId('periodo_id')->constrained()->restrictOnDelete();
            $table->foreignId('curso_id')->constrained()->restrictOnDelete();
            $table->string('tipo', 20);
            $table->unsignedSmallInteger('total');
            $table->char('huella', 64); // SHA-256 del contenido: el mismo código con otras notas se rechaza
            $table->json('resultado');
            $table->timestamps();
        });

        Schema::table('notas', function (Blueprint $table) {
            $table->string('origen', 15)->default(OrigenNota::MANUAL->value)->after('estado');
            $table->string('acta_codigo', 40)->nullable()->after('origen');
        });
    }

    public function down(): void
    {
        Schema::table('notas', function (Blueprint $table) {
            $table->dropColumn(['origen', 'acta_codigo']);
        });
        Schema::dropIfExists('actas_recibidas');
        Schema::dropIfExists('clientes_api');
    }
};
