<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Programa> */
class ProgramaFactory extends Factory
{
    public function definition(): array
    {
        return ['nombre' => 'Programa '.fake()->unique()->word(), 'descripcion' => null, 'duracion_ciclos' => 6, 'estado' => true];
    }
}
