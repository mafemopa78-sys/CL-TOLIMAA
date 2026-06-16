# Guía de despliegue — Carga y Logística Tolima

App **Laravel 13** → requiere **PHP ≥ 8.3** + **MySQL**.

---

## ⚠️ Por qué daba error 500 (y cómo evitarlo)

Subir el código a un host **no** lo pone en marcha solo. El 500 casi siempre es una de estas:

1. **PHP < 8.3** en el host → fatal de Composer (`requires PHP >= 8.3`). ← causa más común.
2. **No se compilaron los assets** (`npm run build`) → *"Vite manifest not found"*.
3. **Falta `APP_KEY`** → `php artisan key:generate`.
4. **No se corrieron las migraciones** → no existen las tablas.
5. **Credenciales de BD incorrectas** en las variables de entorno.

> El `nixpacks.toml` ya corrige (1), (2) y (4) automáticamente en el build/arranque.

**Para ver el error real** (no la pantalla genérica): revisa `storage/logs/laravel.log`
o pon temporalmente `APP_DEBUG=true` en las variables de entorno.

---

## Opción A — Railway (recomendado, lo más simple)

Railway lee el `nixpacks.toml` y construye todo solo.

1. Crea cuenta en https://railway.app y un **New Project**.
2. Sube el código: **Deploy from GitHub repo** (si lo subiste a GitHub) o con la CLI:
   ```bash
   npm i -g @railway/cli
   railway login
   railway init
   railway up
   ```
3. En el proyecto: **+ New → Database → MySQL** (Railway crea la BD y sus variables).
4. En el servicio de la app, pestaña **Variables**, agrega:
   ```
   APP_NAME=Carga y Logistica Tolima
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:GENERA_UNO   (ver abajo)
   APP_URL=https://TU-APP.up.railway.app

   DB_CONNECTION=mysql
   DB_HOST=${{MySQL.MYSQLHOST}}
   DB_PORT=${{MySQL.MYSQLPORT}}
   DB_DATABASE=${{MySQL.MYSQLDATABASE}}
   DB_USERNAME=${{MySQL.MYSQLUSER}}
   DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   ```
5. Redeploy. El arranque corre `migrate --force` automáticamente (crea las tablas).
6. **Datos de demo (una sola vez)**: abre la consola del servicio en Railway y corre:
   ```bash
   php artisan db:seed --force
   ```
   (Crea ciudades, clientes y las 2 guías de seguimiento de ejemplo.)
7. Genera el dominio público en **Settings → Networking → Generate Domain**.

### Generar el APP_KEY
En tu máquina (con el PHP 8.3 que instalamos):
```bash
C:\php83\php.exe artisan key:generate --show
```
Copia el valor `base64:...` y pégalo en la variable `APP_KEY` de Railway.

---

## Opción B — Hosting compartido (cPanel / Hostinger, etc.)

Si el cliente ya tiene un hosting tradicional:

1. En el panel, **selecciona PHP 8.3** (esto suele arreglar el 500 de una vez).
2. Sube el proyecto (Git o FTP) **fuera** de `public_html`, y apunta el dominio
   a la carpeta `public/` (document root = `.../public`).
3. Por SSH (o Terminal del panel):
   ```bash
   composer install --no-dev --optimize-autoloader
   npm install && npm run build      # o sube tu carpeta public/build ya compilada
   cp .env.example .env
   php artisan key:generate
   # edita .env con los datos de la BD MySQL creada en cPanel
   php artisan migrate --seed --force
   php artisan config:cache && php artisan view:cache
   ```
4. Permisos de escritura en `storage/` y `bootstrap/cache/`.

> Si no hay SSH, compila `public/build` localmente y súbelo por FTP (quítalo del `.gitignore` solo para ese caso, o súbelo manualmente).

---

## Checklist final
- [ ] PHP 8.3+ activo
- [ ] `composer install` ejecutado
- [ ] Assets compilados (`public/build` existe)
- [ ] `.env` / variables con `APP_KEY` y datos de BD correctos
- [ ] `php artisan migrate` (y `db:seed` la primera vez)
- [ ] `APP_DEBUG=false` en producción
