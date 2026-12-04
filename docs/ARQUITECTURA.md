# Arquitectura

La aplicación seguirá MVC con una capa de servicios para reglas de negocio:

`Ruta → Controlador → FormRequest → Servicio/Acción → Eloquent → Vista Blade`

Las políticas autorizan el acceso a recursos y las enumeraciones representan roles, métodos de pago y estados de pedido. La persistencia local usa PostgreSQL. Esta nota se ampliará cuando se implementen los modelos y flujos de fases posteriores.
