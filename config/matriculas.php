<?php

/*
 | Parámetros del negocio (RB-12, RB-11, RB-13).
 | Los montos los fija el sistema; el estudiante no los digita.
 | Repitencia: el costo de cada curso depende de sus créditos
 | (costo del curso = créditos × monto por crédito). Si el monto por
 | crédito vale 0, el pago de repitencia no se genera.
 */
return [
    'montos' => [
        'ficha_notas' => (float) env('MONTO_FICHA_NOTAS', 1.00),
        'matricula' => (float) env('MONTO_MATRICULA', 100.00),
        'repitencia_por_credito' => (float) env('MONTO_REPITENCIA_POR_CREDITO', 10.00),
    ],
    'nota_minima_aprobatoria' => 13,
    'max_desaprobados_pendientes' => 4,

    // Respaldos automáticos (cron diario de «php artisan respaldo:crear»).
    'respaldos' => [
        'conservar' => (int) env('RESPALDO_CONSERVAR', 14),   // copias de cada tipo que quedan en el servidor
        'correo' => env('RESPALDO_CORREO'),                    // copia fuera del servidor (vacío = no se envía)
        'correo_max_mb' => (int) env('RESPALDO_CORREO_MAX_MB', 15),
    ],
];
