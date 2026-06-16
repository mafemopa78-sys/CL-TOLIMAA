# Auditoría, correcciones y mejoras — Carga y Logística Tolima

Fecha: 2026-06-14
Proyecto: Sistema de logística (Laravel + AdminLTE)

Este documento resume **todo** lo que se auditó, corrigió y mejoró. Está pensado
para estudiarlo y entender el porqué de cada cambio.

---

## 1. Decisión sobre el "tracking" (seguimiento)

El módulo de seguimiento estaba **completamente roto** (no renderizaba y no
consultaba datos). En lugar de eliminarlo, se decidió **mejorarlo y dejarlo
funcional**, porque es la característica central de un sistema de logística.

El nuevo seguimiento tiene dos partes:

1. **Línea de tiempo de estados** (`estado_guias`): historial confiable que se
   genera solo cuando se crea una guía (Generada → Recogida → En tránsito →
   Entregada…). Es la fuente principal de información y siempre tiene datos.
2. **Mapa GPS opcional** (`ubicaciones_guia`): se muestra **solo si la guía tiene
   ubicaciones registradas**. Usa Leaflet + OpenStreetMap y se refresca cada 15 s.

Se añadió además una **página pública de búsqueda** ("Rastrea tu envío") para que
cualquier cliente consulte su guía por número.

---

## 2. Errores corregidos (el sistema fallaba)

| # | Archivo | Problema | Solución |
|---|---------|----------|----------|
| 1 | `app/Http/Controllers/TrackingController.php` | No tenía `namespace` ni `use Illuminate\Http\Request;` → la clase no cargaba. | Se reescribió con namespace correcto e imports. |
| 2 | `routes/web.php` | Importaba `App\Http\Controllers\Admin\TrackingController` (no existe). | Apunta a `App\Http\Controllers\TrackingController`. |
| 3 | `resources/views/tracking/show.blade.php` | Usaba `@extends('layouts.app')` + `@section`, pero `layouts.app` es un **componente** (`$slot`), no un layout de herencia → no renderizaba. | Vista nueva, autocontenida (HTML propio). |
| 4 | Vista de tracking (JS) | Hacía `fetch('/api/tracking/...')`, ruta inexistente. | Usa la ruta real `route('tracking.ubicaciones', ...)`. |
| 5 | `app/Models/Guia.php` | No tenía las relaciones `estados`, `ultimoEstado`, `ubicaciones`, `ultimaUbicacion` que el controlador intentaba cargar. | Se agregaron todas las relaciones. |
| 6 | `app/Models/UbicacionGuia.php` | Sin `namespace` ni `use Model`; además definía relaciones que pertenecían a `Guia`. | Modelo corregido y limpio (`$table`, casts, relación `guia`). |
| 7 | `app/Models/EstadoGuia.php` | Relación `guia()` apuntaba a la clave `id_guias` (no existe; es `id`). | Corregido a `id`. |
| 8 | `app/Observers/GuiaObserver.php` | Insertaba `id_usuario` con un id de la tabla `users`, pero la FK apunta a `usuarios` → al crear una guía con otro usuario daba **error 500 de llave foránea**. | Ahora resuelve un id válido de `usuarios` y envuelve en `try/catch` (crear la guía nunca falla). |
| 9 | `routes/web.php` | No existía una ruta llamada `dashboard`; la navegación y varios controladores de Auth llamaban `route('dashboard')` → **Route [dashboard] not defined**. | Se añadió un alias `dashboard` que redirige a `admin.dashboard`. |
| 10 | `app/Http/Controllers/Admin/DashboardController.php` | La gráfica "Vehículos por Tipo" unía `vehiculos.id = tipo_vehiculo.id` (incorrecto). | Corregido a `vehiculos.id_tipo_vehiculo`. |
| 11 | `resources/views/admin/guia/index.blade.php` (JS) | `getElementById('m_fecha_admision').setAttribute(...)` sobre elementos inexistentes → **error JS** que abortaba todo el script. | Se hizo el script tolerante a `null`. |
| 12 | `routes/web.php` + `GuiaController` | La ruta `guia.destroy` estaba registrada pero **no existía el método** `destroy` → 500 al eliminar. | Se agregó `destroy()` con manejo de errores de FK. |

---

## 3. Restricciones y validaciones mejoradas

- **Parámetros de ruta numéricos**: `tracking/{guia}` y sus subrutas usan
  `->whereNumber('guia')` (rechaza ids no numéricos a nivel de routing).
- **Validación en el controlador de tracking**:
  - `show`/`ubicaciones`: verifican que el id sea numérico antes de tocar la BD.
  - `actualizar`: latitud `between:-90,90`, longitud `between:-180,180`, con
    mensajes en español; además exige que la guía exista (`findOrFail`).
- **Búsqueda pública robusta**: si el número no es numérico o no existe, se
  muestra un mensaje claro en lugar de un error.
- **Acceso protegido**: registrar ubicación (`actualizar`) sigue requiriendo
  sesión (`middleware('auth')`).
- **Integridad de datos**:
  - `estado_guias.id_usuario` ahora es `nullable` y con `nullOnDelete`.
  - `estado_guias.id_guia` con `onDelete('cascade')` (borrar guía limpia su historial).
  - `Guia`: se quitó `id` de `$fillable` (evita asignación masiva del id) y se
    agregaron `casts` (`activo` boolean, decimales).

---

## 4. Diseño / paleta (estilo limpio y profesional)

Paleta unificada: **azul `#3B82F6` → índigo `#6366F1`** sobre fondo navy
(`#0B1120` / `#0F1628`), tipografías **Syne** (títulos) + **DM Sans** (texto).

- **`tracking/show.blade.php`** (nuevo): encabezado con estado actual, tarjeta de
  ruta origen→destino, detalles del paquete, **línea de tiempo** con colores por
  estado y mapa GPS opcional. Responsive.
- **`tracking/index.blade.php`** (nuevo): página "Rastrea tu envío" con buscador.
- **`home.blade.php`**: se conectó el botón muerto (`href="#"`) a la búsqueda
  real, se añadió un **buscador de guías** en el hero y tarjetas de
  características. Se corrigió un borde rojo residual del footer.
- **`public/css/admin-theme.css`** (nuevo) + registro en `config/adminlte.php`:
  refina el panel (tarjetas redondeadas, botones con degradado de marca, tablas,
  formularios, modales y paginación) con la misma paleta. El Dashboard conserva
  su modo oscuro propio.

---

## 5. Datos de demostración (para ver el tracking funcionando)

En `database/seeders/DatabaseSeeder.php` se agregaron **2 guías de ejemplo**:

- **Guía con mapa**: 3 estados (Generada, Recogida, En tránsito) + 3 ubicaciones
  GPS (Ibagué → Girardot → Bogotá).
- **Guía sin mapa**: 2 estados (Generada, Entregada) — muestra el timeline puro.

> Nota: el seeder usa `WithoutModelEvents`, por eso los estados se crean
> manualmente (el Observer no se dispara durante el seed).

---

## 6. Cómo probar

```bash
php artisan migrate:fresh --seed   # recrea tablas + datos de demo
npm install && npm run build       # compila CSS/JS (Vite)
php artisan serve                  # levanta el servidor
```

Luego:

- Inicio: `http://127.0.0.1:8000/`
- Rastrear: `http://127.0.0.1:8000/tracking`
- Guía con mapa: `http://127.0.0.1:8000/tracking/1`
- Guía sin mapa: `http://127.0.0.1:8000/tracking/2`
- Panel: `http://127.0.0.1:8000/login`

**Credenciales sembradas** (tabla `users`):
- `sistemascarlosramirez@gmail.com`
- `juanitadiaz2828@gmail.com`
- `test@example.com`
- (la contraseña corresponde a la del seeder original; "Test User" usa la de la factory)

---

## 7. Recomendaciones a futuro (no bloqueantes)

- Migrar las vistas CRUD del admin (cliente, ruta, planilla…) al `admin-theme.css`
  por completo para una apariencia 100 % uniforme.
- Unificar autenticación: existen dos modelos (`User` para login y `Usuario` para
  conductores). Conviene documentar/unificar ese flujo.
- Reactivar la paginación en `guia/index` (está comentada) cuando crezca el volumen.
- Añadir un panel para que el conductor registre ubicaciones (hoy `actualizar`
  existe vía API pero no tiene formulario en el panel).
