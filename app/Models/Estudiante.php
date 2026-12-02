<?php

namespace App\Models;

use App\Enums\EstadoEstudiante;
use App\Enums\EstadoNota;
use App\Enums\TipoIngreso;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Estudiante extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'programa_id', 'dni', 'nombres', 'apellidos', 'ciclo_actual', 'tipo_ingreso', 'anio_ingreso', 'estado'];

    protected function casts(): array
    {
        return [
            'tipo_ingreso' => TipoIngreso::class,
            'estado' => EstadoEstudiante::class,
            'ciclo_actual' => 'integer',
            'anio_ingreso' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function programa(): BelongsTo
    {
        return $this->belongsTo(Programa::class);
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

    public function nombreCompleto(): string
    {
        return $this->apellidos.', '.$this->nombres;
    }

    /**
     * RB-03: ingresante = estudiante del primer ciclo. Desde el ciclo 2 es regular aunque no tenga
     * matrículas anteriores en el sistema (Secretaría carga sus notas previas antes de matricularse).
     */
    public function esIngresante(): bool
    {
        return $this->ciclo_actual <= 1;
    }

    /**
     * Cursos desaprobados pendientes de recuperar (RB-11):
     * tienen al menos una nota desaprobatoria y ninguna aprobatoria.
     */
    public function cursosDesaprobados(): Collection
    {
        // Una sola consulta con subconsultas (antes eran tres idas a la base de datos).
        $notas = fn (EstadoNota $estado) => Nota::select('curso_id')
            ->where('estudiante_id', $this->id)
            ->where('estado', $estado->value);

        return Curso::query()
            ->where('programa_id', $this->programa_id) // solo cursos de su programa actual
            ->whereIn('id', $notas(EstadoNota::DESAPROBADO))
            ->whereNotIn('id', $notas(EstadoNota::APROBADO))
            ->orderBy('ciclo')->orderBy('nombre')
            ->get();
    }

    /** RB-11: apto mientras no esté retirado (hasta 4 desaprobados pendientes). */
    public function esApto(): bool
    {
        return $this->estado === EstadoEstudiante::ACTIVO
            && $this->cursosDesaprobados()->count() <= config('matriculas.max_desaprobados_pendientes');
    }
}
