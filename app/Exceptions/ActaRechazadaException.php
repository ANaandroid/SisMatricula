<?php

namespace App\Exceptions;

/**
 * RF-30: el acta no se puede registrar. Lleva el detalle por estudiante y el código HTTP de la respuesta
 * (422 si hay datos inválidos, 409 si el código del acta ya se usó con otras notas).
 */
class ActaRechazadaException extends ReglaNegocioException
{
    /** @param  array<int, array{dni: string, motivo: string}>  $errores */
    public function __construct(string $mensaje, public readonly array $errores = [], public readonly int $estado = 422)
    {
        parent::__construct($mensaje);
    }
}
