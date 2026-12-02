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
- Revocar todos los tokens y desactivar el cliente:
  ```
  php artisan integracion:token "Sistema Académico" --revocar
  ```
- Cabeceras de cada petición: `Authorization: Bearer <token>` y `Accept: application/json`.
- Habilidades del token: `catalogos:leer` (rutas GET) y `actas:enviar` (POST de actas).
- Límites: 120 peticiones por minuto, y 30 actas por minuto.
- Solo por HTTPS en producción. Cada acta recibida queda en la auditoría (`recibir_acta`).

| Código | Significado |
|---|---|
| 200 / 201 | Correcto / acta registrada |
| 401 | Falta el token o no es válido |
| 403 | El token no tiene la habilidad, o el cliente está desactivado |
| 404 | El período no existe |
| 409 | El código del acta ya se usó con otras notas |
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
4. **El mismo código con otras notas** se rechaza con **409**. Para corregir una nota se envía un **acta rectificatoria con código nuevo**: la última nota recibida reemplaza a la anterior y la corrección queda en la auditoría.
5. Cada nota pasa por `NotaService::registrar()`, así que se aplican las mismas reglas que al registro manual: aprobado/desaprobado (RB-13), retiro con 5 desaprobados pendientes (RB-11), ficha de notas y repitencia.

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
