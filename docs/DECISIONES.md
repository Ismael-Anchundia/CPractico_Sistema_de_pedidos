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
- `php artisan migrate` se conectó a PostgreSQL y confirmó que no quedan migraciones pendientes.
- `php artisan serve` inició correctamente y una solicitud HTTP a la portada devolvió 200 con título `DomiSabor`.
- `psql` no está disponible en el `PATH`; el entorno sí cuenta con la extensión PHP `pdo_pgsql`.

## Fase 1 — Autenticación y roles

- Se instaló Laravel Breeze 2.4.2 con Blade, compatible con Laravel 13; Laravel Boost quedó instalado como dependencia de desarrollo siguiendo `AGENTS.md`.
- `UserRole` usa valores de base de datos en español: `cliente`, `operador`, `repartidor` y `administrador`. La columna `role` conserva `cliente` como valor predeterminado y `phone` es nullable.
- El registro asigna `cliente` desde el servidor aunque la solicitud incluya otro rol. El middleware `role` protege los paneles; el administrador también puede abrir el panel de operación.
- Los paneles iniciales y sus rutas son `/cliente`, `/operador`, `/repartidor` y `/administrador`. `/dashboard` redirige según el rol.
- El seeder crea de forma repetible una cuenta local por rol. Las credenciales están en el README y solo sirven para ejecución local.
- Los textos principales de acceso y los mensajes de validación están en español. Las sesiones y la caché siguen usando archivos en local.

## Verificación de fase 1

- `php artisan migrate` aplicó la migración de `phone` y `role`; `php artisan db:seed` completó las cuentas de demostración.
- `npm install --ignore-scripts` terminó sin vulnerabilidades reportadas y `npm run build` compiló los recursos.
- `php artisan test --compact`: 43 pruebas aprobadas, 108 aserciones.
- Pint terminó correctamente con `vendor/bin/pint --dirty --format agent`.
- No se hicieron commits; el control de commits queda a cargo del usuario.
