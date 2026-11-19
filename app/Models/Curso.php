<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Curso extends Model
{
    use HasFactory;

    protected $fillable = ['programa_id', 'nombre', 'ciclo', 'creditos', 'horas', 'estado'];

    protected function casts(): array
    {
        return ['estado' => 'boolean', 'ciclo' => 'integer', 'creditos' => 'integer', 'horas' => 'integer'];
    }

    public function programa(): BelongsTo
    {
        return $this->belongsTo(Programa::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(MatriculaDetalle::class);
    }

    public function notas(): HasMany
    {
        return $this->hasMany(Nota::class);
    }
}
