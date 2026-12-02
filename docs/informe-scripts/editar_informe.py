"""Actualiza el informe v1.2 (APA) a v1.4: RB-03, RB-19, Ley 29733, 93 pruebas, Tablas 39/41/45/50/53, etc.
Uso: python3 editar_informe.py <document.xml> <salida_pruebas.txt>
Edita el XML en su lugar. Cada cambio exige que el texto buscado exista exactamente las veces indicadas."""
import re
import sys
from xml.sax.saxutils import escape

RUTA, PRUEBAS = sys.argv[1], sys.argv[2]
x = open(RUTA, encoding='utf8').read()

# ----------------------------------------------------------------- utilidades
def T(viejo, nuevo, n=1):
    """Reemplaza texto que está dentro de un solo <w:t> (o un fragmento XML exacto)."""
    global x
    c = x.count(viejo)
    assert c == n, f'{c} ocurrencias (se esperaban {n}): {viejo[:70]}'
    x = x.replace(viejo, nuevo)

def texto(frag):
    return ''.join(re.findall(r'<w:t(?: [^>]*)?>([^<]*)</w:t>', frag))

def filas():
    return [(m.start(), m.end()) for m in re.finditer(r'<w:tr(?: [^>]*)?>.*?</w:tr>', x, re.S)]

def fila(contiene):
    hits = [(s, e) for s, e in filas() if contiene in texto(x[s:e])]
    assert len(hits) == 1, f'{len(hits)} filas con: {contiene}'
    return hits[0]

def run(t, fmt='', sz=None):
    props = ''
    if 'b' in fmt: props += '<w:b/><w:bCs/>'
    if 'i' in fmt: props += '<w:i/><w:iCs/>'
    if 'c' in fmt: props = '<w:rFonts w:ascii="Consolas" w:hAnsi="Consolas" w:cs="Consolas"/>' + props
    if sz: props += f'<w:sz w:val="{sz}"/><w:szCs w:val="{sz}"/>'
    rpr = f'<w:rPr>{props}</w:rPr>' if props else ''
    return f'<w:r>{rpr}<w:t xml:space="preserve">{escape(t)}</w:t></w:r>'

def celdas_nuevas(fila_xml, valores):
    """Devuelve la fila con el texto de cada celda cambiado (None = se deja igual)."""
    partes = re.split(r'(<w:tc>.*?</w:tc>)', fila_xml, flags=re.S)
    i = 0
    for k, p in enumerate(partes):
        if not p.startswith('<w:tc>'):
            continue
        v = valores[i] if i < len(valores) else None
        i += 1
        if v is None:
            continue
        sz = re.search(r'<w:sz w:val="(\d+)"/>', p)
        b = '<w:b/>' in p
        ppr = re.search(r'<w:p(?: [^>]*)?>(<w:pPr>.*?</w:pPr>)', p, re.S)
        tcpr = re.search(r'<w:tcPr>.*?</w:tcPr>', p, re.S).group(0)
        partes[k] = f'<w:tc>{tcpr}<w:p>{ppr.group(1) if ppr else ""}{run(v, "b" if b else "", sz.group(1) if sz else None)}</w:p></w:tc>'
    assert i == len(valores), f'la fila tiene {i} celdas y se dieron {len(valores)}'
    return ''.join(partes)

def editar_fila(contiene, valores):
    global x
    s, e = fila(contiene)
    x = x[:s] + celdas_nuevas(x[s:e], valores) + x[e:]

def fila_despues(contiene, valores):
    global x
    s, e = fila(contiene)
    nueva = re.sub(r' w14:(?:paraId|textId)="[^"]*"', '', celdas_nuevas(x[s:e], valores))
    x = x[:e] + nueva + x[e:]

def celda(contiene, nuevo):
    """Reescribe una celda (buscada por su texto visible) con un solo run."""
    global x
    hits = [m for m in re.finditer(r'<w:tc>.*?</w:tc>', x, re.S) if contiene in texto(m.group(0))]
    assert len(hits) == 1, f'{len(hits)} celdas con: {contiene}'
    m = hits[0]
    x = x[:m.start()] + celdas_nuevas(m.group(0), [nuevo]) + x[m.end():]

def parrafo(contiene):
    i = x.find(contiene)
    assert i > 0 and x.find(contiene, i + 1) < 0, f'párrafo no único: {contiene}'
    s = max(x.rfind('<w:p>', 0, i), x.rfind('<w:p ', 0, i))
    return s, x.find('</w:p>', i) + 6

def ppr_de(contiene):
    s, e = parrafo(contiene)
    m = re.match(r'<w:p(?: [^>]*)?>(<w:pPr>.*?</w:pPr>)', x[s:e], re.S)
    return m.group(1)

def reescribir(contiene, *runs):
    """Cambia el contenido de un párrafo (buscado por un fragmento de un run) conservando su formato."""
    global x
    s, e = parrafo(contiene)
    m = re.match(r'(<w:p(?: [^>]*)?>)(<w:pPr>.*?</w:pPr>)', x[s:e], re.S)
    x = x[:s] + m.group(1) + m.group(2) + ''.join(runs) + '</w:p>' + x[e:]

def insertar_despues(contiene, nuevos):
    global x
    _, e = parrafo(contiene)
    x = x[:e] + ''.join(nuevos) + x[e:]

def insertar_antes(contiene, nuevos):
    global x
    s, _ = parrafo(contiene)
    x = x[:s] + ''.join(nuevos) + x[s:]

def P(ppr, *runs):
    return f'<w:p>{ppr}{"".join(runs)}</w:p>'

CUERPO = ppr_de('El proyecto tiene 51 pruebas automatizadas')       # párrafo APA con sangría
VINETA = ppr_de('No hay pasarela de pago en l')                       # viñeta (numId 50)
PASO = ppr_de('Para salir, abrir el men')                             # paso numerado del manual
REFER = ppr_de('Laravel. (2026)')                                     # referencia con sangría francesa

def paso(n, *runs):
    return P(PASO, run(f'{n}.', 'b'), '<w:r><w:tab/></w:r>', *runs)

# ----------------------------------------------------------------- Tabla 8: reglas de negocio
editar_fila('RB-03El estudiante es ingresante', [None,
    'El estudiante es ingresante (cursa el ciclo 1).',
    'No requiere ficha de notas; solo paga el derecho de matrícula. Desde el ciclo 2 es regular aunque no tenga historial en el sistema (Secretaría registra sus notas previas).',
    None])
fila_despues('RB-18Un estudiante con la matrícula pagada', ['RB-19',
    'Se cierra el período académico.',
    'El Administrador ve una vista previa y, al confirmar, cada estudiante activo con matrícula confirmada pasa al ciclo siguiente; quien termina el último ciclo del programa queda «egresado». Un período cerrado no se reactiva.',
    'PN-01, PN-03'])

# ----------------------------------------------------------------- Tabla 39: módulos
fila_despues('Mejoras v1.1–v1.2', ['Mejoras v1.3–v1.4',
    'Bloqueos contra el doble proceso de pagos y confirmaciones, respaldos automáticos, avance de ciclo al cerrar el período (RB-19), reabrir matrículas anuladas y pagos rechazados por error, auditoría de notas y usuarios, protección de datos personales (Ley N.° 29733), montos fijados por matrícula, modo oscuro y comando de paso a producción.',
    'Tabla 45 y sección 5.9'])

# ----------------------------------------------------------------- Tabla 41: implementación de reglas
editar_fila('RB-03 / RB-04 Ingresante y ficha', [None,
    'Estudiante::esIngresante() (ciclo 1) y FichaNotasService::generar()',
    'estudiante de ciclo 1 es ingresante; estudiante de ciclo 2 sin historial es regular'])
fila_despues('RB-18 Repitencia agregada', ['RB-19 Avance de ciclo al cerrar',
    'PeriodoService::vistaPreviaCierre() y cerrar(), en una transacción',
    'al cerrar el periodo los confirmados pasan de ciclo y el ultimo ciclo egresa'])

insertar_antes('>Código 9<', [P(CUERPO, run('Reglas del ciclo académico (versión 1.4).', 'b'), run(
    ' El ciclo del estudiante decide si es ingresante: solo quien cursa el ciclo 1 se matricula sin ficha de notas (RB-03); '
    'desde el ciclo 2 es regular aunque no tenga historial en el sistema, y Secretaría registra sus notas previas. Al cerrar un '
    'período, el Administrador ve primero una vista previa y, al confirmar, PeriodoService aplica en una sola transacción el avance '
    'de ciclo de los estudiantes activos con matrícula confirmada y el egreso de quienes terminan el último ciclo del programa '
    '(RB-19); un período cerrado ya no se reactiva. También se agregaron correcciones controladas: el Administrador puede reabrir '
    'una matrícula anulada por error y Tesorería un pago rechazado por error, siempre con registro en la auditoría.'))])

# ----------------------------------------------------------------- 5.9 auditoría, seguridad, datos personales, modo oscuro
insertar_despues(' registra el usuario, la acción, la entidad', [
    P(CUERPO, run('Auditoría y seguridad (versión 1.4).', 'b'), run(
        ' La auditoría también registra el registro y la corrección de notas, los cambios de rol, de estado y de correo de los '
        'usuarios, los datos de los estudiantes y los catálogos; cuando cambia el correo de un estudiante, se avisa también al correo '
        'anterior. El inicio de sesión se bloquea tras 5 intentos fallidos con la misma cuenta desde la misma IP, cambiar la contraseña '
        'cierra las demás sesiones y la cabecera Content-Security-Policy solo permite recursos del propio servidor, que ahora sirve '
        'todos los complementos sin CDN. Los pagos y las confirmaciones bloquean la fila que procesan, de modo que una misma operación '
        'no se procesa dos veces aunque dos usuarios pulsen a la vez.')),
    P(CUERPO, run('Protección de datos personales.', 'b'), run(
        ' Para cumplir la Ley N.° 29733 y su reglamento (Congreso de la República del Perú, 2011; Ministerio de Justicia y Derechos '
        'Humanos, 2024), el sistema publica un aviso de privacidad en /privacidad, enlazado desde el login y el pie de cada página; '
        'pide el consentimiento del estudiante antes de enviar sus datos académicos al asistente virtual y le permite retirarlo; envía '
        'a Google Gemini solo los datos mínimos; y elimina los vouchers con más de 5 años con el comando mensual '
        'privacidad:purgar-vouchers.')),
    P(CUERPO, run('Respaldos y paso a producción.', 'b'), run(
        ' El comando respaldo:crear genera cada día una copia comprimida de la base de datos y de los vouchers, conserva las 14 más '
        'recientes y envía una copia por correo. Para el uso real, el comando sistema:produccion hace un respaldo previo, borra los '
        'datos de demostración en una transacción, conserva los programas, cursos y datos de pago, y crea la cuenta del Administrador, '
        'que define su contraseña con el enlace de recuperación. En producción, DemoSeeder se niega a ejecutarse salvo que '
        'DEMO_PERMITIDA=true.')),
    P(CUERPO, run('Modo oscuro.', 'b'), run(
        ' La barra superior tiene un selector Claro, Oscuro o Automático (este último sigue la preferencia del sistema operativo). '
        'La elección se guarda en el navegador y la hoja de estilos institucional (public/css/iestp.css) aclara el azul del escudo '
        'en textos y enlaces para mantener un contraste legible sobre fondo oscuro (RNF-04).')),
])

# ----------------------------------------------------------------- 5.10 y Código 13
T('El proyecto incluye 51 pruebas automatizadas: 5 unitarias sobre las reglas de negocio y 46 funcionales',
  'El proyecto incluye 93 pruebas automatizadas: 5 unitarias sobre las reglas de negocio y 88 funcionales')
T('todas se superaron con 313 aserciones', 'todas se superaron con 510 aserciones')

lineas = [l.rstrip('\n') for l in open(PRUEBAS, encoding='utf8') if l.strip()]
i = x.find('   PASS  Tests\\Unit\\ReglasNegocioTest')
s = max(x.rfind('<w:p>', 0, i), x.rfind('<w:p ', 0, i))
e = x.find('</w:p>', i) + 6
ppr_cod = re.match(r'<w:p(?: [^>]*)?>(<w:pPr>.*?</w:pPr>)', x[s:e], re.S).group(1)
rpr_cod = '<w:rPr><w:rFonts w:ascii="Consolas" w:hAnsi="Consolas" w:cs="Consolas"/><w:sz w:val="17"/><w:szCs w:val="17"/></w:rPr>'
cuerpo = '<w:r><w:br/></w:r>'.join(f'<w:r>{rpr_cod}<w:t xml:space="preserve">{escape(l)}</w:t></w:r>' for l in lineas)
x = x[:s] + f'<w:p>{ppr_cod}{cuerpo}</w:p>' + x[e:]

# ----------------------------------------------------------------- 6.3 y Tabla 45
T('El proyecto tiene 51 pruebas automatizadas con 313 aserciones, organizadas en nueve archivos (Tabla 45). Se ejecutan con php artisan test y tardan unos 5 segundos.',
  'El proyecto tiene 93 pruebas automatizadas con 510 aserciones, organizadas en 18 archivos (Tabla 45). Se ejecutan con php artisan test y tardan unos 11 segundos.')
T('hecha después de implementar las mejoras de la versión 1.2 y las correcciones de la revisión externa.',
  'hecha después de implementar las mejoras de la versión 1.4: los hallazgos de la auditoría externa, la protección de datos personales y el modo oscuro.')

editar_fila('tests/Feature/AutenticacionTest.php', [None, None, '7',
    'Invitado redirigido al login, login válido e inválido, usuario desactivado, logout, acceso por rol y ayudas de acceso del login (RF-01, RF-02).', '7 / 7'])
editar_fila('tests/Feature/AsistenteTest.php', [None, None, '7',
    'Respuestas sin datos sensibles, error de Gemini, modelo de respaldo, límites diario y global, consentimiento previo y acceso solo de estudiantes (RF-25).', '7 / 7'])
editar_fila('tests/Feature/DatosPagoTest.php', [None, None, '5',
    'Datos de Yape y QR, permisos del Administrador, número inválido, N.° de operación único y montos fijados por matrícula (RF-22, RB-12, RB-17).', '5 / 5'])
editar_fila('tests/Feature/PantallasTest.php', [None, None, '2',
    'Cada rol abre todas sus pantallas con los datos de demostración y el panel ofrece el selector de modo oscuro.', '2 / 2'])
nuevas = [
    ('AdministracionTest', 5, 'El Administrador no se quita el acceso, cambios de rol y notas auditados, aviso al correo anterior y bloqueo de login por cuenta (RNF-08).'),
    ('CicloAcademicoTest', 4, 'Ingresante del ciclo 1, regular desde el ciclo 2, avance de ciclo y egreso al cerrar el período, y cierre solo por el Administrador (RB-03, RB-19).'),
    ('CorreccionesTest', 4, 'Reabrir una matrícula anulada y un pago rechazado por error, revalidar al confirmar y no reactivar un período cerrado.'),
    ('OperacionTest', 3, 'Política de seguridad de contenido sin dominios externos, PDF por período con vista paginada y correos en cola.'),
    ('PasarAProduccionTest', 2, 'sistema:produccion exige confirmación, borra los datos de prueba, conserva los catálogos y crea el Administrador.'),
    ('PrivacidadTest', 2, 'Aviso de privacidad público enlazado desde el login y purga de los vouchers vencidos (Ley N.° 29733).'),
    ('RespaldoTest', 2, 'Volcado con estructura y datos, rotación de copias y envío por correo (respaldo:crear).'),
    ('RevisionCodigoTest', 5, 'Correcciones de la revisión de código: avisos de cambio de correo, montos históricos, cupo del asistente y auditoría legible.'),
    ('SeguridadTest', 10, 'Pagos y confirmaciones sin doble proceso, voucher eliminado si falla el registro, permisos de la ficha, contraseñas robustas, cierre de otras sesiones y sumas en la base.'),
]
ancla = 'tests/Feature/PantallasTest.php'
for nombre, n, que in nuevas:
    fila_despues(ancla, [f'tests/Feature/{nombre}.php', 'Feature', str(n), que, f'{n} / {n}'])
    ancla = f'tests/Feature/{nombre}.php'
s, e = fila('313 aserciones')
f = x[s:e].replace('>51<', '>93<').replace('>313 aserciones<', '>510 aserciones<').replace('>51 / 51<', '>93 / 93<')
x = x[:s] + f + x[e:]

# ----------------------------------------------------------------- límite de inicio de sesión (M3)
T('Rutas públicas (login con throttle:5,1)', 'Rutas públicas (login con 5 intentos fallidos por cuenta e IP)')
T('GET/POST /login (throttle:5,1)', 'GET/POST /login (5 intentos fallidos por cuenta e IP)')
T('>throttle:5,1 en POST /login<', '>5 intentos fallidos por cuenta e IP en POST /login (RateLimiter)<')
celda('Límite intencional throttle:5,1 contra fuerza bruta.', 'Límite intencional de 5 intentos fallidos por cuenta e IP contra fuerza bruta.')
celda('AuthController, throttle:5,1', 'AuthController, límite por cuenta e IP')
n_antes = len(x)
x, n = re.subn(r'el sexto intento de inicio de sesión dentro del mismo minuto devuelve </w:t></w:r>.*?throttle:5,1</w:t></w:r>',
    'el sexto intento fallido con la misma cuenta y desde la misma IP dentro del mismo minuto se rechaza con el mensaje «Demasiados intentos fallidos» (límite por cuenta e IP de la versión 1.4)</w:t></w:r>', x, count=1, flags=re.S)
assert n == 1, '6.4 sin la frase esperada'

# ----------------------------------------------------------------- recursos locales (M7) en lugar de CDN
T('los recursos de AdminLTE se publican con artisan y los complementos se sirven por CDN.',
  'los recursos de AdminLTE se publican con artisan y, desde la versión 1.4, todos los complementos se sirven desde el propio servidor (sin CDN).')
T('No se usa npm ni Vite; los complementos de AdminLTE se cargan por CDN.',
  'No se usa npm ni Vite; los complementos de AdminLTE se sirven desde el propio servidor.')
T('AdminLTE 4 publicado con Composer y complementos por CDN;', 'AdminLTE 4 publicado con Composer y complementos servidos localmente;')
T('con internet (Bootstrap y los iconos se cargan por CDN).', 'sin necesidad de CDN (Bootstrap y los iconos se sirven desde el propio servidor).')

# ----------------------------------------------------------------- Tabla 31: mecanismos de seguridad
fila_despues('Datos enviados a la IA', ['Política de seguridad de contenido',
    'Cabecera Content-Security-Policy que solo permite recursos del propio dominio; complementos servidos localmente',
    'Reduce el impacto de una inyección de código (XSS) (RNF-06).'])
fila_despues('Política de seguridad de contenidoCabecera', ['Protección de datos personales',
    'Aviso de privacidad, consentimiento antes de usar el asistente, datos mínimos y purga de vouchers después de 5 años',
    'Cumple la Ley N.° 29733 y su reglamento.'])
fila_despues('Protección de datos personalesAviso', ['Respaldos',
    'respaldo:crear diario: base de datos y vouchers comprimidos, 14 copias y una copia por correo',
    'Permite recuperar los datos ante una falla o un error humano (RNF-05).'])

# ----------------------------------------------------------------- Tabla 50: objetivos
T('4 actores y 15 reglas de negocio.', '4 actores y 19 reglas de negocio (RB-16 a RB-19 se agregaron con el uso del sistema).')
T('20 RF y 8 RNF con prioridad;', '28 RF y 8 RNF con prioridad;')
T('Capítulo V: 15 controladores, 7 servicios, 11 tablas migradas', 'Capítulo V: 18 controladores, 12 servicios, 11 tablas del negocio migradas')
T('Capítulo VI: 24 pruebas automatizadas, 23 casos funcionales y la matriz de trazabilidad del Anexo D.',
  'Capítulo VI: 93 pruebas automatizadas (510 aserciones), 32 casos funcionales y la matriz de trazabilidad del Anexo D.')

# ----------------------------------------------------------------- Tabla 53: requisitos mínimos
T('Rutas, 15 controladores delgados, 7 servicios,', 'Rutas, 18 controladores delgados, 12 servicios,')
T('23 casos funcionales y 24 pruebas Unit/Feature superadas.', '32 casos funcionales y 93 pruebas Unit/Feature superadas (510 aserciones).')
celda('versión v1.0 y README con instrucciones.', 'github.com/ANaandroid/SisMatricula, etiquetas v1.0 a v1.4 y README con instrucciones.')

# ----------------------------------------------------------------- 7.1 demostración
T('. La Tabla 48 sigue el bloque de 6 minuto', '. Desde la versión 1.4 el sistema publicado tiene datos reales, por lo que la demostración se repite en la instalación local con DemoSeeder. La Tabla 48 sigue el bloque de 6 minuto')

# ----------------------------------------------------------------- 7.6 limitaciones
T('por eso solo se le envían datos académicos, nunca DNI, correo ni teléfono.',
  'por eso solo se le envían datos académicos, nunca DNI, correo ni teléfono, y desde la versión 1.4 el estudiante debe dar su consentimiento antes de usarlo.')
insertar_despues('La exportación a Excel es un formato general', [
    P(VINETA, run('La inscripción del banco de datos personales de estudiantes ante la Autoridad Nacional de Protección de Datos Personales es un trámite de la institución y aún está pendiente.')),
    P(VINETA, run('La concurrencia (dos usuarios procesando el mismo pago) se probó con bloqueos de fila en SQLite; falta una prueba de carga real en MySQL.')),
])

# ----------------------------------------------------------------- 8.1 conclusiones
T('el uso del sistema publicado agregó después 3 reglas (RB-16 a RB-18) y 8 requerimientos (RF-21 a RF-28).',
  'el uso del sistema publicado agregó después 4 reglas (RB-16 a RB-19) y 8 requerimientos (RF-21 a RF-28).')
T('Las 51 pruebas automatizadas y los 32 casos funcionales', 'Las 93 pruebas automatizadas y los 32 casos funcionales')
insertar_despues('La revisión externa del sistema publicado', [P(CUERPO, run('Séptima.', 'b'), run(
    ' La auditoría externa de la versión 1.3 dejó el sistema listo para el uso real: se corrigieron la lógica del ciclo académico '
    '(RB-03 y RB-19), la concurrencia de pagos y confirmaciones, la auditoría de notas y usuarios y el cumplimiento de la Ley N.° 29733. '
    'Con la versión 1.4 el sistema pasó de la demostración a producción, con respaldos diarios y sin las cuentas de demostración.'))])

# ----------------------------------------------------------------- 8.2 lecciones
insertar_despues('Conviene versionar con Git desde el primer día', [P(VINETA, run(
    'Una revisión externa antes del uso real encuentra problemas que las pruebas propias no ven, como la concurrencia, la protección de datos personales y la operación diaria (respaldos y registros).'))])

# ----------------------------------------------------------------- 8.3 recomendaciones
reescribir('Cambiar las contraseñas de las cuentas demo', run('Antes del uso real se ejecutó php artisan sistema:produccion, que respalda la base, borra los datos de demostración y crea la cuenta del Administrador; mantener DEMO_PERMITIDA=false en producción.'))
reescribir('Programar copias de seguridad de la base de datos', run('Mantener las tareas programadas respaldo:crear (diaria) y privacidad:purgar-vouchers (mensual), y probar la restauración de un respaldo cada período.'))
insertar_despues(' antes de cada actualización del sistema en el hosting', [P(VINETA, run(
    'Inscribir el banco de datos personales de estudiantes ante la Autoridad Nacional de Protección de Datos Personales y revisar cada año el aviso de privacidad.'))])

# ----------------------------------------------------------------- Referencias (orden alfabético)
insertar_despues('ColorlibHQ. (2026)', [P(REFER, run('Congreso de la República del Perú. (2011). '),
    run('Ley N.° 29733, Ley de Protección de Datos Personales', 'i'), run('. Diario Oficial El Peruano.'))])
insertar_despues('Laravel. (2026)', [P(REFER, run('Ministerio de Justicia y Derechos Humanos. (2024). '),
    run('Decreto Supremo N.° 016-2024-JUS, que aprueba el Reglamento de la Ley N.° 29733, Ley de Protección de Datos Personales', 'i'),
    run('. Diario Oficial El Peruano.'))])

# ----------------------------------------------------------------- Anexo A
T('. Las contraseñas demo están en el README.',
  '. Las contraseñas demo están en el README. En producción, DemoSeeder se niega a ejecutarse salvo que DEMO_PERMITIDA=true.')
celda('solo para la demostración, php artisan db:seed --class=DemoSeeder --force', 'php artisan migrate --force --seed y, para el uso real, php artisan sistema:produccion --correo=CORREO_DEL_ADMINISTRADOR --confirmar (crea el Administrador sin datos de demostración). Sin SSH se ejecutan con una tarea cron de un solo uso.')

# ----------------------------------------------------------------- Anexo B: manual de usuario
insertar_despues('Para salir, abrir el men', [paso(4, run('Para cambiar entre modo claro, oscuro o automático, pulsar el ícono del sol o de la luna en la barra superior; la elección queda guardada en ese navegador.'))])
T('>Consultar dudas en <', '>Aceptar el aviso de privacidad y consultar dudas en <')
# B.3 Tesorería: después del paso 4
insertar_despues(' por período y concepto, y exportarlo a PDF', [paso(5, run('Si rechazó un pago por error, abrir el pago y pulsar '), run('Reabrir', 'b'), run(' mientras el N.° de operación no se haya usado en otro voucher.'))])
insertar_despues('el titular y la imagen del QR', [
    paso(7, run('Para cerrar un período, pulsar '), run('Cerrar', 'b'), run(' en Períodos académicos, revisar la vista previa de quiénes pasan de ciclo y quiénes egresan, y confirmar (RB-19). Un período cerrado no se vuelve a activar.')),
    paso(8, run('Reabrir una matrícula anulada por error desde su detalle; la acción queda en la auditoría.')),
])

# ----------------------------------------------------------------- Anexo C y E
T('y la versión 1.2 la columna matricula_detalles.pendiente_pago (RB-18).',
  'y la versión 1.2 la columna matricula_detalles.pendiente_pago (RB-18). La versión 1.4 agregó matriculas.montos (montos fijados al registrar la matrícula, RB-12) y users.asistente_consentido_at (consentimiento para el asistente, Ley N.° 29733).')
T('Etiqueta v1.2 en la rama main (v1.0 + actualizaciones 1, 2 y 3).', 'Etiqueta v1.4 en la rama main (v1.0 + actualizaciones 1 a 7).')

open(RUTA, 'w', encoding='utf8').write(x)
print('OK')
