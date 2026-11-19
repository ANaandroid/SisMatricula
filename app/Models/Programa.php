<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Programa extends Model
{
    use HasFactory;

    protected $fillable = ['nombre', 'descripcion', 'duracion_ciclos', 'estado'];

    protected function casts(): array
    {
        return ['estado' => 'boolean', 'duracion_ciclos' => 'integer'];
    }

    public function cursos(): HasMany
    {
        return $this->hasMany(Curso::class);
    }

    public function estudiantes(): HasMany
    {
        return $this->hasMany(Estudiante::class);
    }

    /** Plan de estudios: cursos activos de un ciclo. */
    public function cursosDelCiclo(int $ciclo): Collection
    {
        return $this->cursos()->where('ciclo', $ciclo)->where('estado', true)->orderBy('nombre')->get();
    }
}
