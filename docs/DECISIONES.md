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

## Fase 2 — Menú (categorías y productos)

- Se añadieron las tablas `categories` y `products`, con categoría ordenable/activable, precio decimal, imagen opcional, estado activo y campo de stock nullable (sin lógica de inventario en esta fase).
- `Category` y `Product` incluyen sus relaciones y casts. Las factories y seeders producen cuatro categorías y quince productos de demostración; el seeder de usuarios existente se conserva.
- Se implementó el CRUD administrativo de categorías y productos con Form Requests y Policies, restringido al rol administrador. Los productos se desactivan desde su edición y no tienen ruta de borrado. Una categoría con productos no se puede borrar.
- `/menu` presenta productos agrupados por categoría, con búsqueda paginada, y excluye productos inactivos y los pertenecientes a categorías inactivas. Los precios se muestran con dos decimales. La carga de imágenes acepta JPEG, PNG y WebP de hasta 2 MB.
- El README documenta la publicación del disco `public` con `php artisan storage:link` para servir imágenes.

## Verificación de fase 2

- `php artisan migrate --seed` aplicó ambas migraciones y sembró las categorías y productos en la base local.
- `npm run build` compiló correctamente los recursos.
- `php artisan test --compact`: 50 pruebas aprobadas, 137 aserciones.
- `vendor/bin/pint --dirty --format agent` y `git diff --check` terminaron correctamente. `php artisan storage:link` creó el enlace para servir imágenes.
- No se hicieron commits; el control de commits queda a cargo del usuario.

## Fase 2.5 — Portada y diseño base

- Se reemplazó por completo la portada de Laravel por una página de DomiSabor con hero, CTA al menú, categorías disponibles, productos destacados y pie de página. La portada consulta únicamente productos y categorías activos.
- Se creó un layout público compartido con marca tipográfica DomiSabor, navegación responsive, enlaces de menú/acceso/registro o cuenta y pie de página. El menú usa el mismo layout.
- Se definió una base visual cálida en CSS/Tailwind (crema, naranja y tonos tierra), botones, tarjetas y placeholders de imagen; no se instalaron dependencias.
- Login, registro, paneles por rol y navegación autenticada ahora usan la identidad visual y textos de DomiSabor.
- Se añadieron pruebas de contenido de portada y navegación visitante/autenticado.

## Verificación de fase 2.5

- `php artisan test --compact`: 52 pruebas aprobadas, 152 aserciones. Se actualizó la prueba heredada de portada para preparar la base de datos y se conservó el rol visible en la navegación.
- `vendor/bin/pint --dirty --format agent`, `npm run build` y `git diff --check` terminaron correctamente.
- No se hicieron commits; el control de commits queda a cargo del usuario.

## Fase 3 — Carrito, direcciones y pedidos

- Se implementó el carrito de sesión con agregado, cambio de cantidad, retiro y vaciado. Se guarda ID/cantidad, nunca precios; cada línea permite de 1 a 20 unidades.
- El libro de direcciones del cliente incluye alta, edición, eliminación, dirección predeterminada y aislamiento por propietario. La dirección predeterminada se mantiene al eliminar la actual.
- Se añadieron `Order`, `OrderItem` y `OrderStatusHistory`, sus relaciones, enums y migraciones con snapshots de entrega, precio y nombre, claves foráneas, índices, código público e idempotency key.
- `PlaceOrderService` relee menú y dirección desde la base, calcula los importes con centavos enteros, crea pedido/líneas/historial inicial en una transacción y vacía el carrito tras crear el pedido. No confía en subtotal, envío o total enviados por el navegador; el stock no se descuenta en esta fase.
- El cliente puede confirmar con efectivo o transferencia al recibir y consultar el historial y detalle de sus pedidos. El detalle restringe la consulta al propietario; pedidos existentes impiden eliminar la cuenta para preservar la auditoría.

## Verificación de fase 3

- `php artisan migrate` aplicó las cuatro migraciones en PostgreSQL local.
- `php artisan test --compact`: 77 pruebas aprobadas, 278 aserciones.
- `vendor/bin/pint --dirty --format agent`, `npm run build` y `git diff --check` terminaron correctamente.
- No se hicieron commits; el control de commits queda a cargo del usuario.

## Fase 4 — Operación de cocina y estados

- Se implementó `OrderStatusService` con la tabla de transiciones de la especificación. Cada cambio recarga y bloquea el pedido dentro de una transacción, valida rol/propiedad/estado y crea el historial con actor, fecha y motivo en la misma operación.
- Operadores y administradores gestionan una cola paginada con filtros por estado y fecha, ordenada desde el pedido más antiguo. El detalle muestra datos del cliente, productos, importe, trazabilidad y acciones disponibles.
- El rechazo y la cancelación operativa requieren motivo. El paso a `en_camino` exige repartidor asignado. Se respetaron los finales `entregado`, `rechazado` y `cancelado`.
- El cliente puede cancelar su propio pedido únicamente mientras está pendiente; el detalle muestra el historial actualizado al volver a cargar. Las rutas y vistas de reparto/asignación se añadieron en fase 5.
- Se ampliaron las Policies de pedidos y se añadieron pruebas de matriz de roles, transiciones aceptadas y rechazadas, motivo obligatorio, requisito de repartidor, aislamiento del cliente, filtros y orden de cola.

## Verificación de fase 4

- `php artisan test --compact tests/Feature/OrderStatusTest.php tests/Unit/Policies/OrderPolicyTest.php`: 22 pruebas aprobadas y 113 aserciones.
- En la verificación previa a fase 5, `php artisan test --compact` tuvo 94 pruebas aprobadas y 382 aserciones; Pint, `npm run build` y `git diff --check` terminaron correctamente.
- No se hicieron commits; el control de commits queda a cargo del usuario.

## Fase 5 — Reparto

- El operador o administrador puede asignar o cambiar un repartidor solo en pedidos `listo`. La asignación valida el rol del usuario y vuelve a comprobar el estado dentro de una transacción con bloqueo.
- Se implementó el panel de repartidor con lista de entregas activas asignadas, detalle de contacto/dirección/productos e historial. El repartidor asignado puede avanzar únicamente `listo → en_camino → entregado`; cada cambio guarda su actor y fecha en el historial existente.
- Las consultas de detalle están limitadas al repartidor autenticado; otros roles no entran al panel y un repartidor no puede consultar ni actualizar el pedido de otro.
- El seeder local crea dos cuentas de repartidor idempotentes y el README documenta ambos correos. No se requieren migraciones.

## Verificación de fase 5

- `php artisan db:seed --no-interaction` terminó correctamente en la base local.
- `php artisan test --compact`: 103 pruebas aprobadas y 422 aserciones; `tests/Feature/DriverDeliveryTest.php` cubre la asignación, permisos, aislamiento, la seeder y el flujo de entrega.
- `vendor/bin/pint --dirty --format agent`, `npm run build`, `git diff --check` y la inspección de rutas de operador/repartidor terminaron correctamente.
- No se hicieron commits; el control de commits queda a cargo del usuario.

## Fase 6 — Stock, integridad y panel administrativo

- La confirmación bloquea los productos en orden determinista dentro de la transacción, valida existencias y descuenta el stock numérico junto con la creación del pedido. Si falta stock en una línea, toda la operación revierte y conserva el carrito; `NULL` continúa significando inventario ilimitado.
- Se añadieron a cada línea indicadores de descuento y reposición. El stock se repone por rechazo o cancelación solo cuando esa línea lo descontó y aún no se había repuesto. Los valores predeterminados `false` evitan acreditar pedidos antiguos creados antes de esta fase.
- La reposición bloquea las líneas y productos y se realiza en la misma transacción que el cambio de estado. El panel administrativo muestra conteos actuales por estado y suma como ventas del día solo pedidos entregados hoy.
- La prueba de clientes compitiendo por la última unidad comprueba que solo el primer pedido se confirma; también se cubren rollback de varias líneas, idempotencia, stock ilimitado, cancelación/rechazo y permisos del panel.

## Verificación de fase 6

- `php artisan migrate --no-interaction` aplicó la migración aditiva `add_stock_accounting_to_order_items` en PostgreSQL local.
- `php artisan test --compact`: 115 pruebas aprobadas y 480 aserciones. Las pruebas específicas están en `tests/Feature/StockManagementTest.php` y `tests/Feature/AdminDashboardTest.php`.
- `vendor/bin/pint --dirty --format agent`, `npm run build`, `git diff --check` y la inspección de rutas administrativas terminaron correctamente.
- Una consulta posterior a `php artisan migrate:status --pending` agotó el tiempo de conexión con `127.0.0.1:5432`; la migración ya había confirmado `DONE`, pero habrá que verificar que PostgreSQL esté iniciado antes del siguiente comando local que consulte la base.
- No se hicieron commits; el control de commits queda a cargo del usuario.

## Fase 7 — Demostración, errores y documentación

- `DatabaseSeeder` ahora genera ocho pedidos repetibles con claves estables, uno por cada estado definido, con artículos, historial y repartidores asignados para los escenarios de entrega. El seeder no altera existencias de productos.
- Se añadieron páginas de error en español para 403, 404, 419, 429, 500 y 503 usando el layout compartido de DomiSabor.
- Se amplió el README con requisitos, instalación, cuentas locales, recorrido por cliente/operador/reparto/administración y pruebas. `docs/ARQUITECTURA.md` documenta MVC, relaciones, estados y el flujo para exponer el proyecto.
- No se añadieron dependencias ni migraciones. No se hicieron commits; el control de commits queda a cargo del usuario.

## Verificación de fase 7

- `php artisan db:seed --no-interaction` terminó correctamente contra PostgreSQL local.
- `php artisan test --compact`: 118 pruebas aprobadas y 498 aserciones, incluidas pruebas de los pedidos de demostración y páginas de error.
- `vendor/bin/pint --dirty --format agent`, `npm run build` y `git diff --check` terminaron correctamente.
- No se ejecutó `migrate:fresh`; la verificación de instalación desde cero queda documentada para realizarse sobre una base local vacía sin arriesgar datos existentes.
- `php artisan migrate:status` volvió a agotar el tiempo de conexión a `127.0.0.1:5432` después de que `db:seed` terminara correctamente; PostgreSQL local parece detenerse o quedar inaccesible de forma intermitente.
