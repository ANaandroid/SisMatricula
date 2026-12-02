# Sistema de Gestión de Matrículas · IESTP-ESPINAR

Proyecto Final Integrador de la UD **Arquitectura y Programación Web**. Es un sistema web para hacer la matrícula académica en línea: matrícula en bloque, cursos de repitencia, pago con voucher, verificación por Tesorería, confirmación por Secretaría Académica y ficha de matrícula en PDF.

**Integrantes:** Huamanquispe Apaza Melissa · Suni Merma Roly Joseph — **Docente:** Quirita Llasa Juan Carlos — IESTP «Espinar», noviembre de 2026.

**Tecnologías:** Laravel 12 · PHP 8.2+ · MySQL 8 o MariaDB 10.4+ · Blade · AdminLTE 4 (`jeroennoten/laravel-adminlte`) · `barryvdh/laravel-dompdf` · `chillerlan/php-qrcode` · Google Gemini (asistente, opcional). Bootstrap, Bootstrap Icons, OverlayScrollbars y la fuente están publicados en `public/vendor` (sin CDN).

## Requisitos

- PHP 8.2 o superior con `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` y `zip`
- Composer 2
- MySQL 8 o MariaDB 10.4+ (por ejemplo el de XAMPP)

## Instalación local

```bash
composer install
cp .env.example .env          # en Windows: copy .env.example .env
php artisan key:generate
```

Crea la base de datos:

```sql
CREATE DATABASE bd_matriculas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Configura en `.env` las variables `DB_HOST`, `DB_PORT`, `DB_DATABASE=bd_matriculas`, `DB_USERNAME` y `DB_PASSWORD`. El MySQL de XAMPP suele usar el puerto 3306 o el 3307. Luego ejecuta:

```bash
php artisan migrate --seed    # 12 tablas del negocio + catálogos y datos demo (solo APP_ENV=local)
php artisan serve             # http://127.0.0.1:8000
```

## Cuentas de demostración

Se cargan con `APP_ENV=local`; en producción el `DemoSeeder` se niega a correr salvo `DEMO_PERMITIDA=true` (solo para una demostración). Todos los datos son ficticios.

| Rol | Correo | Contraseña |
|-----|--------|------------|
| Administrador | admin@iestp.test | Demo_2026! |
| Secretaría Académica | secretaria@iestp.test | Demo_2026! |
| Tesorería | tesoreria@iestp.test | Demo_2026! |
| Estudiante regular (2 desaprobados) | estudiante@iestp.test | Demo_2026! |
| Estudiante ingresante | ingresante@iestp.test | Demo_2026! |
| Estudiante retirado (5 desaprobados) | retirado@iestp.test | Demo_2026! |

**Estas contraseñas son públicas.** En un sistema con estudiantes reales, desactiva estas cuentas (ver `docs/DESPLIEGUE.md` §12).

## Parámetros del negocio

Los montos los fija el sistema (RB-12). El Administrador los cambia en **Datos de pago** (se guardan en la base de datos y cada matrícula conserva los montos con que se registró). Los valores iniciales salen de `.env`:

```
MONTO_FICHA_NOTAS=1.00
MONTO_MATRICULA=100.00
MONTO_REPITENCIA_POR_CREDITO=10.00   # costo de un curso de repitencia = créditos × este monto (0 = no se cobra)
```

## Pruebas

```bash
php artisan test                          # 85 pruebas Unit/Feature sobre SQLite en memoria
php artisan test -c phpunit.mysql.xml     # la misma suite sobre MySQL (bloqueos, cotejamiento, cache_locks)
```

Para la suite en MySQL crea antes la base de pruebas (como root):

```sql
CREATE DATABASE bd_matriculas_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL ON bd_matriculas_test.* TO 'matriculas'@'localhost';
```

## Tareas de mantenimiento

```bash
php artisan respaldo:crear              # respaldo de BD (.sql.gz) y vouchers (.zip) en storage/app/respaldos
php artisan privacidad:purgar-vouchers  # borra vouchers de períodos cerrados hace más de 5 años (Ley 29733)
php artisan correo:prueba correo@x.com  # prueba del SMTP
```

## Estructura principal

| Carpeta | Contenido |
|---------|-----------|
| `app/Enums` | Roles y estados del dominio |
| `app/Services` | Reglas de negocio: MatriculaService, PagoService, NotaService, PeriodoService (cierre y avance de ciclo), FichaNotasService, FichaMatriculaService (PDF y QR), ReporteService, AuditoriaService, NotificacionService, AsistenteService, RespaldoService, SesionService |
| `app/Http/Controllers` | Controladores delgados por módulo |
| `app/Http/Requests` | Validación en servidor (Form Requests) |
| `app/Http/Middleware` | `RoleMiddleware` (`role:`), `EnsureUserIsActive` (`activo`) y `SecurityHeaders` (CSP, HSTS…) |
| `app/Policies` | Autorización por recurso: matrícula, pago, estudiante y ficha de notas |
| `database/migrations` | Esquema reproducible de 12 tablas del negocio |
| `database/seeders` | Programas y plan de estudios; datos de demostración |
| `resources/views` | Vistas Blade sobre `adminlte::page` y plantillas PDF |
| `tests` | Pruebas Unit (reglas) y Feature (flujos HTTP) |

## Producción

- `APP_ENV=production` y `APP_DEBUG=false` (la cookie de sesión pasa a ser solo HTTPS); HTTPS obligatorio.
- `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force --seed` y luego `php artisan optimize`.
- Aviso de privacidad (Ley 29733) en `/privacidad`; el asistente pide consentimiento antes de enviar datos a Gemini. Los vouchers se guardan en almacenamiento privado, así que no hace falta `storage:link`.
- El *document root* debe apuntar a `public/`. Nunca subas el archivo `.env` al repositorio.
- Paso a paso para un hosting con panel Webuzo (subdominio, base de datos, `.env`, migraciones sin SSH): [docs/DESPLIEGUE.md](docs/DESPLIEGUE.md).
