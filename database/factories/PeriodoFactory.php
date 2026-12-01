<?php

namespace Database\Factories;

use App\Enums\EstadoPeriodo;
use App\Models\Periodo;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Periodo> */
class PeriodoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->numerify('20##-1'),
            'fecha_inicio' => now()->subMonth(),
            'fecha_fin' => now()->addMonths(4),
            'fecha_inicio_matricula' => now()->subDays(7),
            'fecha_fin_matricula' => now()->addDays(14),
            'estado' => EstadoPeriodo::INACTIVO,
        ];
    }

    public function activo(): static
    {
        return $this->state(fn () => ['estado' => EstadoPeriodo::ACTIVO]);
    }

    /** Período cerrado, seis meses antes del actual. */
    public function anterior(): static
    {
        return $this->state(fn () => [
            'fecha_inicio' => now()->subMonths(7), 'fecha_fin' => now()->subMonths(2),
            'fecha_inicio_matricula' => now()->subMonths(7), 'fecha_fin_matricula' => now()->subMonths(6),
            'estado' => EstadoPeriodo::CERRADO,
        ]);
    }
}
