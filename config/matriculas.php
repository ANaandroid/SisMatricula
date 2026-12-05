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

    // RF-23: clave del código de verificación de las fichas. Si se deja vacía se usa APP_KEY
    // (como hasta ahora). Fijarla permite rotar APP_KEY sin invalidar las fichas ya impresas.
    'ficha_hmac_key' => env('FICHA_HMAC_KEY'),

    // C1: el DemoSeeder solo corre en producción si se permite explícitamente (sistema de demostración).
    'demo_permitida' => (bool) env('DEMO_PERMITIDA', false),

    // A5 (Ley 29733): años que se conservan las imágenes de los vouchers tras cerrar su período.
    'conservar_vouchers_anios' => (int) env('CONSERVAR_VOUCHERS_ANIOS', 5),

    // B1: enviar los correos por la cola (requiere el cron de «php artisan queue:work --stop-when-empty»).
    'correo_en_cola' => (bool) env('CORREO_EN_COLA', false),

    // API del Sistema Académico (Fase 7.3).
    'api' => [
        // IP (o rangos CIDR) desde las que se acepta la API, separadas por comas. Lista vacía = nadie entra.
        'ips_permitidas' => array_values(array_filter(array_map('trim', explode(',', (string) env('API_IPS_PERMITIDAS', '127.0.0.1,::1'))))),
        // Vida de los tokens nuevos de «integracion:token» (se cambia con --dias).
        'token_dias' => (int) env('API_TOKEN_DIAS', 90),
    ],

    // Respaldos automáticos (cron diario de «php artisan respaldo:crear»).
    'respaldos' => [
        'conservar' => (int) env('RESPALDO_CONSERVAR', 14),   // copias de cada tipo que quedan en el servidor
        'correo' => env('RESPALDO_CORREO'),                    // copia fuera del servidor (vacío = no se envía)
        'correo_max_mb' => (int) env('RESPALDO_CORREO_MAX_MB', 15),
        'directorio' => env('RESPALDO_DIRECTORIO'),                    // relativo al proyecto; vacío = storage/app/respaldos
    ],
];
