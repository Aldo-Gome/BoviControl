# Base de datos

El [Word](<../referencias/BoviControl - Diseño integral de base de datos.docx>) contiene el diseño normativo, el diccionario físico y los casos V01–V13. El [SQL corregido](../referencias/bovicontrol_db.sql) reproduce el esquema basal de Workbench. El [paquete Laravel](../referencias/bovicontrol_migraciones_laravel13.zip) contiene siete migraciones equivalentes y el seeder de roles y unidades. Versionar las migraciones al integrarlas en el proyecto nuevo.

## Evolución del esquema y Sanctum

Mantener el diseño SQL de referencia y las migraciones Laravel como fuente ejecutable. Las siete basales están aplicadas. Todo cambio requiere una migración nueva, preferentemente con Schema Builder. Justificar cualquier SQL directo. Antes de ejecutar, verificar la conexión efectiva y `SELECT DATABASE()`. Las pruebas se limitan a `bovicontrol_testing`. No usar `migrate:fresh`, eliminar bases ni realizar operaciones destructivas sin autorización expresa.

La [integración de Sanctum](API.md) incorpora la migración técnica [08](../database/migrations/2026_12_12_000008_create_personal_access_tokens_table.php) para `personal_access_tokens`. Se cotejó el stub de Sanctum 4.5.0 con el Word y se preservaron sus índices y la relación polimórfica sin FK física. Solo el proveedor de usuarios está autorizado para esta API. No volver a publicar la migración. El registro de migraciones y los tokens se contabilizan aparte de las 27 tablas funcionales. No cambiar el SQL basal ni instalar la tabla en la referencia de Workbench.

La migración 08 está aplicada en `bovicontrol_testing` y, desde el 13 de diciembre, en `bovicontrol_ensayo`. Es necesaria también para revocar tokens desde la administración web. En una instalación nueva verificar las ocho migraciones antes de gestionar cuentas. Blade conserva sesiones de archivo.

Verificar en pruebas el estado de migraciones, la paridad de las 27 definiciones, la persistencia exclusiva del hash del token, la caducidad y la revocación. El campo `auditorias.origen` ya admite WEB, API y SISTEMA. Su selección corresponde al servidor y no requiere cambiar esa columna.

## Modelo acordado

- El esquema tiene 27 tablas funcionales: 2 de usuarios y roles, 4 de hato, 2 de lotes, 2 de leche, 5 de alimentación y sanidad, 4 de bodega, 7 de facturación y 1 de auditoría. Laravel administra sus tablas técnicas por separado.
- Crear primero `roles` y `users`. Agregar después las FK de actor de `roles` hacia `users`. Los roles iniciales admiten actor nulo para la instalación.
- Conservar el `CHECK` corregido de `movimientos_inventario`. El SQL basal usa condiciones booleanas para validar el origen y sus referencias.
- El inventario usa una unidad de stock por insumo, conversiones dentro de la misma dimensión y un libro de movimientos. Confirmar alimentación o sanidad descuenta existencias y crea el asiento correspondiente. Los reversos agregan contrapartidas y conservan los originales. Las cantidades de las bitácoras se guardan en la unidad de stock y las salidas conservan la referencia al detalle. Cada contrapartida apunta a la salida por la FK única `reversa_de_id` y deja libres las FK al detalle. La unidad queda fija mientras un detalle o un movimiento utilice el insumo.
- El historial de lotes controla la ubicación del animal. Las ventas se representan en facturas y detalles. Una línea de ganado identifica un animal, y una clave única generada impide dos ventas vigentes para el mismo animal.
- Cada línea facturada de leche referencia una entrega confirmada. Varias líneas pueden consumir una entrega hasta los litros disponibles. Al anular la factura se liberan litros y se conservan sus referencias históricas.
- Emitir, cobrar y anular son transacciones. Los comprobantes emitidos mantienen el número y los datos congelados. Los pagos se revierten con contrapartidas. El servicio controla estados, reintentos, bloqueos y auditoría según el diseño.

## Evolución · clasificación de ganado

La migración 09 crea `lotes_ganado` y `lote_ganado_animal`. Las tablas basales `lotes` y `historial_lotes` mantienen la ubicación física, sus cupos y traslados. Un animal puede pertenecer a varias clasificaciones operativas; se impide que la misma vaca se confirme dos veces en el mismo día y turno.

En `entregas_leche` el nuevo `lote_ganado_id` permite registrar un ordeño por clasificación. Los registros anteriores conservan `lote_id`. Un CHECK exige exactamente uno de los dos orígenes y el índice del lote de ganado asegura una sola entrega vigente por fecha y turno. El ordeño nuevo consulta miembros actuales y el registro confirmado conserva sus detalles originales. La huella siguiente corresponde a las 27 tablas basales.

## Evolución · entrega semanal de leche

La migración 10 añade `entregas_semanales_leche` y `entrega_semanal_origenes`. La cabecera identifica el sábado de cierre y la cantidad físicamente entregada. Cada origen reserva cantidad de un ordeño confirmado de la semana. La aplicación distribuye los litros por fecha e ID y el detalle comercial conserva las referencias diarias requeridas por V13. Un ordeño asociado ya no puede anularse, aunque la entrega semanal aún no tenga factura.

`facturas.entrega_semanal_leche_id` vincula la factura con la entrega. La columna generada `entrega_semanal_vigente_id` con índice único permite una factura vigente y mantiene folios anulados. Se conservan los saldos comerciales derivados, los movimientos de pago y las facturas previas. El sábado de cierre se evalúa en America/Tegucigalpa. La huella siguiente sigue describiendo el esquema basal de 27 tablas.

## Huella para la comparación

| Indicador funcional | Esperado |
| --- | ---: |
| Tablas InnoDB | 27 |
| Claves primarias | 27 |
| Claves foráneas | 90 |
| Restricciones CHECK activas | 50 |
| Índices secundarios | 132 |
| Columnas generadas STORED | 3 |

El conteo orienta el diagnóstico. Para probar paridad, comparar además nombres, tipos, nulabilidad, valores por defecto, columnas generadas, orden de índices, reglas de las FK y expresiones `CHECK`.
