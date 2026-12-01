<?php

namespace Database\Factories;

use App\Enums\EstadoEstudiante;
use App\Enums\TipoIngreso;
use App\Models\Estudiante;
use App\Models\Programa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Estudiante> */
class EstudianteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'programa_id' => Programa::factory(),
            'dni' => fake()->unique()->numerify('7#######'),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName().' '.fake()->lastName(),
            'ciclo_actual' => 1,
            'tipo_ingreso' => TipoIngreso::EXAMEN,
            'anio_ingreso' => (int) date('Y'),
            'estado' => EstadoEstudiante::ACTIVO,
        ];
    }
}
