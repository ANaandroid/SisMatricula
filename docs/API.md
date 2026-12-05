# API v1 del Sistema de Matrículas — integración con el Sistema Académico

Requerimientos: **RF-29** (catálogos y matriculados) y **RF-30** (actas de notas).
El Sistema de Matrículas es el **dueño** de programas, cursos, períodos, estudiantes y matrículas. El Sistema Académico los **importa** y devuelve las **notas finales** en actas.

## Autenticación

- Token **Laravel Sanctum** de un *cliente de API* (un sistema, no una persona). La sesión web no sirve para la API.
- Crear el token en el servidor de Matrícula (se muestra **una sola vez**):
  ```
  php artisan integracion:token "Sistema Académico"
  ```
  Si se ejecuta por cron, el token queda en el log: cópielo al `.env` del Sistema Académico (`MATRICULA_API_TOKEN`) y **borre esa línea del log**.
- **Cada token vence** a los 90 días (`API_TOKEN_DIAS`, o `--dias=N` entre 1 y 365). Ver los vigentes y su vencimiento:
  ```
  php artisan integracion:token "Sistema Académico" --listar
  ```
- **Rotación** (antes de que venza o si se filtró), sin cortar el servicio:
  1. `php artisan integracion:token "Sistema Académico"`: crea uno nuevo; el anterior sigue valiendo.
  2. En el Sistema Académico: el token nuevo en `MATRICULA_API_TOKEN` del `.env` y `php artisan optimize`.
  3. Probar: botón «Sincronizar» del Académico (o `php artisan academico:sincronizar`).
  4. `php artisan integracion:token "Sistema Académico" --revocar-anteriores`: queda solo el más reciente.
- Revocar todos los tokens y desactivar el cliente (emergencia):
  ```
  php artisan integracion:token "Sistema Académico" --revocar
  ```
- **Lista de IP permitidas:** la API solo responde a `API_IPS_PERMITIDAS` (IP o rangos CIDR separados por comas; en el hosting `127.0.0.1,::1,94.72.119.223`). Se usa la IP real de la conexión, **nunca** `X-Forwarded-For`. Desde otra IP responde 403 antes de mirar el token.
- Cabeceras de cada petición: `Authorization: Bearer <token>` y `Accept: application/json`.
- Habilidades del token: `catalogos:leer` (rutas GET) y `actas:enviar` (POST de actas).
- Límites: 120 peticiones por minuto, y 30 actas por minuto.
- Solo por HTTPS en producción. Cada acta recibida queda en la auditoría (`recibir_acta`).

| Código | Significado |
|---|---|
| 200 / 201 | Correcto / acta registrada |
| 401 | Falta el token o no es válido |
| 401 | (también) el token venció o fue revocado |
| 403 | IP no permitida, el token no tiene la habilidad, o el cliente está desactivado |
| 404 | El período no existe |
| 409 | El código del acta ya se usó con otras notas o por otro cliente, o un acta posterior ya corrigió la nota (`errores` por DNI) |
| 422 | Datos inválidos o regla de negocio (detalle en `message`, `errors` o `errores`) |
| 429 | Demasiadas peticiones |

## Catálogos (`catalogos:leer`)

### `GET /api/v1/programas`
```json
{"data": [{"id": 1, "nombre": "Arquitectura de Plataformas y Servicios de TI", "duracion_ciclos": 6, "activo": true}]}
```

### `GET /api/v1/cursos?programa_id=1&ciclo=3`
Unidades didácticas. Los dos filtros son opcionales.
```json
{"data": [{"id": 13, "programa_id": 1, "nombre": "Base de datos II", "ciclo": 3, "creditos": 4, "horas": 5, "activo": true}]}
```

### `GET /api/v1/periodos`
```json
{"data": [{"id": 3, "nombre": "2026-2", "fecha_inicio": "2026-08-17", "fecha_fin": "2026-12-18", "estado": "activo"}]}
```

### `GET /api/v1/periodos/{id}/matriculados?curso_id=13&page=1`
Estudiantes con **matrícula confirmada** y el curso activo (no incluye cursos de repitencia por pagar). Se devuelven 500 por página.
Por la Ley N.° 29733 solo se envían los datos que necesita el docente: **sin correo ni teléfono**.
```json
{
  "data": [{
    "curso_id": 13, "tipo": "regular", "ciclo_matricula": 3,
    "estudiante": {"id": 1, "dni": "70000001", "nombres": "Ana Lucía", "apellidos": "Quispe Mamani",
                   "programa_id": 1, "ciclo_actual": 3, "estado": "activo"}
  }],
  "meta": {"periodo": "2026-2", "pagina": 1, "ultima_pagina": 1, "total": 1}
}
```

## Actas de notas (`actas:enviar`)

### `POST /api/v1/actas`
```json
{
  "codigo": "ACTA-2026-2-13-A",
  "periodo_id": 3,
  "curso_id": 13,
  "tipo": "regular",
  "notas": [{"dni": "70000001", "nota": 15}, {"dni": "70000004", "nota": 11}]
}
```
- `codigo`: único, de 6 a 40 caracteres, con mayúsculas, números y guiones.
- `tipo`: `regular`, `recuperacion` o `rectificatoria`.
- `nota`: de 0 a 20 (escala vigesimal; aprobado con 13 o más, RB-13).
- Hasta 300 filas, sin DNI repetidos.

**Reglas:**
1. **Todo o nada:** si un DNI no existe, no es del programa del curso, no tiene matrícula confirmada en el período o no lleva ese curso, **no se registra ninguna nota**. La respuesta 422 trae `errores: [{dni, motivo}]`.
2. **Período cerrado:** no recibe actas (422).
3. **Idempotente:** reenviar la misma acta (mismo código y mismas notas, en cualquier orden) responde **200** con `repetida: true` y no registra nada de nuevo. Sirve para reintentar si se cortó la conexión.
4. **El mismo código con otras notas** se rechaza con **409**. Para corregir una nota se envía un **acta rectificatoria con código nuevo**: la corrección queda en la auditoría. El código de un acta es de quien la envió: otro cliente con el mismo código recibe 409.
5. **Precedencia:** regular < recuperación < rectificatoria, por estudiante, curso y período. Un acta de menor precedencia que llega después (p. ej. una regular que estaba en cola de reintentos) **no pisa** la nota que ya vino en una recuperación o rectificatoria: el acta entera se rechaza con **409** y `errores: [{dni, motivo}]`. Dos actas del mismo tipo sí se reemplazan (una segunda rectificatoria corrige a la primera). El Sistema Académico además envía las actas de cada curso en el orden en que se emiten.
6. Cada nota pasa por `NotaService::registrar()`, así que se aplican las mismas reglas que al registro manual: aprobado/desaprobado (RB-13), retiro con 5 desaprobados pendientes (RB-11), ficha de notas y repitencia.

Respuesta **201**:
```json
{
  "message": "Acta registrada.",
  "data": {
    "codigo": "ACTA-2026-2-13-A", "recibida_en": "2026-12-15T10:20:00-05:00", "repetida": false,
    "notas": [{"dni": "70000001", "nota": 15, "estado": "aprobado", "estudiante_estado": "activo"}]
  }
}
```

## En la interfaz del Sistema de Matrículas

- **Ficha del estudiante (Secretaría):** las notas que llegaron por acta muestran un ícono con su código.
- **Cerrar período (Administrador):** avisa de los cursos con estudiantes matriculados que todavía no tienen nota, por ejemplo porque falta enviar el acta. Solo es un aviso: no impide cerrar.
