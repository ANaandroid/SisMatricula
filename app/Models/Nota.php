<?php

namespace App\Models;

use App\Enums\EstadoNota;
use App\Enums\OrigenNota;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Nota extends Model
{
    protected $fillable = ['estudiante_id', 'curso_id', 'periodo_id', 'nota', 'estado', 'origen', 'acta_codigo'];

    protected function casts(): array
    {
        return ['estado' => EstadoNota::class, 'origen' => OrigenNota::class, 'nota' => 'decimal:2'];
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function estaAprobado(): bool
    {
        return $this->estado === EstadoNota::APROBADO;
    }
}
