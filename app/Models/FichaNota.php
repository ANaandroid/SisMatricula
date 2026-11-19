<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class FichaNota extends Model
{
    protected $table = 'fichas_notas';

    protected $fillable = ['estudiante_id', 'periodo_id', 'generada_en'];

    protected function casts(): array
    {
        return ['generada_en' => 'datetime'];
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    /** Notas del estudiante en el período de la ficha. */
    public function notas(): Collection
    {
        return Nota::with('curso')
            ->where('estudiante_id', $this->estudiante_id)
            ->where('periodo_id', $this->periodo_id)
            ->get()
            ->sortBy(fn (Nota $n) => $n->curso->nombre);
    }

    public function promedio(): ?float
    {
        $notas = $this->notas();

        return $notas->isEmpty() ? null : round((float) $notas->avg('nota'), 2);
    }
}
