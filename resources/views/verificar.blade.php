@use('App\Enums\EstadoMatricula')
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Verificar ficha de matrícula · IESTP-ESPINAR</title>
    <style>
        :root { --azul: #1565C0; --ok: #2E7D32; --mal: #C62828; --texto: #222; --suave: #667; --fondo: #F4F6F9; --tarjeta: #fff; --borde: #DDE2E8; }
        @media (prefers-color-scheme: dark) { :root { --texto: #E6E8EB; --suave: #A0A8B4; --fondo: #15181D; --tarjeta: #1F242B; --borde: #343B45; --ok: #66BB6A; --mal: #EF5350; } }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--fondo); color: var(--texto); }
        main { max-width: 520px; margin: 40px auto; padding: 0 16px; }
        .tarjeta { background: var(--tarjeta); border: 1px solid var(--borde); border-radius: 10px; overflow: hidden; }
        header { background: var(--azul); color: #fff; padding: 14px 18px; font-weight: 600; }
        .cuerpo { padding: 18px; }
        .estado { font-size: 1.15rem; font-weight: 600; margin: 0 0 12px; }
        .ok { color: var(--ok); } .mal { color: var(--mal); }
        dl { display: grid; grid-template-columns: max-content 1fr; gap: 6px 14px; margin: 0; }
        dt { color: var(--suave); } dd { margin: 0; }
        .pie { color: var(--suave); font-size: .85rem; margin-top: 14px; }
        code { word-break: break-all; }
    </style>
</head>
<body>
<main>
    <div class="tarjeta">
        <header>IESTP «ESPINAR» · Verificación de ficha de matrícula</header>
        <div class="cuerpo">
            @if ($matricula && $matricula->estado === EstadoMatricula::CONFIRMADA)
                <p class="estado ok">✔ Ficha auténtica: matrícula confirmada</p>
                <dl>
                    <dt>Estudiante</dt><dd>{{ $matricula->estudiante->nombreCompleto() }}</dd>
                    <dt>DNI</dt><dd>****{{ substr($matricula->estudiante->dni, -4) }}</dd>
                    <dt>Programa</dt><dd>{{ $matricula->estudiante->programa->nombre }}</dd>
                    <dt>Período</dt><dd>{{ $matricula->periodo->nombre }}</dd>
                    <dt>Ciclo</dt><dd>{{ $matricula->ciclo }}</dd>
                    <dt>N.° de matrícula</dt><dd>{{ str_pad($matricula->id, 6, '0', STR_PAD_LEFT) }}</dd>
                </dl>
            @elseif ($matricula)
                <p class="estado mal">✖ La matrícula existe pero no está confirmada</p>
                <p>Estado actual: <strong>{{ $matricula->estado->label() }}</strong>. Esta ficha no es válida.</p>
            @else
                <p class="estado mal">✖ Código no válido</p>
                <p>No existe una ficha de matrícula con este código. Puede ser una ficha alterada.</p>
            @endif
            <p class="pie">Código consultado: <code>{{ $codigo }}</code><br>Consultado el {{ now()->format('d/m/Y H:i') }} (hora de Lima).</p>
        </div>
    </div>
</main>
</body>
</html>
