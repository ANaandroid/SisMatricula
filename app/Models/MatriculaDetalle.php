<?php

namespace App\Models;

use App\Enums\TipoDetalle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatriculaDetalle extends Model
{
    protected $fillable = ['matricula_id', 'curso_id', 'tipo', 'pendiente_pago'];

    protected function casts(): array
    {
        return ['tipo' => TipoDetalle::class, 'pendiente_pago' => 'boolean'];
    }

    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class);
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }
}
