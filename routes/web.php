<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\TipoEntregaController;
use App\Http\Controllers\Admin\CiudadController;
use App\Http\Controllers\Admin\ClienteController;
use App\Http\Controllers\Admin\RolController;
use App\Http\Controllers\Admin\TipovehiculoController;
use App\Http\Controllers\Admin\VehiculoController;
use App\Http\Controllers\Admin\GuiaController;
use App\Http\Controllers\Admin\EstadoGuiaController;
use App\Http\Controllers\Admin\PlanillaController;
use App\Http\Controllers\Admin\RutaController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\TrackingController;

// Rutas de autenticación (generadas por Breeze)
require __DIR__ . '/auth.php';

// Página pública de inicio
Route::get('/', [HomeController::class, 'index'])->name('home');

// Alias 'dashboard' → el dashboard real vive en admin.dashboard.
// Varios controladores de autenticación y la navegación de Breeze llaman a
// route('dashboard'); este alias evita errores de "Route [dashboard] not defined".
Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))
    ->middleware('auth')
    ->name('dashboard');

// Panel administrativo — protegido por autenticación
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('tipo-entrega', TipoEntregaController::class)
        ->only(['index', 'store', 'edit', 'update', 'destroy']);

    Route::resource('ciudad', CiudadController::class)
        ->parameters(['ciudad' => 'ciudad'])
        ->only(['index', 'store', 'edit', 'update', 'destroy']);

    Route::resource('cliente', ClienteController::class)
        ->parameters(['cliente' => 'cliente'])
        ->only(['index', 'store', 'edit', 'update', 'destroy']);

    Route::resource('rol', RolController::class)
        ->parameters(['rol' => 'rol'])
        ->only(['index', 'store', 'edit', 'update', 'destroy']);

    Route::resource('tipo-vehiculo', TipovehiculoController::class)
        ->parameters(['tipo-vehiculo' => 'tipoVehiculo'])
        ->only(['index', 'store', 'edit', 'update', 'destroy']);

    Route::resource('vehiculo', VehiculoController::class)
        ->parameters(['vehiculo' => 'vehiculo'])
        ->only(['index', 'store', 'edit', 'update', 'destroy']);

    Route::resource('guia', GuiaController::class)
        ->parameters(['guia' => 'id'])
        ->only(['index', 'store', 'edit', 'update', 'destroy']);

    Route::resource('estado-guia', EstadoGuiaController::class)
        ->parameters(['estado-guia' => 'id'])
        ->only(['index', 'store', 'edit', 'update', 'destroy']);

    Route::resource('planilla', PlanillaController::class)
        ->parameters(['planilla' => 'id'])
        ->only(['index', 'store', 'edit', 'update', 'destroy']);

    Route::resource('ruta', RutaController::class)
        ->parameters(['ruta' => 'id'])
        ->only(['index', 'store', 'edit', 'update', 'destroy']);

    // ── Importación masiva desde Excel/CSV ──────────────────────────────
    Route::get('importar', [ImportController::class, 'index'])->name('importar.index');
    Route::get('importar/plantilla/clientes', [ImportController::class, 'plantillaClientes'])->name('importar.plantilla.clientes');
    Route::get('importar/plantilla/rutas', [ImportController::class, 'plantillaRutas'])->name('importar.plantilla.rutas');
    Route::post('importar/clientes', [ImportController::class, 'clientes'])->name('importar.clientes');
    Route::post('importar/rutas', [ImportController::class, 'rutas'])->name('importar.rutas');
});

// ── Seguimiento de guías (Tracking) ───────────────────────────────────────
// Página pública de búsqueda + detalle. La actualización de posición exige sesión.

Route::get('/tracking', [TrackingController::class, 'index'])
    ->name('tracking.index');

Route::get('/tracking/{guia}', [TrackingController::class, 'show'])
    ->whereNumber('guia')
    ->name('tracking.show');

Route::get('/tracking/{guia}/ubicaciones', [TrackingController::class, 'ubicaciones'])
    ->whereNumber('guia')
    ->name('tracking.ubicaciones');

Route::post('/tracking/{guia}/actualizar', [TrackingController::class, 'actualizar'])
    ->whereNumber('guia')
    ->middleware('auth')
    ->name('tracking.actualizar');