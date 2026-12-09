# DomiSabor

Aplicación web local para gestionar pedidos a domicilio de un restaurante. Está construida con Laravel, Blade y PostgreSQL. La interfaz y el negocio usan español, dólares estadounidenses y la zona horaria `America/Guayaquil`.

El esqueleto inicial usa Laravel 13. El alcance se implementa fase por fase según la especificación del proyecto.

## Requisitos

- PHP 8.3 o superior, con extensiones requeridas por Laravel y `pdo_pgsql`.
- Composer 2.
- PostgreSQL local (base de datos `domisabor`).
- Git.

## Instalación local

1. Clona el repositorio y entra en la carpeta del proyecto.
2. Instala dependencias: `composer install`.
3. Instala las dependencias de interfaz: `npm install`.
4. Copia `.env.example` a `.env` y completa `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` para tu instalación local de PostgreSQL.
5. Crea en PostgreSQL la base indicada por `DB_DATABASE` (por defecto, `domisabor`).
6. Genera la clave de la aplicación: `php artisan key:generate`.
7. Ejecuta `php artisan migrate --seed` para crear las tablas y las cuentas locales de demostración.
8. Compila los recursos: `npm run build`.
9. Publica el enlace para las imágenes de productos: `php artisan storage:link`.
10. Inicia el servidor: `php artisan serve` y abre <http://127.0.0.1:8000>.

El menú público está disponible en `/menu`. El administrador puede mantener categorías y productos desde su panel. Al reemplazar una imagen de producto, la imagen anterior se elimina del disco público.

Si la migración devuelve un error de autenticación, revisa las credenciales de PostgreSQL en `.env` y confirma que el servicio esté iniciado. No copies credenciales locales a `.env.example`.

La tarifa de envío se configura con `RESTAURANT_DELIVERY_FEE` (por defecto `1.50`) y la moneda con `RESTAURANT_CURRENCY` (por defecto `USD`). No se versiona `.env`; usa `.env.example` como plantilla.

## Cuentas locales de demostración

Todas las cuentas usan la contraseña `DomiSabor2026!` y se crean con `php artisan db:seed`.

| Rol | Correo |
| --- | --- |
| Administrador | `admin@domisabor.local` |
| Operador | `operador@domisabor.local` |
| Repartidor | `repartidor@domisabor.local` |
| Repartidora | `repartidora@domisabor.local` |
| Cliente | `cliente@domisabor.local` |

## Flujo de cliente disponible

1. Abre `/menu` e inicia sesión con la cuenta de cliente.
2. Agrega productos al carrito y ajusta las cantidades (máximo 20 por producto).
3. En «Mis direcciones», guarda el lugar de entrega.
4. Confirma el pedido con efectivo o transferencia al recibir.
5. Consulta el estado inicial y el resumen desde «Mis pedidos».

El operador puede confirmar pedidos y asignar los que estén listos a un repartidor. Cada repartidor ve únicamente sus entregas activas y puede marcarlas «En camino» y «Entregado».

Si un producto tiene stock numérico, se descuenta al confirmar el pedido; `NULL` significa inventario ilimitado. Los pedidos rechazados o cancelados devuelven las unidades descontadas una sola vez.

## Estructura de la aplicación

- `app/Enums`, `app/Models`, `app/Http/Controllers`, `app/Http/Requests`, `app/Policies`, `app/Services`
- `resources/views` (vistas organizadas por rol)
- `database/migrations`, `database/seeders`, `tests/Feature`
- `config/restaurante.php`
- `docs/DECISIONES.md` y `docs/ARQUITECTURA.md`

La estructura se completa por fases; consulta la especificación del proyecto para el alcance de cada una.
