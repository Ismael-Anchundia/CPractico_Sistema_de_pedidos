# Decisiones del proyecto

## Fase 0 — Entorno y esqueleto

- Se usa Laravel 13.45 (instalado desde el esqueleto Laravel 13) y PostgreSQL como motor local, de acuerdo con el stack de la especificación. El entorno disponible tiene PHP 8.5.13, Composer 2.11.3 y la extensión `pdo_pgsql`.
- La aplicación usa `America/Guayaquil` y `es` como idioma predeterminado.
- La tarifa de envío y la moneda se centralizan en `config/restaurante.php`; los valores iniciales son USD 1.50.
- Se dejan sesiones y caché en archivos en el entorno local para que la portada pueda abrirse antes de crear las tablas de soporte en PostgreSQL. La base de datos de la aplicación sigue configurada para PostgreSQL.
- `.env` contiene secretos y credenciales locales; se distribuye únicamente `.env.example`.
- No se crea ningún commit en esta tarea; el control de commits queda a cargo del usuario.

## Verificación local

- `php artisan --version` y `php artisan about` funcionan; la aplicación informa PostgreSQL como driver, `es` como idioma y `America/Guayaquil` como zona horaria.
- `php artisan serve` inicia el servidor. La comprobación HTTP desde esta sesión agotó el tiempo de espera, así que la respuesta visual de la portada queda pendiente de confirmarse en el navegador local.
- `php artisan migrate` alcanzó el servidor PostgreSQL en `127.0.0.1:5432`, pero el servidor rechazó el acceso porque la contraseña de `postgres` no está configurada en el `.env` local. No se registró ninguna migración. Completar `DB_PASSWORD` (y crear `domisabor` si aún no existe) es el paso pendiente para validar este criterio.
- `psql` no está disponible en el `PATH`; el entorno sí cuenta con la extensión PHP `pdo_pgsql`.
