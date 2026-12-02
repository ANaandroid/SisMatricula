<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** RF-30: acta de notas recibida del Sistema Académico (una fila por código de acta). */
class ActaRecibida extends Model
{
    protected $table = 'actas_recibidas';

    protected $fillable = ['codigo', 'cliente_api_id', 'periodo_id', 'curso_id', 'tipo', 'total', 'huella', 'resultado'];

    protected function casts(): array
    {
        return ['resultado' => 'array'];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(ClienteApi::class, 'cliente_api_id');
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }
}
