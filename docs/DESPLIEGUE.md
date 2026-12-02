# Despliegue en hosting (Webuzo) — subdominio

Guía para publicar el sistema en un subdominio, por ejemplo `https://matriculas.navussync.com`, en un hosting con el panel **Webuzo**. No hace falta tener Composer ni npm en el servidor: el paquete de despliegue ya trae la carpeta `vendor/`.

> Las rutas usan la cuenta `USUARIO` del hosting (en Webuzo aparece en la ruta `/home/USUARIO/public_html`). Reemplázala por la tuya.

## 1. Requisitos del hosting

| Elemento | Valor |
|----------|-------|
| PHP | 8.2, 8.3 u 8.4 (recomendado **8.3**) |
| Extensiones PHP | `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `dom`, `zip` (opcional: `gd`) |
| Base de datos | MySQL 8 o MariaDB 10.4+ |
| SSL | Let's Encrypt desde **SSL** en Webuzo, con **Forzar HTTPS = ON** (RNF-06) |

## 2. Generar el paquete (en la PC de desarrollo)

```bash
composer install --no-dev --optimize-autoloader
zip -r sismatricula-deploy.zip . -x ".env" ".git/*" "tests/*" "node_modules/*" "storage/logs/*.log" ".phpunit.result.cache"
composer install   # vuelve a instalar las dependencias de desarrollo para seguir probando
```

## 3. Subir los archivos

1. En **Administrador de archivos** (o por **FTP**) crea la carpeta `/home/USUARIO/sismatricula`.
   - Lo ideal es que esté **fuera** de `public_html`.
   - Si Webuzo solo permite carpetas dentro de `public_html`, usa `/home/USUARIO/public_html/sismatricula`. El archivo `.htaccess` de la raíz del proyecto impide leer `.env`, `vendor/` o `storage/` desde el dominio principal.
2. Sube `sismatricula-deploy.zip` a esa carpeta y **extráelo** ahí.
3. Da permisos de escritura (775) a `storage/` y a `bootstrap/cache/` (y a sus subcarpetas).

## 4. Crear el subdominio

1. **Dominio → Subdominios → Agregar**: subdominio `matriculas`, dominio `navussync.com`.
2. **Raíz del documento**: la carpeta `public` del proyecto, por ejemplo `/home/USUARIO/sismatricula/public`. Es igual a cómo apunta `nery.navussync.com` a `.../indicador_1/public`.
3. **Configuración → MultiPHP Manager**: elige **PHP 8.3** para `matriculas.navussync.com` y pulsa **Aplicar**.
4. **Configuración → Extensión PHP**: comprueba que las extensiones de la tabla anterior estén activas.
5. **SSL**: emite el certificado para el subdominio y activa **Forzar HTTPS**.

## 5. Crear la base de datos

En **Base de datos → Administrar bases de datos**:

1. Crea la base (por ejemplo `USUARIO_matriculas`) con cotejamiento `utf8mb4_unicode_ci`.
2. Crea un usuario con una contraseña segura y dale **todos los privilegios** sobre esa base.

## 6. Configurar `.env` en el servidor

Crea el archivo `/home/USUARIO/sismatricula/.env` (con el Administrador de archivos) a partir de `.env.example`, con estos valores:

```dotenv
APP_NAME="Matriculas IESTP-ESPINAR"
APP_ENV=production
APP_KEY=            # pega aquí la clave generada (ver abajo)
APP_DEBUG=false
APP_URL=https://matriculas.navussync.com
APP_LOCALE=es
APP_FALLBACK_LOCALE=es

LOG_LEVEL=error
LOG_STACK=daily          # un archivo por día…
LOG_DAILY_DAYS=14        # …y se borran solos los de más de 14 días

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=USUARIO_matriculas
DB_USERNAME=USUARIO_matriculas
DB_PASSWORD=        # la contraseña del usuario de la base de datos

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=smtp         # y MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS
APP_TIMEZONE=America/Lima

# Montos iniciales: después el Administrador los cambia en «Datos de pago» (se guardan en la BD).
MONTO_FICHA_NOTAS=1.00
MONTO_MATRICULA=100.00
MONTO_REPITENCIA_POR_CREDITO=10.00

# Asistente virtual (opcional). Sin clave, el asistente se muestra como no disponible.
GEMINI_API_KEY=
GEMINI_MODELOS=gemini-3.5-flash-lite,gemini-3.1-flash-lite,gemini-flash-lite-latest,gemini-3.5-flash
ASISTENTE_LIMITE_DIARIO=10      # por estudiante
ASISTENTE_LIMITE_GLOBAL=60      # todo el instituto (por debajo del cupo gratuito)

# Respaldos (ver «Respaldos automáticos») y privacidad
RESPALDO_CORREO=                # correo FUERA del hosting que recibe la copia diaria
CONSERVAR_VOUCHERS_ANIOS=5
FICHA_HMAC_KEY=                 # opcional; ver «Rotar APP_KEY»

# Correos en segundo plano (opcional; requiere el cron de la cola)
CORREO_EN_COLA=false

# Solo para un sistema de DEMOSTRACIÓN: permite cargar las cuentas demo (contraseña pública).
DEMO_PERMITIDA=false
```

La clave `APP_KEY` se genera en la PC de desarrollo con:

```bash
php artisan key:generate --show
```

> El `.env` **nunca** se sube al repositorio.

## 7. Crear las tablas y los datos

### Opción A — con Terminal o SSH (si Webuzo lo ofrece)

```bash
cd ~/sismatricula
php artisan migrate --force --seed              # tablas + 5 programas y 180 cursos
php artisan db:seed --class=DemoSeeder --force  # SOLO demostración: requiere DEMO_PERMITIDA=true
php artisan optimize                            # cachés de configuración, rutas, eventos y vistas
```

### Opción B — sin SSH, con una tarea cron de un solo uso

1. **Utilidades del servidor → Cron Jobs**: crea una tarea que se ejecute cada minuto con este comando (la ruta de PHP puede variar; en Webuzo suele ser `/usr/local/apps/php83/bin/php`):

   ```bash
   cd /home/USUARIO/sismatricula && [ ! -f storage/logs/instalacion.ok ] && ( /usr/local/apps/php83/bin/php artisan migrate --force --seed && /usr/local/apps/php83/bin/php artisan optimize ; touch storage/logs/instalacion.ok ) >> storage/logs/instalacion.log 2>&1
   ```

   El archivo `.ok` hace que el comando se ejecute **una sola vez** aunque el cron corra cada minuto.
2. Espera 1 o 2 minutos, revisa `storage/logs/instalacion.log` y **elimina la tarea cron**.
3. Datos de demostración: **solo** si el sistema es una demo, pon `DEMO_PERMITIDA=true` en `.env` y repite el paso con `artisan db:seed --class=DemoSeeder --force` (otro archivo `.ok`). Las cuentas demo tienen una contraseña pública: nunca en un sistema con estudiantes reales.

## 8. Comprobación

- Abre `https://matriculas.navussync.com`: debe mostrar la pantalla de inicio de sesión con candado HTTPS.
- Ingresa con una cuenta de demostración y recorre el flujo: matrícula → pago → Tesorería → Secretaría → ficha PDF.
- `https://navussync.com/sismatricula/.env` (si el proyecto quedó dentro de `public_html`) debe devolver error 403 o 404, **nunca** el contenido.

## 9. Actualizar a una versión nueva (con vuelta atrás)

1. Respaldo: `php artisan respaldo:crear` (o phpMyAdmin → Exportar).
2. En el Administrador de archivos, **copia** la carpeta `sismatricula` como `sismatricula-vX.Y` (la versión que está en línea). Si algo falla, basta con renombrar las carpetas para volver atrás.
3. Sube el zip de la actualización a `sismatricula`, extráelo sobrescribiendo y borra el zip.
4. Cron de un solo uso (plantilla):

   ```bash
   cd /home/USUARIO/sismatricula && [ ! -f storage/logs/actualizacion-N.ok ] && ( /usr/local/apps/php83/bin/php artisan migrate --force && /usr/local/apps/php83/bin/php artisan optimize:clear && /usr/local/apps/php83/bin/php artisan optimize ; touch storage/logs/actualizacion-N.ok ) >> storage/logs/actualizacion-N.log 2>&1
   ```

5. Revisa el log, **borra el cron** y prueba en línea.

Nunca se modifica la base de datos a mano con SQL: el sistema tiene acciones auditadas para reabrir matrículas anuladas y pagos rechazados.

## 10. Tareas programadas permanentes

| Frecuencia | Comando | Para qué |
|---|---|---|
| Diario 03:00 | `php artisan respaldo:crear >> storage/logs/respaldos.log 2>&1` | Respaldo de BD y vouchers |
| Cada minuto (solo con `CORREO_EN_COLA=true`) | `php artisan queue:work --stop-when-empty --tries=3 --max-time=50 >> storage/logs/cola.log 2>&1` | Envía los correos en segundo plano |
| Mensual (día 1, 04:00) | `php artisan privacidad:purgar-vouchers >> storage/logs/privacidad.log 2>&1` | Borra vouchers vencidos (Ley 29733) |

Cada comando va precedido de `cd /home/USUARIO/sismatricula && /usr/local/apps/php83/bin/php artisan …`.

## 11. Monitoreo

- Registra `https://matriculas.navussync.com/up` en un monitor gratuito (UptimeRobot, Better Stack): avisa por correo si el sistema deja de responder.
- Revisa de vez en cuando `storage/logs/laravel-AAAA-MM-DD.log` y `storage/logs/respaldos.log`.

## 12. Pasar de la demostración a producción real

1. `.env`: `DEMO_PERMITIDA=false` y `APP_DEBUG=false`.
2. Cron de un solo uso (respalda primero; borra estudiantes, matrículas, pagos, notas, vouchers, períodos, auditoría y **todos** los usuarios; conserva programas, cursos y datos de pago; crea el Administrador real):

   ```bash
   cd /home/USUARIO/sismatricula && [ ! -f storage/logs/produccion.ok ] && ( /usr/local/apps/php83/bin/php artisan sistema:produccion --correo=CORREO_DEL_ADMIN --nombre="Administrador del sistema" --confirmar ; touch storage/logs/produccion.ok ) >> storage/logs/produccion.log 2>&1
   ```

3. Al Administrador le llega un correo «Restablecer contraseña» para crear **su propia** contraseña (vence en 60 minutos; después puede usar «¿Olvidaste tu contraseña?»). La contraseña no aparece en ningún log.
4. El Administrador crea el período académico, los usuarios de Secretaría y Tesorería, revisa los montos en «Datos de pago» y Secretaría registra a los estudiantes con sus notas anteriores (los de ciclo 2 en adelante son regulares).
- Cambia la contraseña de la base de datos, la `GEMINI_API_KEY` y la contraseña del correo.
- Para el asistente, usa un plan de Gemini de pago (las consultas del plan gratuito pueden usarse para entrenar modelos de Google) y verifica la inscripción del banco de datos ante la Autoridad Nacional de Protección de Datos Personales.

## Rotar APP_KEY

El código de verificación de las fichas usa `FICHA_HMAC_KEY` y, si está vacía, `APP_KEY`. Antes de rotar `APP_KEY`, copia su valor actual en `FICHA_HMAC_KEY`: así las fichas ya impresas siguen siendo válidas.

## Respaldos automáticos

`php artisan respaldo:crear` genera en `storage/app/respaldos/`:

- `bd-AAAAMMDD-HHMMSS.sql.gz`: toda la base de datos (sin sesiones ni caché). El volcado se hace en PHP, sin depender de `mysqldump`.
- `archivos-AAAAMMDD-HHMMSS.zip`: vouchers y QR (`storage/app/private`).

Conserva las últimas `RESPALDO_CONSERVAR` copias de cada tipo (14 por defecto). Si `RESPALDO_CORREO` tiene un correo, envía ahí la copia de la base de datos (hasta `RESPALDO_CORREO_MAX_MB`), así queda una copia fuera del servidor.

**Cron diario (Webuzo → Cron Jobs, por ejemplo a las 03:00):**

```
0 3 * * * cd /home/USUARIO/sismatricula && /usr/local/apps/php83/bin/php artisan respaldo:crear >> storage/logs/respaldos.log 2>&1
```

**Restaurar la base de datos:** phpMyAdmin → la base de datos → **Importar** → elegir el `.sql.gz` → Continuar. El archivo borra y vuelve a crear cada tabla.

**Restaurar los vouchers:** extraer `archivos-….zip` dentro de `storage/app/private/`.

Una vez al mes, descargar también el último `archivos-….zip` a un lugar seguro: por su tamaño, no se envía por correo.
