<?php

namespace Database\Factories;

use App\Models\Curso;
use App\Models\Programa;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Curso> */
class CursoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'programa_id' => Programa::factory(),
            'nombre' => 'Curso '.fake()->unique()->numerify('###'),
            'ciclo' => 1,
            'creditos' => 3,
            'horas' => 4,
            'estado' => true,
        ];
    }
}
