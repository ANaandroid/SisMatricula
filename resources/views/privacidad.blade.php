<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aviso de privacidad · IESTP-ESPINAR</title>
    <style>
        :root { --azul: #1565C0; --texto: #222; --suave: #556; --fondo: #F4F6F9; --tarjeta: #fff; --borde: #DDE2E8; }
        @media (prefers-color-scheme: dark) { :root { --texto: #E6E8EB; --suave: #A0A8B4; --fondo: #15181D; --tarjeta: #1F242B; --borde: #343B45; --azul: #1E5AA8; } }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--fondo); color: var(--texto); line-height: 1.55; }
        main { max-width: 760px; margin: 32px auto; padding: 0 16px; }
        .tarjeta { background: var(--tarjeta); border: 1px solid var(--borde); border-radius: 10px; overflow: hidden; }
        header { background: var(--azul); color: #fff; padding: 14px 18px; font-weight: 600; }
        .cuerpo { padding: 6px 22px 18px; }
        h2 { font-size: 1.02rem; margin: 20px 0 6px; }
        p, li { font-size: .95rem; } ul { padding-left: 1.2rem; }
        .pie { color: var(--suave); font-size: .85rem; margin-top: 18px; }
        a { color: inherit; }
    </style>
</head>
<body>
<main>
    <div class="tarjeta">
        <header>IESTP «ESPINAR» · Aviso de privacidad del Sistema de Matrículas</header>
        <div class="cuerpo">
            <p>En cumplimiento de la <b>Ley N.° 29733, Ley de Protección de Datos Personales</b>, y su Reglamento (D.S. N.° 016-2024-JUS), el Instituto de Educación Superior Tecnológico Público «Espinar» informa cómo trata los datos personales registrados en este sistema.</p>

            <h2>1. Responsable</h2>
            <p>IESTP «Espinar», Espinar, Cusco, Perú. Las consultas y solicitudes se atienden en <b>Secretaría Académica</b>.</p>

            <h2>2. Datos que se tratan</h2>
            <ul>
                <li>Identificación y contacto: nombres, apellidos, DNI y correo electrónico.</li>
                <li>Datos académicos: programa de estudios, ciclo, notas, cursos matriculados y condición académica.</li>
                <li>Datos de pago: montos, N.° de operación e imagen del comprobante (voucher).</li>
                <li>Registros de uso: accesos y acciones realizadas en el sistema (auditoría).</li>
            </ul>

            <h2>3. Finalidad</h2>
            <p>Gestionar la matrícula: verificar requisitos, calcular y verificar pagos, emitir la ficha de matrícula y la ficha de notas, enviar avisos por correo sobre el trámite y elaborar reportes internos. Los datos no se usan para fines comerciales.</p>

            <h2>4. Destinatarios y transferencias</h2>
            <ul>
                <li><b>Personal autorizado</b> del instituto (Secretaría Académica, Tesorería y Administración), cada uno solo con los datos que su función requiere.</li>
                <li><b>Proveedor de alojamiento web</b>, donde se guardan la base de datos y los comprobantes.</li>
                <li><b>Google LLC (Gemini)</b>, fuera del Perú, <b>solo si el estudiante acepta usar el asistente virtual</b>. Se envían su nombre, programa, ciclo, cursos y estado de sus pagos; nunca su DNI, correo, teléfono, N.° de operación ni las observaciones escritas por el personal. El uso del asistente es opcional y el consentimiento puede retirarse en cualquier momento desde la misma pantalla.</li>
            </ul>
            <p>La ficha de matrícula lleva un código QR de verificación: quien lo escanea ve el nombre del estudiante, su programa y el período, con el DNI oculto.</p>

            <h2>5. Conservación</h2>
            <p>Los datos académicos se conservan mientras sean necesarios para la historia académica del estudiante. Las imágenes de los comprobantes de pago se eliminan pasados <b>{{ config('matriculas.conservar_vouchers_anios') }} años</b> desde el cierre del período al que corresponden. Se hacen copias de respaldo periódicas protegidas.</p>

            <h2>6. Seguridad</h2>
            <p>Conexión cifrada (HTTPS), contraseñas protegidas, acceso por roles, comprobantes en almacenamiento privado, registro de auditoría de las acciones críticas y respaldos.</p>

            <h2>7. Derechos del titular</h2>
            <p>Usted puede ejercer sus derechos de <b>acceso, rectificación, cancelación y oposición</b> (ARCO) presentando una solicitud en Secretaría Académica. Si considera que no fueron atendidos, puede acudir a la Autoridad Nacional de Protección de Datos Personales del Ministerio de Justicia y Derechos Humanos.</p>

            <p class="pie">Última actualización: diciembre de 2026 · <a href="{{ route('login') }}">Volver al sistema</a></p>
        </div>
    </div>
</main>
</body>
</html>
