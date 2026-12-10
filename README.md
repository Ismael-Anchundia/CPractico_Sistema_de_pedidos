# DomiSabor

Aplicación web local para gestionar pedidos a domicilio de un restaurante. Está construida con Laravel, Blade y PostgreSQL. La interfaz y el negocio usan español, dólares estadounidenses y la zona horaria `America/Guayaquil`.

## Requisitos

- PHP 8.3 o superior, con extensiones requeridas por Laravel y `pdo_pgsql`.
- Composer 2.
- Node.js y npm.
- PostgreSQL local.

## Ejecutar con Docker

Con Docker Desktop instalado y en ejecución, abre PowerShell en la carpeta del proyecto y levanta el entorno:

```powershell
docker compose up --build -d
docker compose logs -f app
```

La primera compilación puede tardar mientras descarga las imágenes e instala dependencias. Al arrancar, el contenedor espera a que PostgreSQL esté listo, genera una clave local persistente, ejecuta las migraciones y carga una sola vez las cuentas, el menú y los pedidos de demostración. Cuando los logs indiquen que Apache está iniciado, abre <http://localhost:8080>.

No hace falta instalar PHP, Composer, Node.js ni PostgreSQL en la computadora anfitriona. El sitio queda en el puerto `8080` y PostgreSQL en `5433`, para evitar conflictos con instalaciones locales. Puedes cambiar esos puertos con `DOMISABOR_PORT` y `DOMISABOR_DB_PORT` en el archivo `.env`.

Las cuentas de demostración son las mismas que aparecen más abajo. La base de datos y las imágenes subidas se conservan en volúmenes de Docker cuando detienes el proyecto con `docker compose down`. Para borrar también los datos locales y empezar de cero, usa `docker compose down --volumes`; esto elimina permanentemente la base y los archivos subidos.

Para consultar los registros: `docker compose logs -f app`. Para abrir una consola Artisan: `docker compose exec app php artisan about`.

Las imágenes estáticas del catálogo están en `public/images/menu`. Si agregas o reemplazas archivos, reconstruye la imagen y vuelve a ejecutar el seeder de productos para enlazarlos: `docker compose up --build -d` y luego `docker compose exec app php artisan db:seed --class=ProductSeeder --force`. Las fotos cargadas desde el panel administrativo se guardan por separado en el volumen persistente.

## Instalación local

1. Clona el repositorio y entra en la carpeta del proyecto.
2. Instala dependencias PHP: `composer install`.
3. Instala dependencias de interfaz: `npm install`.
4. Copia `.env.example` a `.env` y completa `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` para tu PostgreSQL local.
5. Crea la base indicada por `DB_DATABASE` (por defecto, `domisabor`).
6. Genera la clave: `php artisan key:generate`.
7. Ejecuta `php artisan migrate --seed` para crear las tablas y datos de demostración.
8. Compila los recursos: `npm run build`.
9. Publica el enlace para imágenes de productos: `php artisan storage:link`.
10. Inicia el servidor con `php artisan serve` y abre <http://127.0.0.1:8000>.

Si la migración devuelve un error de conexión o autenticación, revisa PostgreSQL y las credenciales de `.env`. No copies credenciales locales a `.env.example`. La tarifa de envío se configura con `RESTAURANT_DELIVERY_FEE` (por defecto `1.50`) y la moneda con `RESTAURANT_CURRENCY` (por defecto `USD`).

## Cuentas locales de demostración

Todas las cuentas usan la contraseña `DomiSabor2026!`. Son únicamente para desarrollo local.

| Rol | Correo |
| --- | --- |
| Administrador | `admin@domisabor.local` |
| Operador | `operador@domisabor.local` |
| Repartidor | `repartidor@domisabor.local` |
| Repartidora | `repartidora@domisabor.local` |
| Cliente | `cliente@domisabor.local` |

`php artisan db:seed` puede ejecutarse de nuevo: conserva las cuentas y los ocho pedidos de ejemplo por sus claves estables.

## Recorrido de demostración

- **Cliente:** visita `/menu`, inicia sesión, agrega productos al carrito, registra una dirección y confirma un pedido con efectivo o transferencia al recibir. Después consulta el detalle y el historial desde «Mis pedidos».
- **Operador:** abre `/operador`, revisa la cola y avanza pedidos por preparación. Puede asignar un pedido listo a uno de los repartidores.
- **Reparto:** abre `/repartidor`; cada cuenta ve sus propias entregas activas y puede marcarlas «En camino» y «Entregado».
- **Administración:** abre `/administrador` para ver conteos por estado y ventas del día, y mantener categorías y productos.

El seeder incluye un pedido en cada estado: pendiente, confirmado, en preparación, listo, en camino, entregado, rechazado y cancelado. En los paneles de operación y reparto se pueden revisar los escenarios asignados. La portada pública está en `/` y el menú en `/menu`.

Si un producto tiene stock numérico, se descuenta al confirmar el pedido. `NULL` significa inventario ilimitado. Los pedidos rechazados o cancelados devuelven las unidades descontadas una sola vez. Los errores comunes tienen páginas en español y enlaces para volver al menú o al inicio.

## Pruebas

Ejecuta la suite con `php artisan test --compact`.

## Estructura

- `app/Enums`, `app/Models`, `app/Http/Controllers`, `app/Http/Requests`, `app/Policies` y `app/Services`
- `resources/views`: portada, componentes compartidos y pantallas organizadas por rol
- `database/migrations` y `database/seeders`
- `tests/Feature` y `tests/Unit`
- `docs/ARQUITECTURA.md`: recorrido MVC y relaciones de datos
- `docs/DECISIONES.md`: decisiones y reporte de cambios por fase

El proyecto documenta un flujo local de pedidos. No integra procesador de pagos ni configuración de despliegue de producción.
