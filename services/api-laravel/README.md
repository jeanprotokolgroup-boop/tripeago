# API de usuarios

API REST de Laravel 12 con PostgreSQL, Sanctum y CRUD de usuarios sin multitenencia.

La guía de instalación, variables de entorno, comandos, rutas, permisos y ejemplos JSON está en el [README del proyecto](../README.md) y en el [manual PDF](../docs/manual.pdf).

La API acepta `Authorization: Bearer <token>` para rutas protegidas. Si un navegador consume la API desde otro origen, agrega ese origen exacto a `CORS_ALLOWED_ORIGINS` en `.env`; los métodos `GET`, `POST`, `PUT`, `PATCH` y `DELETE` están habilitados. CORS solo permite la comunicación del navegador: no autentica ni reemplaza permisos.

## Desarrollo local

1. Copia `.env.example` a `.env` y configura la base PostgreSQL `user_platform_single`.
2. Ejecuta `composer install`, `php artisan key:generate` y `php artisan migrate`.
3. Inicia con `php artisan serve --host=127.0.0.1 --port=8000`.
4. Promueve una cuenta existente a administradora con `php artisan users:promote-admin correo@ejemplo.com`.

La tabla de usuarios y la de tokens revocables se crean con las migraciones incluidas. No apuntes esta instalación a la base de datos de otra instancia.
