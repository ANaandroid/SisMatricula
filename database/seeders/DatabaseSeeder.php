<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Catálogos: necesarios también en producción.
        $this->call([ProgramaCursoSeeder::class]);

        // Datos de demostración ficticios: SOLO en entorno local (guía del curso).
        if (app()->environment('local')) {
            $this->call([DemoSeeder::class]);
        }
    }
}
