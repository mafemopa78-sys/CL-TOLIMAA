# Cómo revisar el proyecto localmente

## ¿Por qué no se ven los datos ni los estilos al abrirlo en VS Code?

Abrir la carpeta en VS Code **no ejecuta** la aplicación. Laravel necesita un
servidor PHP + una base de datos. Los dos síntomas tienen causa clara:

| Síntoma | Causa | Solución |
|---|---|---|
| **No se ven los datos** (dashboard en 0, sin guías ni clientes) | La base de datos local está **vacía**. Los datos viven en la BD (en la nube de Railway o donde se haya sembrado), no en el código. | `php artisan migrate --seed` contra tu MySQL local |
| **No se ven "las cosas puestas"** (sale sin diseño) | No se compilaron los **assets de Vite** ni existen los del panel | `npm install && npm run build` |
| **"No le está dejando" / error 500** | Falta **PHP ≥ 8.3** (es Laravel 13), o no se corrió `composer install`, o falta `APP_KEY` | Ver pasos abajo |

> Regla de oro: el código es solo la "máquina"; los datos son aparte. Por eso clonar
> el repo nunca trae datos: hay que **sembrar** la BD (`--seed`) o **conectarse** a una
> BD que ya los tenga.

---

## Opción 1 — Revisar sin instalar nada (lo más fácil)

La app ya está desplegada con todos los datos:

**https://app-production-0dc3.up.railway.app**  ·  login: `test@example.com` / `password`

Para una simple revisión, esto es suficiente y no requiere montar nada.

---

## Opción 2 — Ejecutarlo localmente (con tu propia BD)

Requisitos: **PHP ≥ 8.3**, **Composer**, **Node 18+** y **MySQL**.
En Windows lo más simple es **Laravel Herd** (trae PHP 8.3+ listo) + XAMPP solo para MySQL.

```bash
composer install
npm install
npm run build              # ← sin esto, sale SIN estilos
copy .env.example .env     # (cp en Mac/Linux)
php artisan key:generate
# Edita .env: DB_DATABASE=logistica, DB_USERNAME=root, DB_PASSWORD=...
php artisan migrate --seed # ← sin esto, sale SIN datos
php artisan serve
```

Abre http://127.0.0.1:8000

---

## Opción 3 — Ejecutarlo local PERO con los datos reales de Railway

Útil para revisar exactamente lo que ve el cliente, sin sembrar nada. En el `.env`
local apunta la BD al **proxy público** de la base de Railway (Variables del
servicio MySQL → `MYSQL_PUBLIC_URL`):

```
DB_CONNECTION=mysql
DB_HOST=<host>.proxy.rlwy.net     # del MYSQL_PUBLIC_URL
DB_PORT=<puerto>                  # del MYSQL_PUBLIC_URL
DB_DATABASE=railway
DB_USERNAME=root
DB_PASSWORD=<password del proxy>
```
Luego: `npm run build` (una vez) y `php artisan serve`. Verás los datos en la nube.

> Nota: esto expone las credenciales de la BD en tu `.env` local; úsalo solo para revisión.

---

## Nota para ESTA máquina (la de desarrollo)

Aquí el entorno **ya quedó montado** (PHP 8.3 en `C:\php83`, MySQL de XAMPP y la BD
`logistica` ya sembrada con datos + assets compilados). Para revisar localmente solo
haz **doble clic en `iniciar-servidor.cmd`** (arranca MySQL + el servidor y abre el
navegador). No necesitas repetir los pasos de arriba.
