# Sistema de Gestión de Matrículas · IESTP-ESPINAR

Proyecto Final Integrador de la UD **Arquitectura y Programación Web**. Es un sistema web para hacer la matrícula académica en línea: matrícula en bloque, cursos de repitencia, pago con voucher, verificación por Tesorería, confirmación por Secretaría Académica y ficha de matrícula en PDF.

**Integrantes:** Huamanquispe Apaza Melissa · Suni Merma Roly Joseph — **Docente:** Quirita Llasa Juan Carlos — IESTP «Espinar», noviembre de 2026.

**Tecnologías:** Laravel 12 · PHP 8.2+ · MySQL 8 o MariaDB 10.4+ · Blade · AdminLTE 4 (`jeroennoten/laravel-adminlte`) · `barryvdh/laravel-dompdf`. No usa npm ni Vite.

## Requisitos

- PHP 8.2 o superior con `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` y `zip`
- Composer 2
- MySQL 8 o MariaDB 10.4+ (por ejemplo el de XAMPP)
- Conexión a Internet desde el navegador, porque Bootstrap JS, Bootstrap Icons y OverlayScrollbars se cargan por CDN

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
php artisan migrate --seed    # 11 tablas del negocio + catálogos y datos demo (solo APP_ENV=local)
php artisan serve             # http://127.0.0.1:8000
```

## Cuentas de demostración

Solo existen con `APP_ENV=local`. Todos los datos son ficticios.

| Rol | Correo | Contraseña |
|-----|--------|------------|
| Administrador | admin@iestp.test | Demo_2026! |
| Secretaría Académica | secretaria@iestp.test | Demo_2026! |
| Tesorería | tesoreria@iestp.test | Demo_2026! |
| Estudiante regular (2 desaprobados) | estudiante@iestp.test | Demo_2026! |
| Estudiante ingresante | ingresante@iestp.test | Demo_2026! |
| Estudiante retirado (5 desaprobados) | retirado@iestp.test | Demo_2026! |

Cambia estas contraseñas, o no ejecutes `DemoSeeder`, fuera del entorno local.

## Parámetros del negocio

Los montos los fija el sistema (RB-12) y están en `config/matriculas.php`. Se pueden cambiar en `.env`:

```
MONTO_FICHA_NOTAS=1.00
MONTO_MATRICULA=100.00
MONTO_REPITENCIA_POR_CREDITO=10.00   # costo de un curso de repitencia = créditos × este monto (0 = no se cobra)
```

## Pruebas

```bash
php artisan test     # 24 pruebas Unit/Feature sobre SQLite en memoria
```

## Estructura principal

| Carpeta | Contenido |
|---------|-----------|
| `app/Enums` | Roles y estados del dominio |
| `app/Services` | Reglas de negocio: MatriculaService, PagoService, NotaService, FichaNotasService, PeriodoService, ReporteService, AuditoriaService |
| `app/Http/Controllers` | Controladores delgados por módulo |
| `app/Http/Requests` | Validación en servidor (Form Requests) |
| `app/Http/Middleware` | `RoleMiddleware` (`role:`) y `EnsureUserIsActive` (`activo`) |
| `app/Policies` | Autorización por recurso: matrícula, pago y estudiante |
| `database/migrations` | Esquema reproducible de 11 tablas |
| `database/seeders` | Programas y plan de estudios; datos de demostración |
| `resources/views` | Vistas Blade sobre `adminlte::page` y plantillas PDF |
| `tests` | Pruebas Unit (reglas) y Feature (flujos HTTP) |

## Producción

- `APP_ENV=production`, `APP_DEBUG=false` y `SESSION_SECURE_COOKIE=true`; HTTPS obligatorio.
- `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force --seed` y luego `php artisan config:cache`, `route:cache` y `view:cache`. Los vouchers se guardan en almacenamiento privado, así que no hace falta `storage:link`.
- El *document root* debe apuntar a `public/`. Nunca subas el archivo `.env` al repositorio.
- Paso a paso para un hosting con panel Webuzo (subdominio, base de datos, `.env`, migraciones sin SSH): [docs/DESPLIEGUE.md](docs/DESPLIEGUE.md).
