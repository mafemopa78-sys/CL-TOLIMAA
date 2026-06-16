# 📌 LÉEME PRIMERO — Carga y Logística Tolima

Proyecto **Laravel 13** (necesita **PHP ≥ 8.3** y **MySQL**).

Este .zip viene **con `vendor/` y los assets ya compilados** para que sea más fácil
correrlo en local (no necesitas `composer install` ni `npm run build`).

## ▶ Cómo ejecutarlo en tu PC (resumen)

1. Instala **PHP 8.3 o superior** y **MySQL**.
   - Lo más fácil en Windows: **Laravel Herd** (trae PHP 8.3+) + XAMPP solo para MySQL.
   - ⚠️ Ojo: el PHP de XAMPP suele ser 8.2 — **no sirve** para Laravel 13.
2. Crea una base de datos llamada `logistica` en MySQL.
3. Revisa el archivo **`.env`** (ya incluido): ajusta `DB_USERNAME` / `DB_PASSWORD`
   si tu MySQL no usa `root` sin contraseña.
4. Crea las tablas y los datos de ejemplo:
   ```
   php artisan migrate --seed
   ```
   > 👉 Sin este paso **NO se ven datos** (el código no trae datos; hay que sembrarlos).
5. Levanta el servidor:
   ```
   php artisan serve
   ```
6. Abre http://127.0.0.1:8000  ·  Panel: `/login` → `test@example.com` / `password`

## 🔎 ¿Solo quieres revisarlo sin instalar nada?
Está desplegado en línea: **https://app-production-0dc3.up.railway.app**

## 📚 Documentación incluida
| Archivo | Para qué |
|---|---|
| **DOCUMENTACION.md** | Cómo está hecho el código y cómo se resolvieron los errores (detallado) |
| **DESPLIEGUE.md** | Subirlo a producción (Railway / hosting) |
| **REVISION-LOCAL.md** | Ejecución local y por qué "no se ven datos/estilos" |
| **CAMBIOS.md** | Bitácora de correcciones |
