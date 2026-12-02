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
MAIL_MAILER=log

MONTO_FICHA_NOTAS=1.00
MONTO_MATRICULA=100.00
MONTO_REPITENCIA_POR_CREDITO=10.00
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
php artisan migrate --force --seed              # 11 tablas + 5 programas y 180 cursos
php artisan db:seed --class=DemoSeeder --force  # SOLO para la demostración (datos ficticios)
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Opción B — sin SSH, con una tarea cron de un solo uso

1. **Utilidades del servidor → Cron Jobs**: crea una tarea que se ejecute cada minuto con este comando (la ruta de PHP puede variar; en Webuzo suele ser `/usr/local/apps/php83/bin/php`):

   ```bash
   cd /home/USUARIO/sismatricula && /usr/local/apps/php83/bin/php artisan migrate --force --seed >> storage/logs/instalacion.log 2>&1
   ```

2. Espera 1 o 2 minutos, revisa `storage/logs/instalacion.log` y **elimina la tarea cron**.
3. Para cargar los datos de demostración, repite el paso con `artisan db:seed --class=DemoSeeder --force` y vuelve a eliminar la tarea.

## 8. Comprobación

- Abre `https://matriculas.navussync.com`: debe mostrar la pantalla de inicio de sesión con candado HTTPS.
- Ingresa con una cuenta de demostración y recorre el flujo: matrícula → pago → Tesorería → Secretaría → ficha PDF.
- `https://navussync.com/sismatricula/.env` (si el proyecto quedó dentro de `public_html`) debe devolver error 403 o 404, **nunca** el contenido.

## 9. Después de la sustentación

- Cambia las contraseñas de las cuentas demo o vuelve a crear la base sin `DemoSeeder`.
- Para actualizar el código: sube los archivos nuevos y ejecuta `php artisan migrate --force` y `php artisan optimize:clear`.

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
