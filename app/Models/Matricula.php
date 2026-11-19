<?php

namespace App\Models;

use App\Enums\EstadoMatricula;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Matricula extends Model
{
    use HasFactory;

    protected $fillable = ['estudiante_id', 'periodo_id', 'ciclo', 'estado', 'fecha_matricula', 'observaciones'];

    protected function casts(): array
    {
        return ['estado' => EstadoMatricula::class, 'fecha_matricula' => 'datetime', 'ciclo' => 'integer'];
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(MatriculaDetalle::class);
    }

    public function cursos(): BelongsToMany
    {
        return $this->belongsToMany(Curso::class, 'matricula_detalles')->withPivot('tipo')->withTimestamps();
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }
}
