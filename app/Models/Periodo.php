<?php

namespace App\Models;

use App\Enums\EstadoPeriodo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Periodo extends Model
{
    use HasFactory;

    protected $fillable = ['nombre', 'fecha_inicio', 'fecha_fin', 'fecha_inicio_matricula', 'fecha_fin_matricula', 'estado'];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'fecha_inicio_matricula' => 'date',
            'fecha_fin_matricula' => 'date',
            'estado' => EstadoPeriodo::class,
        ];
    }

    public function scopeActivo(Builder $query): Builder
    {
        return $query->where('estado', EstadoPeriodo::ACTIVO->value);
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function fichasNotas(): HasMany
    {
        return $this->hasMany(FichaNota::class);
    }

    public function notas(): HasMany
    {
        return $this->hasMany(Nota::class);
    }

    /** RB-01: período activo y fecha actual dentro del rango de matrícula. */
    public function matriculaAbierta(): bool
    {
        $hoy = now()->startOfDay();

        return $this->estado === EstadoPeriodo::ACTIVO
            && $hoy->betweenIncluded($this->fecha_inicio_matricula, $this->fecha_fin_matricula);
    }

    public function periodoAnterior(): ?self
    {
        return self::where('fecha_inicio', '<', $this->fecha_inicio)->orderByDesc('fecha_inicio')->first();
    }
}
