# Registro de auditoría — Sistema de Gestión de Matrículas IESTP-ESPINAR

> Registro de los cambios, despliegues, verificaciones y decisiones del proyecto, de la versión 1.0 a la 1.4.
> Elaborado el 2026-12-02 a partir del historial de Git (`sistema-matriculas/`), `plan-mejoras.md`, `contexto-proyecto.md` y los registros de trabajo.
> **No contiene contraseñas, claves de API ni otros secretos.** Los valores sensibles se guardan solo en el `.env` del servidor.

---

## 1. Identificación

| Campo | Valor |
|---|---|
| Sistema | Sistema web de gestión de matrículas académicas del IESTP-ESPINAR |
| Tecnología | Laravel 12, PHP 8.3, MySQL 8, AdminLTE 4, laravel-dompdf, PHPUnit 11.5 |
| URL en producción | https://matriculas.navussync.com |
| Hosting | Webuzo (sin terminal: los comandos se ejecutan con cron de un solo uso) |
| Ruta del proyecto en el servidor | `/home/sep03navu0126d/sismatricula` (raíz web: `public/`) |
| Base de datos | `sep03navu0126d_matriculas` |
| Repositorio | `github.com/ANaandroid/SisMatricula` (privado desde 2026-12-01) |
| Integrantes | Huamanquispe Apaza Melissa · Suni Merma Roly Joseph |
| Docente | Ing. Quirita Llasa Juan Carlos |
| Versión en línea | **v1.4** (tag `v1.4` → commit `b42fd24`), desde el 2026-12-02 |
| Estado | **Producción real** (ya no es una demostración) |

---

## 2. Versiones

| Versión | Tag → commit | Fecha | Contenido principal | Pruebas automatizadas |
|---|---|---|---|---|
| 1.0 | `v1.0` → `9a2cfd7` | 2026-11-19 (publicada el 2026-11-22) | Sistema base: 6 módulos, 4 roles, matrícula en bloque, pagos con voucher, ficha PDF, reportes | — |
| 1.1 | sin tag (hasta `2728dcd`) | 2026-11-23 / 24 | RF-21 a RF-28, RB-16 a RB-18: revisar y modificar matrícula, datos de pago con QR, ficha con QR de verificación, correos, asistente Gemini, contraseña, repitencia agregada, exportación a Excel | 44 → 51 |
| 1.2 | `v1.2` → `6a823e3` | 2026-11-25 | «Corregir comprobante» (RB-16) e identidad visual del IESTP (rediseño de la interfaz) | 52 |
| 1.3 | `v1.3` → `b6362f0` | 2026-12-01 | Seguridad, concurrencia (bloqueo de filas), rendimiento, formato con Pint, CVE de Symfony parchadas | 62 |
| 1.4 | `v1.4` → `b42fd24` | 2026-12-02 | Respaldos, RB-03/RB-19, todos los hallazgos de la auditoría externa, Ley 29733, paso a producción, modo oscuro | 93 (510 aserciones) |

---

## 3. Historial de commits

| Commit | Fecha | Descripción |
|---|---|---|
| `9a2cfd7` | 2026-11-19 09:43 | Versión 1.0 |
| `3fa24eb` | 2026-11-23 22:16 | Revisar matrícula antes de crearla, modificar cursos y retirar pago (RB-16, RF-21) |
| `59731b5` | 2026-11-23 22:18 | Datos de pago configurables y bloqueo de N.° de operación duplicado (RF-22, RB-17) |
| `fc46232` | 2026-11-23 22:42 | Ficha PDF con firma y QR de verificación; zona horaria America/Lima (RF-23) |
| `568429e` | 2026-11-23 22:51 | Avisos por correo al estudiante (RF-24) |
| `8fca031` | 2026-11-23 23:13 | Asistente virtual con Google Gemini (RF-25) |
| `995bfc3` | 2026-11-23 23:28 | Gemini: modelo de respaldo adicional |
| `3b158ac` | 2026-11-23 23:34 | Cambiar y recuperar contraseña (RF-26) |
| `d0eec2c` | 2026-11-24 22:22 | Agregar repitencia a matrícula pagada o confirmada (RF-27, RB-18) |
| `ea77c76` | 2026-11-24 22:36 | Correcciones del informe de pruebas (filtros, cabeceras de seguridad, páginas de error, etc.) |
| `db9576f` | 2026-11-24 22:40 | Prueba de humo: cada rol abre todas sus pantallas |
| `2728dcd` | 2026-11-24 22:45 | Exportar matriculados a Excel (RF-28) |
| `8154645` | 2026-11-24 23:19 | «Retirar pago» pasa a «Corregir comprobante» (RB-16) |
| `6a823e3` | 2026-11-25 08:39 | Identidad visual del IESTP y mejoras de UX |
| `8c5b358` | 2026-12-01 17:40 | Seguridad, concurrencia y rendimiento (v1.3) |
| `6bfac59` | 2026-12-01 17:41 | Formato con Laravel Pint (sin cambios de lógica) |
| `b6362f0` | 2026-12-01 17:45 | Correcciones de la revisión de código: bloqueos en MySQL y casos borde |
| `2114473` | 2026-12-01 20:30 | Respaldos automáticos de la base de datos y los vouchers |
| `aa1014b` | 2026-12-01 22:11 | Ingresante por ciclo (RB-03) y avance de ciclo al cerrar el período (RB-19) |
| `9f9d710` | 2026-12-01 22:20 | Auditoría externa, bloque 1: seguridad y administración |
| `c59452a` | 2026-12-01 22:21 | Auditoría externa, bloque 2: reglas de negocio |
| `2ba8031` | 2026-12-01 22:23 | Auditoría externa, bloque 3: montos configurables y fijados por matrícula |
| `8ca144f` | 2026-12-01 22:26 | Auditoría externa, bloque 4: Ley 29733 y límites de Gemini |
| `c31e1f9` | 2026-12-01 22:30 | Auditoría externa, bloque 5: rendimiento, CSP, accesibilidad y documentación |
| `f3b9e14` | 2026-12-01 22:34 | Correcciones de la revisión de código de los bloques 1 a 5 |
| `2949f9e` | 2026-12-01 22:49 | Paso a producción real: comando `sistema:produccion` |
| `b42fd24` | 2026-12-02 10:16 | Modo oscuro: selector Claro/Oscuro/Automático |

Estado de GitHub al 2026-12-02: `main` = `origin/main` = `b42fd24`; tags `v1.0`, `v1.2`, `v1.3` y `v1.4` publicados.

---

## 4. Despliegues en producción

Procedimiento estándar de cada actualización:
1. Respaldo de la base de datos en phpMyAdmin.
2. Subida del zip en el Administrador de archivos y extracción sobrescribiendo. Se verifica que **no** aparezca `.htaccess` en la raíz del proyecto (solo `.htaccess.bak`: el original causaba un bucle de redirecciones, AH00124).
3. Revisión del `.env` del servidor.
4. Cron de un solo uso: un archivo `storage/logs/<nombre>.ok` impide que se repita. Después se lee el log y se borra el cron.

| Paquete | Base | Subido | Migraciones / comandos | Verificación |
|---|---|---|---|---|
| `sismatricula-deploy.zip` (v1.0) | — | 2026-11-22 | instalación inicial | Login, HTTPS, `.env` da 403, flujo completo |
| `actualizacion-1.zip` | v1.0 | 2026-11-24 | `configuraciones`; correo de prueba | Datos de pago, asistente, recuperar contraseña, QR, repitencia |
| `actualizacion-2.zip` | act. 1 | 2026-11-24 (noche) | `pendiente_pago` | Confirmado por el usuario: todas las pruebas en línea OK |
| `actualizacion-3.zip` | `2728dcd` | 2026-12-01 | sin migraciones (`optimize:clear`) | Confirmado OK por el usuario → tag `v1.2` |
| `actualizacion-4.zip` | act. 3 | 2026-12-01 | `add_indices_rendimiento`; `optimize` | Confirmado OK por el usuario → tag `v1.3` |
| `actualizacion-7.zip` (incluye act. 5 y 6) | v1.3 | 2026-12-02 | 000014 `matriculas.montos`, 000015 `users.asistente_consentido_at`; `optimize`; `sistema:produccion` | Revisión en línea confirmada por el usuario el 2026-12-02 → tag `v1.4` |

Cron combinado de la act. 7 (log `storage/logs/produccion-v14.log`): `optimize:clear` → `migrate --force` → `optimize` → `sistema:produccion --correo=iestpespinar@navussync.com --confirmar`.

`.env` del servidor para la v1.4: `APP_ENV=production`, `APP_DEBUG=false`, `DEMO_PERMITIDA=false`, `ASISTENTE_LIMITE_DIARIO=10`, `ASISTENTE_LIMITE_GLOBAL=60`, `CONSERVAR_VOUCHERS_ANIOS=5`, `CORREO_EN_COLA=false`.

---

## 5. Auditoría externa (2026-12-01) y resolución

Una revisión independiente del sistema publicado dio estas notas (sobre 10): seguridad 6, lógica 5, rendimiento 7, calidad 7, pruebas 6, operación 3, UX 6, documentación/Ley 29733 3. Todos los hallazgos se resolvieron en la v1.4, salvo los que dependen de la institución (sección 9).

| ID | Hallazgo | Resolución |
|---|---|---|
| C1 | Cuentas demo con contraseña pública | DemoSeeder bloqueado en producción; datos demo borrados con `sistema:produccion` |
| A1 | Ingresante decidido por historial | RB-03: ingresante = ciclo 1 (decisión del usuario) |
| A2 | El ciclo no avanzaba | RB-19: avance de ciclo o egreso al cerrar el período, con vista previa |
| A3 | Una matrícula anulada bloqueaba al estudiante | El Administrador puede reabrirla, con motivo y auditoría |
| A4 | Sin auditoría de notas ni usuarios | Auditoría de notas, usuarios, estudiantes y catálogos, con aviso al estudiante y cierre de sesiones |
| A5 | Ley N.° 29733 | Aviso `/privacidad`, consentimiento del asistente, minimización de datos, purga de vouchers a 5 años |
| A6 | Sin respaldos | `respaldo:crear` diario: base de datos y vouchers, con rotación de 14 copias |
| M1 | Condición del estudiante sin revalidar | Se revalida al confirmar la matrícula |
| M2 | Un pago rechazado por error no se podía corregir | Tesorería puede reabrirlo con motivo |
| M3 | Límite de intentos solo por IP | 5 intentos fallidos por cuenta + IP |
| M4 | Cupo de Gemini sin control global | Límite global de 60 y 10 por estudiante al día |
| M5 | Pruebas solo en SQLite | `phpunit.mysql.xml` |
| M6 | Documentación de despliegue y logs | Documentación actualizada, logs diarios |
| M7 | Recursos externos (CDN) | CSP y recursos servidos localmente |
| M8 | El Administrador podía quitarse el rol | Bloqueado; sin alta de estudiantes desde Usuarios |
| M9 | Reportes sin paginar | Reportes paginados y PDF por período |
| B1–B7 | Mejoras menores | Correo en cola opcional, montos editables y fijados por matrícula, enums en vistas, voucher en el navegador, `FICHA_HMAC_KEY`, un período cerrado no se reactiva |

---

## 6. Paso a producción real (2026-12-02)

- **Decisión del usuario:** borrar todos los datos de prueba y conservar solo los catálogos (programas, cursos y datos de pago). El asistente se mantiene, con consentimiento. El Administrador real es `iestpespinar@navussync.com`.
- **Comando** `php artisan sistema:produccion --correo=… --confirmar` (commit `2949f9e`):
  1. Respaldo previo de la base de datos y de los archivos. Si falla, no borra nada.
  2. En una transacción vacía `auditoria`, `pagos`, `matricula_detalles`, `matriculas`, `fichas_notas`, `notas`, `estudiantes`, `periodos`, `sessions`, `password_reset_tokens` y `users`.
  3. Borra los vouchers de prueba. El QR de pago se conserva.
  4. Crea el Administrador con una contraseña aleatoria que nadie conoce y le envía por correo un enlace para crear la suya.
  5. Registra la acción `pasar_a_produccion` en la auditoría.
- Probado en MySQL local y restaurado antes de subirlo.

---

## 7. Actividades del 2026-12-02 (cierre de la v1.4)

| Hora aprox. | Actividad | Evidencia |
|---|---|---|
| 10:16 | Commit del modo oscuro `b42fd24`; zip act. 7 regenerado (104 archivos) | Git, `despliegue/` |
| 10:27 | Informe v1.4 (texto actualizado) | `Informe_…_v1.4_APA.docx/.pdf` |
| Mañana | Verificación previa a la subida: los 104 archivos del zip son idénticos al código del repositorio (0 diferencias); los únicos cambios sin empaquetar son pruebas y archivos de desarrollo; suite local de **93 pruebas, 510 aserciones: todas superadas** | Comparación archivo por archivo y `php artisan test` |
| Mañana | Instrucciones de subida entregadas al usuario (respaldo, zip, `.env`, cron, revisión) | Sección 4 |
| Mañana | El usuario subió la act. 7 y **confirmó la revisión en línea** | Confirmación del usuario |
| Mañana | Tag anotado `v1.4` sobre `b42fd24`; push de `main` y del tag a GitHub | `git ls-remote`: `v1.4^{}` = `b42fd24` |
| 11:20–11:35 | Diapositivas de sustentación actualizadas a la v1.4 (22 láminas) | Artifact `claude.ai/artifact/CXTwmAFs7PFUgDbUW5QssD`, versión `1796229499-1954` |
| 11:38 | Nota del orador de la demo en vivo según la decisión del usuario | Ídem |
| 11:40–11:46 | Informe v1.4: Figuras 19 a 36 reemplazadas por capturas de la interfaz v1.4; índices recalculados (121 págs.) | `scripts-informe/figuras_v14.py`, `paginas.py` |

**Origen de las capturas nuevas:** se tomaron de una **base SQLite temporal y local** con los datos demo del `DemoSeeder` (`APP_ENV=local`, servidor en `127.0.0.1:8077`). No se accedió al servidor de producción ni a la base real. Los DNI y nombres que aparecen son ficticios. El servidor local se detuvo al terminar.

**Diapositivas, cambios:** cifras según el informe v1.4 (19 RB, 93 pruebas / 510 aserciones en 18 archivos, 18 controladores / 12 servicios, PHP 8.3); capturas nuevas de flujo, resultado y modo oscuro; láminas nuevas «Versiones 1.3 y 1.4» y «Modo oscuro»; seguridad, limitaciones (inscripción del banco de datos pendiente) y conclusiones actualizadas.

---

## 8. Entregables y huellas SHA-256

Calculadas el 2026-12-02. Sirven para comprobar que un archivo no cambió después de este registro.

| Archivo | SHA-256 |
|---|---|
| `despliegue/sismatricula-deploy.zip` | `3e898bfcb87706f5321adf3c3ba74e0438a3f5b7ad941f0b71b2ac78b5fbb2c1` |
| `despliegue/sismatricula-actualizacion-1.zip` | `cf39dcc5bbcd244a6dd9c26f3af99d9abf3ab2fad3e758166923405e1fe8829e` |
| `despliegue/sismatricula-actualizacion-2.zip` | `89ac3876f91ef9e2233dbe6b080e5e9921e4790d6a2fa5205312076e0b47bb93` |
| `despliegue/sismatricula-actualizacion-3.zip` | `6d2c08482e96df4573664fc389918136967dda36caf7f0acfcc9cb7b3d1b0ace` |
| `despliegue/sismatricula-actualizacion-4.zip` | `41ccb8e68497e2eb0f6bfadde7933fbbc157a79ccdb519c4c00c21f56850f1fb` |
| `despliegue/sismatricula-actualizacion-5.zip` | `aa0903954bc50dce26e030af116e527af646c22d0700e903928ef074f46f9dee` |
| `despliegue/sismatricula-actualizacion-7.zip` | `e3960693fa1ebb6c77988bbbf41d198bfc8ddc5a82b6a87c1ea575a3e454fb70` |
| `Informe_Tecnico_Matriculas_IESTP_Espinar_v1.2_APA.docx` | `f1dee42b0ed06c3b0699ecbbee4cf9aaeaffba87edc1cfa433e39172a97b5892` |
| `Informe_Tecnico_Matriculas_IESTP_Espinar_v1.2_APA.pdf` | `1ebf0b183a749d640db17f4df3008227beabd9dd3a9f0672ad877b760f41be31` |
| `Informe_Tecnico_Matriculas_IESTP_Espinar_v1.4_APA.docx` | `00229a50ddd0ec359526693fb5e0e68a65f38b40979e31311f348adedfaeefa3` |
| `Informe_Tecnico_Matriculas_IESTP_Espinar_v1.4_APA.pdf` | `774103219b3a2103c85ff409863c8f86874392e228d188cca2096f7233ae90c7` |
| `scripts-informe/editar_informe.py` | `85bdf9327e2aeb8550bd965dfb3dd9c1455a15506d03cb0d99851af7dbe3d9d6` |
| `scripts-informe/paginas.py` | `cfadd5a198e8fb1f7b01b599069c2eb280693b2f9a483e7fc35a515c37df43e7` |
| `scripts-informe/figuras_v14.py` | `3750be3a5046fc581cde4807b6509c4b98b0bdc5d9b5b35e70269c207a671dd8` |

El zip de la act. 6 se eliminó porque su contenido quedó dentro de la act. 7. El código de cada versión se puede reconstruir desde su tag en GitHub.

---

## 9. Decisiones registradas del usuario

| Fecha | Decisión |
|---|---|
| 2026-11-23 | Asistente con Google Gemini (no Claude); Yape como medio de pago; correos al correo personal del alumno desde `iestpespinar@navussync.com`; firma de la ficha a nombre de «Secretaría Académica» |
| 2026-11-24 | Repitencia agregada a matrícula pagada pagando solo la repitencia (RF-27/RB-18) |
| 2026-11-25 | Rediseño completo de la interfaz; carátula del informe con escudo del IESTP y logo APSTI |
| 2026-12-01 | Repositorio de GitHub privado; ingresante = ciclo 1 (RB-03); avance de ciclo al cerrar el período con vista previa (RB-19) |
| 2026-12-02 | Aplicar toda la auditoría externa; pasar a **producción real** borrando todo menos los catálogos; Administrador real `iestpespinar@navussync.com` |
| 2026-12-02 | Demo en vivo de la sustentación **solo con la cuenta del Administrador**: crear usuarios de Secretaría y Tesorería y registrar estudiantes, y mostrar el modo oscuro |

---

## 10. Pendientes y riesgos abiertos

| # | Pendiente | Responsable |
|---|---|---|
| 1 | **Confirmar la rotación de las claves** que se compartieron en conversaciones de trabajo: contraseña de MySQL, contraseña del correo y `GEMINI_API_KEY` | Usuario / administrador del hosting |
| 2 | Confirmar que se **borró el cron de un solo uso** `produccion-v14` | Usuario |
| 3 | Inscribir el banco de datos personales de estudiantes ante la Autoridad Nacional de Protección de Datos Personales (Ley 29733) | Institución |
| 4 | Prueba de concurrencia real y prueba de carga. Desde el 2026-12-05 las suites completas pasan también en MariaDB 11.8 (§14), pero sin concurrencia | Equipo |
| 5 | Los usuarios y estudiantes creados en la demo en vivo quedan en la base real: desactivarlos o borrarlos si eran de prueba | Usuario |
| 6 | Plan de pago de Gemini si el cupo gratuito no basta | Institución |
| 7 | Formato oficial REGISTRA del MINEDU para la exportación (no confirmado) | Institución |
| 8 | **Subir la actualización 8 de Matrícula** (API v1 + Fase 7: precedencia de actas, IP permitidas y tokens que vencen) con `API_IPS_PERMITIDAS` y `API_TOKEN_DIAS` en el `.env`, y crear el tag `v1.5` | Usuario |
| 9 | **Desplegar el Sistema Académico** en `academico.navussync.com` con el token de Matrícula (`sistema-academico/docs/DESPLIEGUE.md`, `plan-mejoras.md` §20) y crear el tag `v1.0` de SisAcademico | Usuario |
| 10 | Prueba de punta a punta **en línea** (sincronizar, cerrar un acta y verla llegar a Matrícula). En local ya se probó en MariaDB (§14) | Usuario / equipo |
| 11 | **Rotar el token de la API antes de que venza** (90 días) con el procedimiento de `docs/API.md` | Administrador |
| 12 | Prueba de restauración del respaldo del Académico (`respaldo:probar`) al instalar y una vez al mes | Administrador |
| 13 | Para después del despliegue (recomendado por el profesional): monitor externo de `/up` y de los certificados, healthchecks de los cron, `LOG_LEVEL=warning`, revisión semanal de la auditoría. A futuro, cuenta separada o VPS si Matrícula se vuelve crítica | Equipo |

---

## 11. Documentos relacionados

- `plan-mejoras.md`: bitácora detallada por actualización (§0 a §19).
- `contexto-proyecto.md`: contexto y requerimientos del proyecto.
- `ESTRUCTURA_PROYECTO.md`: estructura del código.
- `sistema-matriculas/README.md` y `sistema-matriculas/docs/`: instalación y despliegue.
- Informe técnico v1.4 (APA), Capítulos V a VII y Anexos: evidencias, pruebas y trazabilidad.

---

## 12. Actividades del 2026-12-02 (noche): integración y Sistema Académico

| # | Actividad | Resultado / evidencia |
|---|---|---|
| 1 | **Fase 0 — API v1 en SisMatricula** (RF-29 catálogos y matriculados, RF-30 actas de notas) con Laravel Sanctum, clientes de API con habilidades, actas todo-o-nada e idempotentes, aviso de cursos sin notas al cerrar período | Commit `1ee5029` (en GitHub). 105 pruebas / 570 aserciones. `docs/API.md`. Probado con `curl` sobre la BD demo |
| 2 | Paquete de la actualización 8 para el servidor (incluye `vendor/` por Sanctum) | `despliegue/sismatricula-actualizacion-8.zip`, SHA-256 `6e4a9c6bb764346180b46940437580f1ee630a50e6963611af0704af1d257dc1`. **Aún no subido al servidor**; pasos en `plan-mejoras.md` §19 |
| 3 | **Fase 1 — Sistema Académico** (proyecto nuevo `sistema-academico/`): login, roles admin / jefe académico / docente, registro de docentes con enlace para crear contraseña, usuarios, auditoría, comando `academico:admin` | Commit `1d0ebf4`. 21 pruebas |
| 4 | **Fase 2 — Integración**: réplicas con `ref_id`/`origen`, cliente de la API, sincronización diaria y manual (idempotente, transaccional, con historial), pantallas de datos académicos (solo lectura lo importado) y matrícula local | Commits `4cb25c1`, `c0fe1d6`, `0da7c3c`. 40 pruebas. Prueba real contra la API de Matrícula en local: 5 programas, 3 períodos, 180 cursos, 8 matriculados; 2.ª pasada sin cambios |
| 5 | Subida a GitHub | `SisMatricula` (push `1ee5029`) y repo nuevo **privado** `ANaandroid/SisAcademico` |

Decisiones del usuario: sistema aparte integrado por API; Matrícula es el dueño de estudiantes, cursos, períodos y matrículas; alcance extra con registro de evaluación, asistencia, recuperación y actas, sílabo y horarios; registrar cada tarea al terminarla.

Seguimiento detallado por tarea: `sistema-academico/docs/TAREAS_SISTEMA_ACADEMICO.md` (bitácora).

---

## 13. Sistema Académico: Fases 3 a 6 (2026-12-02)

| # | Actividad | Resultado / evidencia |
|---|---|---|
| 1 | **Fase 3** — asignación de cursos a docentes (RA-07 sin cruces, carga máxima; RA-08 período y docentes activos), horarios semanales, sílabos en PDF con revisión del jefe, panel «Avance» | Commits `e8c266b`, `2779d16`, `4228c93`, `fd16082`. 58 pruebas |
| 2 | **Fase 4** — docente: «Mis cursos» (RA-05), evaluaciones con pesos que suman 100 % (RA-02), grilla de notas por lotes, asistencia con DPI por más del 30 % de faltas (RA-03), cálculo con redondeo ≥ 0,5 (RA-01) y registro auxiliar PDF | Commits `1a130b3`, `ca6f868`, `c154365`, `9df219f`, `4850f0d`. 78 pruebas |
| 3 | **Fase 5** — cierre de notas → acta PDF → aprobación u observación del jefe → envío a Matrícula (idempotente, reintento cada 15 min); recuperación 10–12 (RA-04); acta rectificatoria solo del jefe con motivo; documentación del token | Commits `5fe0a43`, `52893e2`, `bac7e1b`, `3f3f629`. 91 pruebas. **Prueba de punta a punta en local contra la API real de Matrícula**: actas regular, de recuperación y rectificatoria enviadas; reenvío → «repetida»; mismo código con otra nota → 409; las notas llegaron a Matrícula con su código de acta |
| 4 | **Fase 6** — reportes (consolidado de notas, carga docente, asistencia por curso) en pantalla, PDF y CSV protegido contra inyección de fórmulas; guía de despliegue Webuzo; paquete de despliegue | Commits `4305021` (reportes) y `f5f8a18` (despliegue). **95 pruebas / 673 aserciones**, Pint sin cambios. Prueba de humo del paquete en modo producción (migraciones, `academico:admin`, `/login` y `/up` 200) |
| 5 | Paquete del Sistema Académico | `despliegue/sisacademico-deploy.zip` (28 MB), SHA-256 `0da06ec13173c042c4d29e4e7fe9b52cb33ca2759b7619dcee5e259483c59269` (regenerado tras el análisis de despliegue). **Aún no subido** |

Análisis previo al despliegue (`sistema-academico/docs/ANALISIS_DESPLIEGUE.md`, commit `3da4a0c`). Se encontraron y corrigieron dos fallos que habrían impedido el arranque en el hosting:
- dependencias que exigían PHP 8.4.1, cuando el hosting tiene 8.3: ahora `config.platform.php` es 8.2.0 y las 95 pruebas pasan en PHP 8.3.37;
- un `.htaccess` en la raíz que causaba un bucle AH00124: se eliminó.

Además, la tarea programada pasó a dos cron directos y se agregó el script `verificar-servidor.php` para la verificación previa.

Controles de seguridad del Académico: roles con middleware y políticas (el docente solo ve sus cursos), `throttle` en acciones sensibles, cabeceras de seguridad, auditoría de cada cambio de notas, actas, reportes y descargas, token de la API solo en `.env`, seeder demo bloqueado en producción, proyecto fuera de `public_html` con la raíz web en `public/`, base de datos y usuario de BD propios, sesiones separadas de Matrícula.

## 14. Fase 7: endurecimiento antes del despliegue (2026-12-05)

Un profesional revisó el plan de despliegue el 2026-12-03 y aprobó la arquitectura, pero pidió corregir 9 puntos antes de subir nada. Todos se verificaron en el código y eran ciertos. El usuario confirmó los cambios el 2026-12-05.

| # | Corrección | Commits / evidencia |
|---|---|---|
| 7.1 | **Orden de actas.** Matrícula aplica la precedencia regular < recuperación < rectificatoria por estudiante, curso y período: un acta de menor precedencia que llega tarde se rechaza entera (409) y ya no pisa una nota corregida. El Académico no emite actas nuevas con una anterior sin enviar y las envía en orden | Matrícula `43899fd`, Académico `585c729` |
| 7.2 | El código de un acta pertenece al cliente que la envió: otro cliente con el mismo código recibe 409 | Matrícula `43899fd` |
| 7.3 | **API:** solo IP de `API_IPS_PERMITIDAS` (con `REMOTE_ADDR`, nunca `X-Forwarded-For`); tokens que vencen (90 días) con `--listar` y `--revocar-anteriores` para rotarlos sin cortar el servicio | Matrícula `dceee02`. **Corrección `3b3aafb`:** al probar con un servidor real (7.8) se vio que, sin token, una IP ajena recibía 401 en vez de 403, porque Laravel adelanta `Authenticate` por prioridad. Ahora el filtro de IP va primero |
| 7.4 | Respaldo diario del Académico (SQL comprimido + sílabos), copia por correo, aviso si falla y **prueba de restauración** en otra base (`respaldo:probar`) | Académico `1b70bfe` |
| 7.5 | Reintentos de envío con espera creciente (15 min → 6 h), máximo 12 intentos, candado global y aviso por correo al jefe y al administrador | Académico `9a96bab` |
| 7.6 | La paginación falla con un mensaje en lugar de cortar en silencio; el padrón del curso se actualiza antes de cerrar las notas; sincronización cada 6 h durante la matrícula | Académico `23317ce` |
| 7.7 | Cron de un solo uso seguros: `&&`, candado con `mkdir`, `migrate --pretend` antes de migrar y `--isolated` solo en actualizaciones (comprobado que falla en la primera instalación) | Académico `8210f24` (guías) |
| 7.8 | Verificación del servidor por URL pública y por 127.0.0.1 (`CURLOPT_RESOLVE`). **Prueba de punta a punta en MariaDB 11.8** con las bases `staging_*`: suites completas en SQLite y MariaDB, sincronización, cierre, aprobación, envío, reenvío idempotente, rectificatoria, regular tardía → 409, respaldo y restauración, reintento con Matrícula apagada, IP no permitida → 403 con un token válido | Académico `3cdbf89`, `f36a2bb`; Matrícula `29790c2`. Script `sistema-academico/scripts/prueba-punta-a-punta.php` |
| 7.9 | Paquetes regenerados y este registro. Al simular la actualización en modo producción se encontró que `migrate --pretend` necesita `--force` (sin él, el cron se cancela); se corrigieron las guías | Ver §14.1; Académico `ad8c6aa` |

Pruebas al cierre de la Fase 7: **Matrícula 111 y Académico 112**, en SQLite y en MariaDB. Pint sin cambios.

### 14.1 Paquetes de la Fase 7 (2026-12-05, **desplegados en producción el mismo día**)

| Paquete | Contenido | SHA-256 |
|---|---|---|
| `despliegue/sismatricula-actualizacion-8.zip` (27,6 MB) | 34 archivos cambiados desde v1.4 (`b42fd24`) hasta `74dfb44`, sin `tests/`, más `vendor/` sin dependencias de desarrollo (Sanctum) | `5d07aa3d13a4cc0a9e5e3ed2a9b7936641fa0acb36e4fe24b2a1b8de4f1d5ce0` |
| `despliegue/sisacademico-deploy.zip` (29,1 MB) | Académico en `ad8c6aa`, sin `tests/`, `.env`, bases locales ni el script de punta a punta | `8fb1b0f9ad29751a8b351217fbb92ff00d19855f68bbe9b78037c23fbae597d5` |
| `despliegue/verificar-servidor.php` | Verificación previa del hosting | `935beb22fe49775e8b47a422b3f89cdba5f345010c36f8a203d9c26ef6343a79` |

Comprobaciones de los paquetes, en MariaDB 11.8 y en modo producción, siguiendo las guías al pie de la letra:
- **Actualización 8:** se instaló la v1.4, se extrajo el zip encima y se usaron los cron de la guía. «Revisar» muestra solo el SQL de las migraciones `000016` y `000017`, sin `drop`, y no cambia nada; «aplicar» migra y optimiza; el cron no se repite. Después: `/login` y `/up` 200, API sin token → 401, desde otra IP → 403, `/.env` → 404, token creado por cron (vence en 90 días) → 200. Sin errores en el log.
- **Académico:** primera instalación con el cron de la guía. 16 migraciones, administrador creado; `/login` y `/up` 200; `/.env` y el log → 404; `respaldo:crear` y `respaldo:probar` → «Restauración comprobada».
- Las dos dependencias exigen PHP ≥ 8.2 (`platform_check.php`), compatible con el PHP 8.3 del hosting. No se pudo repetir la prueba en un contenedor PHP 8.3 porque Docker no estaba disponible; el `composer.lock` de Matrícula no cambió desde la act. 8 original.

Quedan para después, según lo acordado: respaldos cifrados fuera del hosting con retención 7/4/12, y staging en el hosting si el plan lo permite.

