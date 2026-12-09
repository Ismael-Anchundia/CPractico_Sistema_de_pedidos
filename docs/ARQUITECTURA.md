# Arquitectura de DomiSabor

## Recorrido MVC

La aplicación sigue MVC y deja las reglas de negocio en servicios especializados:

```text
Ruta → Middleware / Policy → Controlador → Form Request → Servicio → Eloquent → Blade
```

- **Rutas** (`routes/web.php`) nombran las páginas y acciones, y agrupan las que requieren autenticación o un rol.
- **Middleware y Policies** comprueban sesión, rol y acceso al recurso. Los clientes solo consultan sus propios pedidos y direcciones; cada repartidor solo accede a sus entregas asignadas.
- **Controladores** coordinan la solicitud HTTP, obtienen los datos para la vista y llaman a los servicios de negocio.
- **Form Requests** validan y autorizan datos de entrada antes de ejecutar acciones que modifican el sistema.
- **Servicios** aplican operaciones que deben ser coherentes en conjunto. Por ejemplo, `PlaceOrderService` vuelve a leer los productos y la dirección desde la base de datos, calcula los importes con centavos enteros y crea el pedido, sus líneas y el historial inicial dentro de una transacción. La confirmación bloquea productos con stock finito antes de descontarlo; si no hay existencias suficientes, revierte la operación y mantiene el carrito.
- **Modelos Eloquent** declaran relaciones, casts y estados. Las vistas **Blade** presentan la interfaz española con componentes y estilos compartidos.

`OrderStatusService` valida cada transición, bloquea el pedido y registra el actor y motivo en el historial dentro de la misma transacción. Cuando corresponde, también devuelve el stock descontado por línea, como parte de esa transacción.

## Modelo de datos

Las migraciones definen las claves foráneas, restricciones e índices que mantienen las relaciones. Un pedido conserva una instantánea de los datos de entrega, el método de pago y los importes; las líneas conservan el nombre y precio que tenían al comprar. Por ello, las consultas históricas no dependen de que la dirección o el producto sigan iguales.

```mermaid
erDiagram
    USERS ||--o{ ADDRESSES : guarda
    USERS ||--o{ ORDERS : realiza
    USERS o|--o{ ORDERS : recibe_como_repartidor
    CATEGORIES ||--o{ PRODUCTS : agrupa
    ORDERS ||--|{ ORDER_ITEMS : contiene
    PRODUCTS o|--o{ ORDER_ITEMS : referencia
    ORDERS ||--|{ ORDER_STATUS_HISTORIES : registra
    USERS ||--o{ ORDER_STATUS_HISTORIES : actua

    USERS {
        bigint id PK
        string name
        string email UK
        string role
        string phone
    }
    ADDRESSES {
        bigint id PK
        bigint user_id FK
        string label
        string street
        string reference
        string phone
        boolean is_default
    }
    CATEGORIES {
        bigint id PK
        string name
        boolean is_active
        unsignedInteger position
    }
    PRODUCTS {
        bigint id PK
        bigint category_id FK
        string name
        decimal price
        unsignedInteger stock
        boolean is_active
    }
    ORDERS {
        bigint id PK
        bigint user_id FK
        bigint driver_id FK
        string public_code UK
        string status
        string payment_method
        decimal subtotal
        decimal delivery_fee
        decimal total
        uuid idempotency_key UK
        string delivery_street
        string delivery_phone
    }
    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        string product_name
        decimal unit_price
        unsignedInteger quantity
        decimal line_total
        boolean stock_deducted
        boolean stock_restored
    }
    ORDER_STATUS_HISTORIES {
        bigint id PK
        bigint order_id FK
        bigint actor_id FK
        string from_status
        string to_status
        text note
        timestamp created_at
    }
```

Las líneas permiten que `product_id` quede vacío si el producto referenciado se elimina; el nombre y precio de la instantánea se conservan. Cada registro de historial requiere un actor, preservado por la restricción de borrado. `driver_id` es opcional hasta la asignación.

## Estados del pedido

El enum `App\Enums\OrderStatus` define `pendiente`, `confirmado`, `en_preparacion`, `listo`, `en_camino`, `entregado`, `rechazado` y `cancelado`. Las transiciones permitidas se aplican en `OrderStatusService`, no desde la vista ni aceptando el estado arbitrario del navegador. Rechazar requiere motivo y salir a reparto requiere un repartidor asignado. Los estados entregado, rechazado y cancelado son finales.

## Recorrido para exponer el flujo

1. Ejecuta la instalación indicada en el README con una base PostgreSQL vacía, después abre `/` y `/menu`.
2. Entra con la cuenta local de cliente, crea una dirección y confirma un pedido. Señala que el servidor calcula precios y total desde el catálogo y conserva una instantánea de entrega y artículos.
3. Abre el pedido en el panel `/operador` y avanza sus estados. Cada cambio agrega una fila a `order_status_histories` con estado anterior, nuevo, actor y fecha. Cuando el pedido queda listo, asigna un repartidor.
4. Entra como el repartidor asignado en `/repartidor`, marca la entrega en camino y luego entregada. El historial permite reconstruir quién hizo cada transición.
5. En `/administrador`, muestra los conteos por estado y las ventas de pedidos entregados hoy. Explica que el proyecto registra método de pago contra entrega, pero no procesa pagos en línea.
6. El seeder añade ocho pedidos de ejemplo, uno por cada estado, para revisar paneles sin tener que recorrer manualmente todos los cambios. Puede ejecutarse varias veces.

Para inspeccionar datos se puede usar cualquier cliente PostgreSQL con las credenciales configuradas en `.env`; las tablas centrales para el recorrido son `orders`, `order_items` y `order_status_histories`. La aplicación incluye pruebas de roles, transiciones, concurrencia de stock, seeders y errores HTTP con `php artisan test --compact`.
