# Base de datos

El [Word](<../referencias/BoviControl - Diseño integral de base de datos.docx>) contiene el diseño normativo, el diccionario físico y los casos V01–V13. El [SQL corregido](../referencias/bovicontrol_db.sql) reproduce el esquema basal de Workbench. El [paquete Laravel](../referencias/bovicontrol_migraciones_laravel13.zip) contiene siete migraciones equivalentes y el seeder de roles y unidades. Versionar las migraciones al integrarlas en el proyecto nuevo.

## Modelo acordado

- El esquema tiene 27 tablas funcionales: 2 de usuarios y roles, 4 de hato, 2 de lotes, 2 de leche, 5 de alimentación y sanidad, 4 de bodega, 7 de facturación y 1 de auditoría. Laravel administra sus tablas técnicas por separado.
- Crear primero `roles` y `users`. Agregar después las FK de actor de `roles` hacia `users`. Los roles iniciales admiten actor nulo para la instalación.
- Conservar el `CHECK` corregido de `movimientos_inventario`. El SQL basal usa condiciones booleanas para validar el origen y sus referencias.
- El inventario usa una unidad de stock por insumo, conversiones dentro de la misma dimensión y un libro de movimientos. Confirmar alimentación o sanidad descuenta existencias y crea el asiento correspondiente. Los reversos agregan contrapartidas y conservan los originales.
- El historial de lotes controla la ubicación del animal. Las ventas se representan en facturas y detalles. Una línea de ganado identifica un animal, y una clave única generada impide dos ventas vigentes para el mismo animal.
- Cada línea facturada de leche referencia una entrega confirmada. Varias líneas pueden consumir una entrega hasta los litros disponibles. Al anular la factura se liberan litros y se conservan sus referencias históricas.
- Emitir, cobrar y anular son transacciones. Los comprobantes emitidos mantienen el número y los datos congelados. Los pagos se revierten con contrapartidas. El servicio controla estados, reintentos, bloqueos y auditoría según el diseño.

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
