# Documentación técnica — Carga y Logística Tolima

Sistema web de gestión logística (guías, clientes, vehículos, rutas y seguimiento de
envíos) con panel administrativo y página pública de rastreo.

> Este documento explica **cómo está construido el código**, **qué errores tenía y
> cómo se solucionaron**, y **cómo desplegarlo** (local y en la nube).

---

## 1. Stack tecnológico

| Componente | Tecnología |
|---|---|
| Framework | **Laravel 13** (PHP **≥ 8.3**) |
| Panel admin | **AdminLTE 3** (`jeroennoten/laravel-adminlte`) sobre Bootstrap 4 |
| Autenticación | Laravel Breeze |
| Base de datos | **MySQL** (8/9 o MariaDB) |
| Front público | Blade + CSS propio (Vite para `app.css`/`app.js`) |
| Mapa de rastreo | Leaflet + OpenStreetMap |
| Gráficas dashboard | Chart.js |

---

## 2. Arquitectura general (MVC de Laravel)

```
app/
 ├─ Http/Controllers/
 │   ├─ Admin/        → CRUD del panel (Guia, Cliente, Ruta, Vehiculo, Import…)
 │   ├─ TrackingController.php  → seguimiento público
 │   └─ HomeController.php      → landing
 ├─ Models/           → Eloquent (Guia, Cliente, Ruta, EstadoGuia, UbicacionGuia…)
 ├─ Observers/GuiaObserver.php  → crea el estado inicial al generar una guía
 ├─ Support/SimpleSheetReader.php → lector propio de Excel/CSV (importación)
 └─ Providers/AppServiceProvider.php → registra observer y fuerza HTTPS en prod
routes/web.php        → rutas web (públicas + grupo admin protegido)
resources/views/      → vistas Blade (admin/*, tracking/*, home, auth)
config/adminlte.php   → menú lateral, logo y tema del panel
public/               → assets (vendor/adminlte, css/admin-theme.css, plantillas/)
database/             → migraciones y seeders
```

**Flujo de datos (ejemplo: crear una guía):**
1. Formulario en `admin/guia/index` → `POST admin/guia` → `GuiaController@store`.
2. Validación → `Guia::create()`.
3. `GuiaObserver@created` dispara y crea el estado inicial "Generada" en `estado_guias`.
4. En la página pública `/tracking/{id}` se muestra la línea de tiempo de estados.

---

## 3. Módulos construidos

### 3.1. Seguimiento de envíos (Tracking)

Es la función central del sistema. Tiene dos partes:

**a) Línea de tiempo de estados** (fuente principal, siempre disponible)
- Tabla `estado_guias` (estado, descripción, fecha). El `GuiaObserver` crea el
  estado inicial automáticamente; el resto se agrega desde el panel.
- Relaciones en `Guia`: `estados()` (hasMany ordenado por fecha) y `ultimoEstado()`.
- La vista `resources/views/tracking/show.blade.php` pinta una **timeline vertical**
  con color por estado (azul = en tránsito, verde = entregada, etc.).

**b) Mapa GPS (opcional)**
- Tabla `ubicaciones_guia` (lat, lng, descripción). Relación `Guia::ubicaciones()`.
- El mapa Leaflet **solo aparece si la guía tiene ubicaciones**. Se refresca cada
  15 s consultando `GET /tracking/{id}/ubicaciones` (JSON).

**Búsqueda pública**: `tracking/index.blade.php` ("Rastrea tu envío") permite
buscar por número de guía. El buscador también está embebido en la landing.

**Controlador** `TrackingController`: `index` (búsqueda), `show` (detalle),
`ubicaciones` (API JSON), `actualizar` (registrar posición, requiere sesión).
Todas las rutas validan que el ID sea numérico (`->whereNumber('guia')`).

### 3.2. Importación masiva desde Excel/CSV

Permite cargar **Clientes** y **Rutas** desde un archivo, sin escribir uno por uno.

- **Lector propio** `app/Support/SimpleSheetReader.php`: lee `.xlsx` (descomprime el
  zip Office Open XML y parsea `sharedStrings.xml` + la primera hoja) y `.csv`
  (detecta delimitador `,`/`;` y BOM). **No usa librerías externas**, para no añadir
  dependencias que compliquen el despliegue.
- **Controlador** `Admin/ImportController`: mapea columnas **por nombre** (no importa
  el orden, tolera acentos/mayúsculas), valida **fila por fila**, resuelve la
  **ciudad por su nombre** (ej. «Ibagué» → id real) y reporta las filas con error.
- **Plantillas** descargables en `public/plantillas/` (con cabeceras, ejemplos y una
  hoja de instrucciones), generadas con openpyxl.
- Menú del panel: **Importar datos**.

| Entidad | Columnas |
|---|---|
| Clientes | `cedula, nombre, telefono, correo, direccion, ciudad, descripcion(opcional)` |
| Rutas | `zona, guia, direccion, sector, ciudad` |

### 3.3. Diseño y paleta

Paleta limpia y consistente: **azul `#3B82F6` → índigo `#6366F1`** sobre fondo
navy, tipografías Syne + DM Sans en las páginas públicas. El panel usa
`public/css/admin-theme.css` (registrado en `config/adminlte.php`) que refina
AdminLTE con la misma identidad (tarjetas redondeadas, botones con degradado,
tablas y formularios).

---

## 4. Errores encontrados y cómo se solucionaron

El proyecto tenía varios fallos que impedían su funcionamiento. Detalle:

### 4.1. El módulo de tracking no cargaba
- **`TrackingController` sin `namespace` ni `use Illuminate\Http\Request`** → la clase
  no se autocargaba (PSR-4). *Solución:* se reescribió con el namespace correcto.
- **`routes/web.php` importaba `Admin\TrackingController`** (que no existe). *Solución:*
  apuntar a `App\Http\Controllers\TrackingController`.
- **La vista usaba `@extends('layouts.app')` + `@section`**, pero `layouts.app` es un
  **componente** (`$slot`), no un layout de herencia → no renderizaba. *Solución:*
  vista nueva autocontenida.
- **El JS hacía `fetch('/api/tracking/...')`** (ruta inexistente). *Solución:* usar la
  ruta real `route('tracking.ubicaciones', $id)`.

### 4.2. Relaciones de modelos rotas
- **`Guia`** no tenía las relaciones `estados`, `ultimoEstado`, `ubicaciones`,
  `ultimaUbicacion` que el controlador intentaba cargar con `with()`. *Solución:* se
  agregaron.
- **`UbicacionGuia`** no tenía `namespace` ni `use Model`, y definía relaciones que
  correspondían a `Guia`. *Solución:* modelo corregido (`$table`, casts, relación).
- **`EstadoGuia::guia()`** apuntaba a la clave `id_guias` (no existe; es `id`).
  *Solución:* corregido.

### 4.3. Error 500 al crear guías (llave foránea)
- `estado_guias.id_usuario` es **FK hacia la tabla `usuarios`**, pero el
  `GuiaObserver` insertaba un id de la tabla **`users`** (la de login). Si el id no
  existía en `usuarios` → violación de FK → **500**. *Solución:* el observer ahora
  resuelve un id válido de `usuarios` y va envuelto en `try/catch` (crear la guía
  nunca falla); además `id_usuario` se hizo `nullable`.

### 4.4. Ruta `dashboard` inexistente
- La ruta del dashboard se llama `admin.dashboard` (por el prefijo del grupo), pero
  la navegación de Breeze y varios controladores de Auth llamaban `route('dashboard')`
  → **"Route [dashboard] not defined"**. *Solución:* alias `dashboard` que redirige a
  `admin.dashboard`.

### 4.5. Dashboard con datos incorrectos / JS roto
- La gráfica "Vehículos por tipo" unía `vehiculos.id = tipo_vehiculo.id` (incorrecto).
  *Solución:* `vehiculos.id_tipo_vehiculo`.
- El JS de `guia/index` hacía `getElementById('m_fecha_admision')` sobre elementos
  inexistentes → error que abortaba el script. *Solución:* guardas contra `null`.

### 4.6. Método faltante
- La ruta `guia.destroy` estaba registrada pero **no existía el método** `destroy`
  en el controlador → 500 al eliminar. *Solución:* se agregó `destroy()` con manejo
  de error de FK.

### 4.7. Error 500 en el despliegue (PHP y assets)
- El host del cliente corría **PHP < 8.3** (Laravel 13 exige ≥ 8.3) → fatal de
  Composer. *Solución:* el `nixpacks.toml` fija PHP 8.3.
- No se compilaban los **assets de Vite** ni se corrían migraciones en el deploy.
  *Solución:* el build ahora hace `npm run build` y migra al arrancar.

### 4.8. Panel sin estilos en producción (HTTPS / mixed content)
- Railway termina el TLS en su proxy y le pasa la petición a Laravel como **HTTP**,
  así que `asset()` generaba enlaces `http://…`. En una página `https://`, el
  navegador **bloquea** esos recursos → el panel salía sin CSS/JS. *Solución:*
  `trustProxies(at:'*')` en `bootstrap/app.php` + `URL::forceScheme('https')` en
  producción (`AppServiceProvider`).

### 4.9. Seguridad / limpieza
- Se eliminó una **contraseña en texto plano** que estaba en `NotasImportantes.txt`.
- Se excluyó del repositorio una **carpeta duplicada** `logistica/` (copia completa
  del proyecto que inflaba todo).

---

## 5. Restricciones y validaciones añadidas

- Parámetros de ruta numéricos (`->whereNumber`), validación de lat/long en el rango
  válido, IDs verificados antes de tocar la BD.
- Validación de importación fila por fila con reporte de errores; cédula/correo
  únicos (en BD y dentro del mismo archivo).
- Integridad: FKs de `estado_guias` con `cascade`/`nullOnDelete`; `id` fuera de
  `$fillable` en `Guia`; casts de tipos.

---

## 6. Despliegue

### En la nube (Railway) — recomendado
El proyecto incluye `nixpacks.toml` (PHP 8.3 + Composer + Node + Vite + migraciones).
Pasos resumidos:
1. Crear proyecto en Railway, añadir base **MySQL**.
2. Variables del servicio: `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`,
   `DB_*` referenciando a MySQL (`${{MySQL.MYSQLHOST}}`, etc.).
3. `railway up` (o conectar el repo de GitHub).
4. Una vez arriba, sembrar datos: `php artisan db:seed --force`.

Detalle completo en **DESPLIEGUE.md**. URL en producción:
`https://app-production-0dc3.up.railway.app`.

### En local
Ver **REVISION-LOCAL.md**. Resumen:
```bash
composer install
npm install && npm run build      # sin esto: SIN estilos
cp .env.example .env              # configurar DB
php artisan key:generate
php artisan migrate --seed        # sin esto: SIN datos
php artisan serve
```

> ⚠️ Punto clave: **los datos no viajan con el código**. Al clonar/abrir el proyecto
> hay que **sembrar** la BD (`--seed`) o conectarse a una que ya tenga datos. Por eso
> "no se ven los datos" si solo se abre la carpeta sin migrar/sembrar.

---

## 7. Credenciales y URLs de prueba

- Panel: `/login` — `test@example.com` / `password`
- Inicio: `/`  ·  Rastreo: `/tracking`  ·  Guía con mapa: `/tracking/1`
- Importar datos: Panel → **Importar datos**

---

## 8. Documentos relacionados

| Archivo | Contenido |
|---|---|
| `CAMBIOS.md` | Bitácora resumida de correcciones |
| `DESPLIEGUE.md` | Guía de despliegue (Railway / cPanel) |
| `REVISION-LOCAL.md` | Cómo ejecutar en local y por qué no se ven datos/estilos |
| `DOCUMENTACION.md` | Este documento (construcción + errores en detalle) |

---

## 9. Recomendaciones futuras

- Migrar el resto de vistas CRUD al `admin-theme.css` para una apariencia 100% uniforme.
- Unificar/documentar el doble modelo de usuario (`User` para login, `Usuario` para conductores).
- Ampliar la importación a guías/vehículos y permitir **actualizar** registros existentes.
- Reactivar la paginación en `guia/index` cuando crezca el volumen de datos.
