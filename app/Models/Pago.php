<?php

namespace App\Models;

use App\Enums\EstadoPago;
use App\Enums\TipoPago;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    protected $fillable = ['estudiante_id', 'periodo_id', 'matricula_id', 'tipo', 'monto', 'fecha_pago', 'n_operacion', 'comprobante', 'motivo_rechazo', 'estado'];

    protected function casts(): array
    {
        return ['tipo' => TipoPago::class, 'estado' => EstadoPago::class, 'monto' => 'decimal:2', 'fecha_pago' => 'datetime'];
    }

    public function scopePendientes(Builder $query): Builder
    {
        return $query->where('estado', EstadoPago::PENDIENTE->value);
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class);
    }
}
