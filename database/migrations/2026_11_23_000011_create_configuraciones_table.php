<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** RF-22: parámetros editables por el Administrador (datos de pago). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuraciones', function (Blueprint $table) {
            $table->string('clave', 60)->primary();
            $table->text('valor')->nullable();
            $table->timestamps();
        });

        DB::table('configuraciones')->insert([
            ['clave' => 'yape_numero', 'valor' => '986621422', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::table('pagos', function (Blueprint $table) {
            $table->index('n_operacion');
        });
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropIndex(['n_operacion']);
        });
        Schema::dropIfExists('configuraciones');
    }
};
