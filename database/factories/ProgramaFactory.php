<?php

namespace Database\Factories;

use App\Models\Programa;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Programa> */
class ProgramaFactory extends Factory
{
    public function definition(): array
    {
        return ['nombre' => 'Programa '.fake()->unique()->word(), 'descripcion' => null, 'duracion_ciclos' => 6, 'estado' => true];
    }
}
