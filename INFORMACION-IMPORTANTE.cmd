@echo off
chcp 65001 >nul
setlocal EnableDelayedExpansion
title Carga y Logistica Tolima - Informacion importante

:MENU
cls
echo ============================================================
echo    CARGA Y LOGISTICA TOLIMA  -  Resumen de cambios y guia
echo    (Laravel + AdminLTE)               Fecha: 2026-06-14
echo ============================================================
echo.
echo  QUE SE HIZO
echo  -----------
echo  [1] El modulo de SEGUIMIENTO (tracking) estaba roto: se
echo      reconstruyo y quedo FUNCIONAL (timeline de estados +
echo      mapa GPS opcional + busqueda publica de guias).
echo  [2] Se corrigieron errores que tumbaban la app (ver lista).
echo  [3] Se reforzaron validaciones y restricciones.
echo  [4] Se unifico el diseno con una paleta limpia (azul/indigo).
echo  [5] Se agregaron 2 guias de demostracion con seguimiento.
echo.
echo  ERRORES CORREGIDOS (los mas importantes)
echo  ----------------------------------------
echo   - TrackingController sin namespace ni use Request.
echo   - routes/web.php importaba un TrackingController inexistente.
echo   - Vista de tracking usaba layout incompatible y fetch /api roto.
echo   - Modelos Guia/UbicacionGuia/EstadoGuia: relaciones rotas.
echo   - GuiaObserver: FK id_usuario hacia tabla equivocada (500).
echo   - Faltaba la ruta 'dashboard' (Route not defined).
echo   - Dashboard: join incorrecto en "Vehiculos por tipo".
echo   - JS de guia/index fallaba por elementos inexistentes.
echo   - Faltaba el metodo destroy() de Guia (ruta sin metodo).
echo.
echo  ARCHIVOS CLAVE MODIFICADOS / CREADOS
echo  ------------------------------------
echo   app/Http/Controllers/TrackingController.php        (reescrito)
echo   app/Models/Guia.php  Cliente.php  EstadoGuia.php  UbicacionGuia.php
echo   app/Observers/GuiaObserver.php
echo   app/Http/Controllers/Admin/GuiaController.php      (destroy)
echo   app/Http/Controllers/Admin/DashboardController.php (join)
echo   routes/web.php
echo   resources/views/tracking/index.blade.php          (nuevo)
echo   resources/views/tracking/show.blade.php           (nuevo)
echo   resources/views/home.blade.php
echo   resources/views/admin/guia/index.blade.php
echo   public/css/admin-theme.css                        (nuevo)
echo   config/adminlte.php  (registra el tema)
echo   database/seeders/DatabaseSeeder.php  (datos demo)
echo   database/migrations/...create_estado_guias_table.php
echo.
echo  URLS PARA PROBAR (con el servidor levantado)
echo  --------------------------------------------
echo   Inicio        : http://127.0.0.1:8000/
echo   Rastrear      : http://127.0.0.1:8000/tracking
echo   Guia con mapa : http://127.0.0.1:8000/tracking/1
echo   Guia sin mapa : http://127.0.0.1:8000/tracking/2
echo   Panel/Login   : http://127.0.0.1:8000/login
echo.
echo  USUARIOS SEMBRADOS (tabla users)
echo  --------------------------------
echo   sistemascarlosramirez@gmail.com
echo   juanitadiaz2828@gmail.com
echo   test@example.com
echo   (contrasenas: las del seeder original)
echo.
echo  Detalle completo en el archivo:  CAMBIOS.md
echo ============================================================
echo.
echo  ACCIONES RAPIDAS
echo   [A] Recrear BD + datos demo   (php artisan migrate:fresh --seed)
echo   [B] Compilar assets           (npm install ^&^& npm run build)
echo   [C] Levantar servidor         (php artisan serve)
echo   [D] Abrir CAMBIOS.md
echo   [S] Salir
echo.
set /p OPC=  Elige una opcion y pulsa ENTER:

if /I "%OPC%"=="A" goto SEED
if /I "%OPC%"=="B" goto BUILD
if /I "%OPC%"=="C" goto SERVE
if /I "%OPC%"=="D" goto DOCS
if /I "%OPC%"=="S" goto END
goto MENU

:SEED
echo.
where php >nul 2>nul || (echo [!] PHP no esta en el PATH. Abre XAMPP/Laragon o agrega php al PATH. & pause & goto MENU)
php artisan migrate:fresh --seed
pause
goto MENU

:BUILD
echo.
where npm >nul 2>nul || (echo [!] npm no esta en el PATH. Instala Node.js. & pause & goto MENU)
call npm install
call npm run build
pause
goto MENU

:SERVE
echo.
where php >nul 2>nul || (echo [!] PHP no esta en el PATH. & pause & goto MENU)
echo  Servidor en http://127.0.0.1:8000  (Ctrl+C para detener)
php artisan serve
pause
goto MENU

:DOCS
start "" "CAMBIOS.md"
goto MENU

:END
endlocal
exit /b 0
