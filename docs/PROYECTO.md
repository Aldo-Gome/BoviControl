# Proyecto y estado

## Objetivo

Desarrollar BoviControl para Programación Web ISC305. El sistema registra las operaciones de una finca bovina y emite comprobantes académicos en HNL para ventas de leche y ganado.

El alcance funcional cubre seis módulos: Hato y animales, Potreros y lotes, Bodega e insumos, Alimentación y sanidad, Producción lechera y Facturación. Usuarios, roles y auditoría son transversales. El alcance inicial contempla una finca, una bodega y turnos AM/PM. Cada módulo se entrega con Blade SSR y API REST protegida con Laravel Sanctum.

El proyecto reutiliza conocimiento del dominio de AgroGestor como referencia. Las reglas aprobadas y las nuevas implementaciones pertenecen a BoviControl.

## Estado al 13 de diciembre de 2026

Se validaron la instalación basal (`8b61485`), el acceso web con auditoría (`06535c1`) y los catálogos y el registro web del hato (`bb3f2b3`) con PHP 8.4.28, Laravel 13.46.0 y MySQL 9.6.0. Las etapas 2.1–2.12 están en el Word.

### Decisión arquitectónica aprobada

Desde el 12 de diciembre, cada módulo combina dos interfaces con controladores separados y una sola implementación de las reglas de negocio. La web conserva sesiones y CSRF. La API usará Bearer bajo `/api/v1/`. Eloquent, Form Requests, Policies, consultas y servicios serán comunes. Blade y los API Resources determinarán la presentación.

**Punto de revisión actual.** Infraestructura REST y Sanctum en `6e26081`, servicios compartidos en `baa1af7`, autenticación en `b39bcba` y usuarios y roles en `9fe6273`. CRUD del hato en `c01292c`. Colección inicial en `3c9c927`. La etapa 12 quedó en `7307cba`. El primer avance de bodega quedó en `a1561ac`. Los reversos de bodega quedaron en `55d0183`. El primer avance de alimentación y sanidad quedó en `3c8f288` y su anulación en `c2409dd`. El primer avance de producción lechera quedó en `a55020f` y su anulación en `2351055`. Facturación quedó en `3f7a94a`, `e3c0540` y `519e57f`. La conciliación final y evidencias (V13 y §2.12) quedan listas para revisión.

### Entrega semanal de leche · 14 de diciembre de 2026

- Blade y API separan la venta de ganado de la venta de leche. La entrega semanal registra los litros realmente entregados y los ordeños confirmados que los respaldan. Se conserva la producción diaria como registro independiente.
- El cierre toma del sábado previo al viernes. Registrar la entrega, generar su factura, emitirla y cobrarla requiere el sábado de cierre local. Los comprobantes anteriores permanecen consultables y conservan sus folios y cobros.
- PHPUnit pasó 101 pruebas y 1696 aserciones. Newman pasó 35 solicitudes y 86 aserciones de leche semanal y 39 solicitudes y 94 aserciones de regresión de facturación, con rollback. Se verificaron corte de fechas, conciliación del volumen, unicidad de factura, rechazo fuera de fecha y cobro idempotente.
- La migración 10 se aplicó en `bovicontrol_testing`. Para probar el flujo en la demo debe aplicarse primero en ese esquema tras verificar el destino efectivo.

### Ajuste de lotes de ganado y ordeño · 14 de diciembre de 2026

- Separamos las clasificaciones de ganado de los potreros y corrales. Los potreros y corrales conservan cupos, ocupación, alimentación y traslados. En un lote de ganado se pueden clasificar animales de distintas ubicaciones.
- En Blade, el ordeño nuevo carga por lote las vacas elegibles para la fecha. La API ofrece la misma consulta. Solo se capturan los litros por vaca. Se mantienen las validaciones de animales activos, duplicados del mismo turno y conservación de detalles confirmados.
- La migración 09 se validó primero en `bovicontrol_testing` y se aplicó en `bovicontrol_demo`. En la demo se conservaron los conteos de 28 tablas preexistentes, incluidas las 29 entregas de leche. Conserva los vínculos físicos de ordeños anteriores. La clasificación del nuevo ordeño se toma de los miembros actuales y no reconstruye pertenencia histórica. La aplicación debe ejecutar la migración en el destino que vaya a usar antes de abrir los formularios nuevos.
- PHPUnit pasó 99 pruebas y 1638 aserciones. Newman de producción lechera pasó 36 solicitudes y 91 aserciones con rollback. Se actualizaron aserciones de presentación de hato, bodega y leche a los dos decimales que introdujo el diseño en `b8d607b`. Los datos de dominio conservan sus precisiones originales.
- Sigue separar la entrega semanal del ordeño y los circuitos de facturación de leche y ganado. La regla de sábado a viernes y el sábado de cierre quedaron especificados en el plan para revisión.

### Conciliación final y cierre (V13 y §2.12)

- [ConciliacionFinalTest](../tests/Feature/ConciliacionFinalTest.php) ejecutó un flujo integral (hato, lotes, bodega, alimentación, producción lechera y facturación con cobros, reversos, anulación, retorno físico y reventa) comprobando cero descuadres en inventario, leche, animales vendidos, cabecera de facturas y pagos netos.
- Se verificaron los cinco planes `EXPLAIN` de V13 en MySQL 9.6.0 (`movimientos_inventario`, `pagos_facturas`, `historial_lotes`, `auditorias` y `detalles_facturas`), confirmando uso de índices compuestos. Consultas y resultados documentados en [CONCILIACION_V13.md](CONCILIACION_V13.md).
- PHPUnit pasó **97 pruebas y 1604 aserciones**. Newman pasó los cinco grupos en secuencia con rollback confirmado: regresión (**72/204**), bodega (**33/92**), bitácoras (**42/111**), leche (**29/72**) y facturación (**39/94**), cubriendo las **85 rutas API** registradas.
- Siguen documentadas como tareas opcionales del usuario las capturas visuales en Postman Desktop y el cotejo contra las guías académicas originales si el usuario las aporta.

### Facturación · cobros, reversos y anulación (16c)

- Administrador y facturador registran cobros parciales o totales en facturas emitidas (`POST /facturacion/facturas/{factura}/pagos` y `/api/v1/facturacion/facturas/{factura}/pagos`) con `clave_operacion` UUID idempotente. Se rechaza sobrepago (`409`) y se derivan `cobros_netos`, `saldo_pendiente` y `estado_pago` (`PENDIENTE`, `PARCIAL`, `PAGADA`) sin columna duplicada.
- Solo el administrador revierte cobros (`POST .../pagos/{pago}/reversos`), generando una contrapartida `REVERSO` única por original (`409` ante reverso repetido, V12).
- La anulación de un borrador conserva el estado `ANULADA` y motivo sin asignar numeración. La anulación de una factura emitida exige administrador, cobro neto cero (`409` si hay saldo cobrado, V12) y motivo: marca `aplicado = 0` liberando litros de leche, retorna animales vendidos a `ACTIVO` (abriendo opcionalmente un nuevo intervalo en `lote_retorno_id` tras validar cupo) y conserva el número histórico para permitir reventa con nuevo comprobante (V10).
- PHPUnit pasó 96 pruebas y 1584 aserciones (cubriendo V10 completo con retorno y reventa, V12 completo, Blade y reversión ante fallo simulado de auditoría). Newman `--facturacion` pasó 39 solicitudes y 94 aserciones y regresión 72/204, con 85 rutas API registradas y rollback confirmado.
- Pendiente para cierre del proyecto: conciliación final, planes de ejecución (`EXPLAIN`) y evidencias de V13 y §2.12 del Word.

### Facturación · emisión de facturas (16b)

- Administrador y facturador emiten borradores en Blade (`/facturacion/facturas/{factura}/emitir`) y API (`POST /api/v1/facturacion/facturas/{factura}/emitir`) con `clave_emision` UUID.
- La transacción bloquea en orden estable la factura, la serie, los animales (por ID ascendente) y las entregas de leche (por ID ascendente), revalidando disponibilidad agrupada de leche (V09), animales activos y productos activos.
- Al emitir, avanza `correlativo_actual`, asigna `numero_factura` (`PREFIJO-00000001`), congela datos del cliente y líneas (`aplicado = 1`), marca los animales vendidos como `VENDIDO` cerrando su intervalo abierto en `historial_lotes` con `historial_lote_venta_id`, y registra la auditoría en la misma transacción.
- Un reenvío con la misma `clave_emision` sobre la misma factura emitida es idempotente (`200` sin avanzar la serie, V11). Se retiró la palabra «académica» del título visible de `/facturacion` según lo solicitado.
- PHPUnit pasó 92 pruebas y 1508 aserciones (cubriendo V09, venta de ganado `UND` y `KG` de V10, idempotencia y rollback de V11 y emisión en Blade). Newman `--facturacion` pasó 32 solicitudes y 77 aserciones con 80 rutas API y rollback confirmado.
- Pendiente para 16c: cobros parciales/totales, reversos de pago, anulación de borradores y facturas emitidas con liberación de leche y retorno físico de ganado (V12 y retorno de V10), y cierre con conciliación final (V13).

### Facturación académica · primer avance (catálogos y borradores)

- Administrador y facturador operan clientes y borradores de factura en Blade (`/facturacion`) y API (`/api/v1/facturacion`); el operador recibe `403`. Solo el administrador gestiona productos, métodos de pago y series de facturación.
- Los productos de leche exigen unidad `L` y los de ganado `UND` o `KG`; no se permite cambiar tipo ni unidad si el producto ya tiene líneas en `detalles_facturas` (`409`). Las series bloquean la edición del prefijo una vez utilizadas (`409`).
- Los borradores calculan importes por línea en HNL con `RoundingMode::HalfUp` (`subtotal = ROUND(cantidad × precio, 2)`, `impuesto = ROUND((subtotal − descuento) × tasa, 2)`, `total = subtotal − descuento + impuesto`), reproducen el ejemplo exacto de §2.6 (`12.500000 L × 18.0000`, descuento `5.00`, tasa `0.100000` → total `242.00`), validan disponibilidad actual de leche sin reservar litros y exigen cantidad `1` en ganado por cabeza (`UND`).
- PHPUnit pasó 88 pruebas y 1449 aserciones en `bovicontrol_testing`, cubriendo permisos, reglas de catálogos, cálculo decimal de §2.6, combinaciones leche/ganado, Blade y reversión ante fallo simulado de auditoría.
- Newman pasó 27 solicitudes y 63 aserciones en `--facturacion` (`200, 201, 204, 401, 404, 409, 422`) y 72/204 en regresión, con 79 rutas API registradas y rollback confirmado.
- Pendiente para 16b: emisión transaccional de facturas (asignación de correlativo y número, congelamiento, `aplicado = 1`, venta de ganado con cierre de ubicación y V09–V11); para 16c: cobros, reversos y anulación (V12 y retorno de V10); y cierre con V13.

### Producción lechera · anulación

- El administrador puede anular entregas confirmadas en Blade (`/produccion-leche/{entrega}/anular`) y API (`POST /api/v1/entregas-leche/{entrega}/anular`) indicando un motivo. El proceso conserva los detalles originales, registra `anulado_at` en UTC, `anulado_by`, `motivo_anulacion` y auditoría en la misma transacción.
- Al pasar a `ANULADA`, la columna generada `vigente` pasa a `NULL` y libera la clave `(lote_id, fecha, turno, vigente)`. Si la entrega tiene al menos una línea `LECHE` aplicada (`aplicado = 1`) en `detalles_facturas`, se rechaza con `409` (completando V08). Las líneas en borrador (`aplicado = 0`) no impiden la anulación.
- PHPUnit pasó 85 pruebas y 1387 aserciones en `bovicontrol_testing`, cubriendo V08 completo (entrega vacía, vaca duplicada en turno y entrega ya facturada para anular), permisos (`403` para operador), doble anulación (`409`), motivo inválido (`422`), liberación de `(lote_id, fecha, turno)` y reversión completa ante fallo simulado de auditoría.
- Newman pasó 29 solicitudes y 72 aserciones en `--leche`, 72/204 en regresión, 33/92 en bodega y 42/111 en bitácoras, con 59 rutas API registradas y rollback confirmado.
- Pendiente para el siguiente módulo: facturación académica de leche y ganado (V09–V12) y conciliación final (V13).

### Producción lechera · primer avance

- Operadores y administradores consultan entregas, registran y editan borradores y confirman entregas en Blade (`/produccion-leche`) y API (`/api/v1/entregas-leche`). El facturador queda excluido del módulo operativo.
- Los turnos `AM` y `PM` evalúan la pertenencia al lote en `historial_lotes` (`[fecha_ingreso, fecha_salida)`) usando los cortes configurados en `config/bovicontrol.php` (`05:00:00` y `15:00:00` en `America/Tegucigalpa`, convertidos a UTC). Se exige hembra activa (`sexo = 'H'`, `estado = 'ACTIVO'`) y `fecha_nacimiento <= fecha` cuando se conoce.
- La producción total se deriva como suma de `detalles_entregas_leche.litros_producidos` con seis decimales exactos, y los litros disponibles restan `detalles_facturas.cantidad` donde `tipo = 'LECHE'` y `aplicado = 1`.
- Al confirmar, el servicio bloquea la entrega, verifica el lote activo, exige al menos un detalle (V08), bloquea los animales en orden ascendente de ID, revalida elegibilidad y pertenencia en el punto de corte y rechaza vacas ya confirmadas en otra entrega del mismo día y turno (V08), guardando la clave UUID y la auditoría en la misma transacción.
- PHPUnit pasó 82 pruebas y 1345 aserciones en `bovicontrol_testing`, cubriendo permisos, precisión decimal, límites de intervalo AM/PM, entrega vigente única, doble confirmación, disponibilidad derivada, parte aplicable de V08 y reversión ante fallo simulado de auditoría.
- Newman pasó 25 solicitudes y 62 aserciones en `--leche` (`200, 201, 204, 401, 404, 409, 422`), además de 72/204 en regresión, 33/92 en bodega y 42/111 en bitácoras, con 58 rutas API registradas y rollback confirmado.
- Pendiente para el segundo avance (15b): anulación de entregas confirmadas y validación de entrega ya facturada en V08. La facturación de leche y V09 corresponden al módulo de facturación.

### Alimentación y sanidad · anulación

- Un administrador puede anular bitácoras confirmadas en Blade y API con un motivo. El proceso conserva los detalles y las salidas originales. Cada salida recibe una entrada con el mismo insumo, cantidad y costo. Una atención sin insumo no genera asiento.
- Si el consumo había agotado un insumo que luego se dio de baja o quedó inactivo, la restitución reactiva la misma ficha y audita el cambio. El estado de la bitácora, la restitución, la reactivación cuando corresponde y la auditoría se confirman juntos.
- Pasaron 77 pruebas y 1269 aserciones de PHPUnit. V06 completó confirmación única, rollback en el segundo asiento y anulación con conciliación exacta. También se probó rollback al fallar la segunda contrapartida, doble anulación, autorización y conservación de detalles. Las pruebas de esta etapa fueron secuenciales.
- Newman pasó 42 solicitudes y 111 aserciones de bitácoras. Los grupos de bodega y regresión conservaron sus 33 solicitudes con 92 aserciones y 72 solicitudes con 204 aserciones. Se comprobaron las 53 definiciones de rutas Laravel. En `bovicontrol_testing` se conservaron los conteos mediante rollback.

### Alimentación y sanidad · primer avance

- Blade y API permiten consultar, crear y editar borradores y confirmarlos. El administrador mantiene el catálogo de tipos sanitarios. La confirmación congela detalles, verifica ubicación histórica de alimentación y descuenta existencias agregadas. Las atenciones sanitarias sin insumo quedan registradas sin salida de inventario.
- La escritura de stock, asiento por detalle, auditoría y estado comparte una sola transacción. Se preserva la unidad de stock al crear un detalle. La hora capturada corresponde a la finca y la cabecera se guarda en UTC.
- PHPUnit pasó 73 pruebas con 1187 aserciones en `bovicontrol_testing`. Se comprobaron confirmación repetida, límites del intervalo, stock agregado y rollback al fallar el segundo asiento de V06. V07 verificó una atención con consumo, otra sin insumo y rechazo de dosis cero. La anulación de V06 se reserva para 14b.
- Newman pasó 36 solicitudes con 94 aserciones en bitácoras, 33 con 92 en bodega y 72 con 204 en regresión. Se verificó cobertura de las 52 definiciones de rutas Laravel. El esquema de pruebas se conservó tras PHPUnit y Newman mediante rollback. Se reutilizaron las migraciones basales.

### Bodega e insumos · reversos

- El administrador puede revertir una apertura, compra o ajuste desde la ficha del insumo o la API. El asiento original queda intacto. La contrapartida registra su referencia y motivo, invierte el sentido y conserva cantidad y costo histórico. El insumo debe seguir activo.
- Se comprobó un solo reverso por asiento, el rechazo de reversos de reversos, el bloqueo de saldos fuera de rango y la exclusión de consumos sanitarios del flujo manual. Se verificaron conciliación, permisos y reversión completa al fallar auditoría.
- Pasaron 67 pruebas con 1089 aserciones de PHPUnit. Newman pasó 33 solicitudes y 92 aserciones de bodega y 72 solicitudes y 204 aserciones de regresión. La colección cubre las 43 rutas publicadas. Las ejecuciones fueron secuenciales y conservaron los conteos de `bovicontrol_testing`. El esquema existente ya incluía la restricción única de la contrapartida.

### Bodega e insumos · primer avance

- El administrador administra categorías e insumos y registra aperturas, compras y ajustes con motivo. El operador consulta catálogo, unidades, existencias y libro. Blade y API comparten validación, Policy y el servicio de bodega.
- El saldo inicial es cero y cada movimiento cambia el saldo, agrega un asiento y registra auditoría en una sola transacción. El costo de referencia se modifica desde la ficha y se copia al asiento. La clave UUID evita duplicados. La unidad de stock queda fija desde el primer asiento. Los insumos agotados admiten baja lógica con su libro consultable.
- El 13 de diciembre pasaron 62 pruebas y 972 aserciones de PHPUnit. V05 comprobó 500 g a 0.500000 kg, rechazo de cruces de dimensión, de exceso de precisión, de conteos fraccionarios y de saldos negativos, agotamiento exacto y conciliación con el libro. Un fallo simulado de auditoría revirtió saldo y asiento.
- En Newman, bodega pasó 25 solicitudes y 69 aserciones. La regresión de acceso, hato y lotes pasó 72 solicitudes y 204 aserciones. Se verificaron los conteos de `bovicontrol_testing` antes y después. El avance utilizó el esquema existente.
- El segundo avance implementó reversos manuales. La integración de consumos corresponde a alimentación y sanidad. La concurrencia del libro se apoya en el bloqueo del insumo. En este avance V05 se ejecutó de forma secuencial.

### Potreros y lotes · etapa 12

- Administrador y operador consultan ocupación e historial y registran ingresos y traslados. El administrador crea, edita, desactiva y da de baja lotes vacíos. Las altas de animales siguen permitiendo fichas sin lote.
- El servicio bloquea el animal y los lotes por ID, verifica el origen actual y el cupo y escribe intervalos y auditoría en una sola transacción. La baja del hato coordina el cierre del intervalo. Los nombres y las relaciones se conservan tras la baja lógica.
- Se verificaron 57 pruebas y 888 aserciones de PHPUnit, así como 72 solicitudes y 204 aserciones de Newman en `bovicontrol_testing`. Incluyen consulta, permisos, capacidad, bajas, cierre y apertura simultánea de intervalos y reversión ante fallos de auditoría. En el MySQL habitual de pruebas se conservaron los conteos sin migrar ni sembrar.
- Para V04 se levantó MySQL 9.6 aparte en loopback, con directorio propio y un esquema vacío llamado `bovicontrol_testing`. Se aplicaron las ocho migraciones y el seeder solo en esa instancia. Se observaron dos conexiones esperando el bloqueo antes de liberarlo en cada carrera. Tanto para el último cupo como para el mismo animal, un ingreso terminó en 201 y el otro en 409. Se comprobó un solo intervalo por escenario y la auditoría de los dos ingresos exitosos. La instancia se detuvo al concluir.
- Para repetir V04 desde PowerShell, ejecutar `pwsh -NoProfile -File tests/Concurrent/validar.ps1`. Si MySQL está instalado en otro lugar, indicar `-Bin` con su carpeta de binarios. El lanzador conserva el directorio local ignorado `storage/framework/testing/v04-*` de cada instancia detenida.

### Postman · etapa 11

- La [colección BoviControl API - ISC305](../postman/README.md) cubre las 21 rutas de API cotejadas con `route:list`. Incluye ocho carpetas, 12 ejemplos ficticios y una plantilla sin valores. Se revisaron las referencias a contraseñas y Bearer. No se guardaron tokens de ejecución.
- El 13 de diciembre se importaron los JSON con Newman 6.2.1. Pasaron 58 solicitudes y 169 aserciones en modo automático y de nuevo desde otro proceso Newman conectado al modo `--postman`. Se observaron 200, 201, 204, 401, 403, 404, 409, 422 y 429. Se corrigió una aserción inicial que confundía el nombre del campo de validación `errors.password` con una credencial.
- Se verificó `bovicontrol_testing` y la reversión de la transacción en cada ejecución. PHPUnit pasó 53 pruebas con 815 aserciones. Quedaron ocho migraciones, tres roles, cinco unidades y cero filas en las otras tablas controladas. Se validaron la sintaxis de Node y PHP y el formato Pint del adaptador. No se ejecutaron migraciones ni seeders.
- Postman Desktop no estaba instalado. Para obtener capturas de la interfaz, importar ambos JSON y ejecutar el Runner con el [procedimiento local](../postman/README.md). La evidencia automatizada cubre el kernel HTTP, sin probar un despliegue externo. Persisten el cotejo de las guías académicas originales y las pruebas de concurrencia independientes ya señaladas.

### Animales y catálogos en Blade y API · etapa 10

- Desde `/hato` el administrador y el operador pueden filtrar, consultar fichas y registrar animales. Se reservan al administrador la edición, la baja y la gestión de razas, categorías y propósitos. El operador puede consultar las opciones activas por API. El facturador queda fuera del hato.
- Las fichas y catálogos comparten servicios, validaciones, autorización y consultas paginadas. El arete es permanente. Las correcciones comprueban ascendientes y crías bajo bloqueo. Las categorías con animales admiten ampliaciones de sexo o edad. Para restringir sus criterios se requiere una categoría nueva por conservación del historial.
- La baja administrativa exige motivo, conserva el registro y cierra la ubicación abierta con la misma fecha UTC. Las dos auditorías comparten operación y transacción. La venta queda para facturación.
- El 13 de diciembre pasaron Pint, `git diff --check` y PHPUnit con 53 pruebas y 815 aserciones. Laravel registró diez rutas Blade y diez de API para el hato. Las diez pruebas añadidas cubren ambos canales, Bearer real de prueba, permisos, filtros, paginación, edición, ciclos indirectos, catálogos, baja y reversión ante fallo de la segunda auditoría.
- Se confirmó `SELECT DATABASE()` en `bovicontrol_testing` antes y después. Se conservaron ocho migraciones, tres roles, cinco unidades y cero registros en usuarios, tokens, auditorías, animales, los tres catálogos, lotes e historial. Sin migraciones ni seeders. Las pruebas de genealogía ejercitan bloqueos en una conexión. La contención entre conexiones independientes no se midió.

### Usuarios y roles · etapa 9b

- En «Usuarios y auditoría», el administrador puede buscar cuentas por nombre, usuario o correo, filtrar por código de rol y estado, consultar el detalle y administrar el acceso. El listado comparte con la API la paginación de 15 cuentas. La auditoría web muestra el origen de cada evento.
- Desde Inicio, cualquier titular activo puede cambiar su contraseña con la clave actual y la nueva confirmada. La operación cierra la sesión actual en Blade, invalida las demás y revoca todos sus tokens. Las pruebas de autenticación ya utilizan `PATCH /api/v1/me/clave` en lugar de la ruta temporal.
- El 13 de diciembre pasaron las 43 pruebas de PHPUnit con 572 aserciones. V03 cubre el alta inicial única, la protección del último administrador, la revocación efectiva y las respuestas 401 y 403, con auditoría sin secretos. También se comprobaron paginación, filtros, altas, roles inactivos y rechazo de credenciales en la URL. Laravel registró 11 rutas de API en total.
- Se verificó `bovicontrol_testing` antes y después de la suite. Permanecieron ocho migraciones, tres roles, cinco unidades y cero usuarios, tokens, auditorías o registros del hato. No se ejecutaron migraciones. Quedan pendientes las evidencias de Postman de la etapa 11 y la prueba con conexiones independientes indicada en 6–8.

### API de autenticación · etapa 9a

- Se habilitaron `POST /api/v1/login`, `GET /api/v1/me` y `POST /api/v1/logout`. El controlador API delega en Autenticacion. UserResource delimita el perfil. El login web y API solo acepta credenciales en el cuerpo de la solicitud.
- El 13 de diciembre pasaron Pint y PHPUnit con 36 pruebas y 457 aserciones. Se verificaron las cuatro rutas API y sus middleware con `route:list --path=api -vv`. Las pruebas HTTP usan los endpoints de autenticación reales, incluido el rechazo de tokens revocados, caducados, inválidos y de sesiones web sin Bearer. Se verificaron los límites y su recuperación, los campos de respuesta y la auditoría.
- El esquema verificado fue `bovicontrol_testing`. Se conservaron ocho migraciones, tres roles, cinco unidades y cero usuarios, tokens, auditorías y registros del hato. No se ejecutaron migraciones. La prueba de cambio de contraseña sigue usando una ruta temporal hasta 9b. Queda pendiente la evidencia en Postman de la etapa 11.

### Autenticación, auditoría y revocación · etapas 6–8

- La web ya utiliza Autenticacion. Las rutas de prueba ejercitan emisión y cierre individual de tokens. El servicio Acceso revoca tokens y rota la firma de sesión al cambiar rol, estado o contraseña. La operación de cambio de clave exige la contraseña actual del titular y confirmación de la nueva. Su interfaz queda para 9b.
- Se verificó el destino local, se revisaron el estado y el SQL simulado y se aplicó únicamente la migración 08 en `bovicontrol_ensayo` para permitir la revocación desde Blade. Las pruebas se ejecutaron exclusivamente en `bovicontrol_testing`.
- El 13 de diciembre PHPUnit pasó 34 pruebas con 507 aserciones. Se comprobaron los tres orígenes, intentos de suplantar datos de auditoría, expiración, cierre individual, revocación por cada causa, conservación de tokens ajenos y reversión ante fallos de auditoría. Se intercaló una desactivación y reactivación entre la lectura y el bloqueo en una misma conexión. Queda por comprobar la concurrencia con conexiones independientes.
- Antes y después de la suite se observaron ocho migraciones, tres roles, cinco unidades y cero usuarios, tokens, auditorías y registros del hato. No se modificaron las referencias ni las migraciones existentes.

La validación de Postman prevista para acceso y hato se realizó en la etapa 11. Ver los [criterios de cierre](IMPLEMENTACION.md).

### Infraestructura REST y Sanctum · etapas 4–5

- Composer añadió únicamente `laravel/sanctum` 4.5.0. Se verificaron el descubrimiento del paquete, `composer validate --no-check-publish`, Pint y la ruta pública `GET /api/v1`. No hay endpoints de autenticación ni de negocio publicados en esta etapa.
- Se revisó el SQL simulado y se aplicó solo la migración 08 en `bovicontrol_testing`. El estado pasó de siete a ocho migraciones aplicadas. La huella SHA-256 de los 27 resultados de `SHOW CREATE TABLE` coincidió antes y después. No se migró `bovicontrol_ensayo` ni se tocó Workbench.
- PHPUnit pasó 24 pruebas con 400 aserciones. Las siete nuevas cubren versión, JSON, rechazo de acceso web sin Bearer, hash, expiración, cuentas y roles inactivos, límites y aislamiento por usuario. Se usaron rutas temporales de PHPUnit y tokens de prueba reales de Sanctum. Al terminar quedaron cero tokens, usuarios, auditorías y registros del hato. Se conservaron tres roles y cinco unidades.

### Revalidación del avance web

El 12 de diciembre se revisó `bb3f2b3` con árbol limpio. La suite `php vendor/bin/phpunit --no-progress --do-not-cache-result` pasó con 17 pruebas y 214 aserciones, incluidas las siete de hato. Se verificó `SELECT DATABASE()` en `bovicontrol_testing` antes y después. Se conservaron siete migraciones, tres roles, cinco unidades y cero filas en usuarios, auditorías y las cuatro tablas del hato. No se ejecutaron migraciones ni seeders. Esta verificación cubre el código web existente.

### Hato y animales

- Desde Inicio → Hato y animales → Gestionar catálogos, el administrador crea y activa o desactiva razas, categorías y propósitos productivos. Se requiere una opción activa de cada tipo para registrar animales. La finca define sus propios catálogos.
- La política adoptada permite al administrador y al operador registrar y consultar animales en `/hato`. El facturador no accede a estas rutas. La consulta incluye búsqueda por arete o alias, paginación y fichas desplegables.
- El arete es único de por vida. La clasificación usa el sexo y, si se conoce el nacimiento, los meses cumplidos al día local de registro, con mínimo incluido y máximo excluido. El peso opcional admite seis decimales y debe ser positivo. Solo se vinculan progenitores existentes, bloqueados en orden de ID, de sexo compatible y nacidos antes de la cría si se conocen ambas fechas. El alta no permite modificar animales anteriores.
- Acceso y hato comparten el servicio de auditoría. El alta y los cambios de catálogo se revierten si falla la escritura de auditoría. No se modificó el esquema ni se cargaron datos de ejemplo en la aplicación.
- Pint y PHPUnit pasaron con 17 pruebas y 214 aserciones. Se probaron permisos, catálogos, registro, búsqueda, límites de edad en hora de finca, genealogía, peso, arete tras baja lógica y reversión por fallo de auditoría. V02 comprobó en MySQL el rechazo de FK inválida, duplicado, NULL prohibido y peso fuera del CHECK. Tras la suite quedaron vacías las cuatro tablas del hato, users y auditorias en `bovicontrol_testing`.

### Acceso y auditoría

- La conexión local usa `bovicontrol_ensayo`. PHPUnit usa `bovicontrol_testing`. Ambos se crearon vacíos en MySQL local y recibieron las siete migraciones, tres roles y cinco unidades. Sesiones y caché de archivo, cola síncrona. Las credenciales quedan en el `.env` ignorado por Git.
- Si aún no existe un administrador, ejecutar una sola vez `php artisan bovicontrol:crear-admin` en una terminal interactiva tras verificar el destino. El comando solicita nombre, usuario, correo y contraseña oculta con confirmación (mínimo 12 caracteres, máximo 72 bytes). Con `php artisan serve`, abrir `/` para iniciar sesión y gestionar las demás cuentas desde «Usuarios y auditoría».
- El acceso valida cuenta y rol, limita el ingreso a seis intentos por minuto por IP y regenera la sesión. Cambiar estado o rol rota el token de la cuenta y revoca las sesiones al siguiente acceso, incluso tras reactivarla. El último administrador activo está protegido. Auditoría de altas, ingresos, fallos, salidas, revocaciones y cambios con UUID y sin credenciales. La vista administrativa muestra los 20 eventos más recientes en hora local.
- Pint aplicado. PHPUnit pasó 10 pruebas con 108 aserciones, incluidas alta inicial única, CSRF, intentos fallidos, permisos de administrador y operador, cambios auditados, protección del último administrador, sesiones revocadas y cuentas o roles inactivos. Al terminar se verificaron cero usuarios y cero auditorías en ambos esquemas.

### Validación de migraciones

- En MySQL temporal (`127.0.0.1:34391`) se verificaron el directorio aislado, el esquema vacío `bovicontrol_migrations_test` y la sesión de Laravel en UTC. La instancia se cerró y se eliminó al finalizar.
- `php -l` pasó en las siete migraciones, ambos seeders y la configuración de base de datos. `php artisan migrate` instaló las siete. `migrate:status` mostró las siete en el lote 1 y el segundo `migrate` devolvió `Nothing to migrate`.
- Los nombres y el orden de las 317 columnas de las 27 tablas del SQL coinciden con el diccionario físico del Word (§2.8). Se cargó el SQL corregido en `bc_baseline` cambiando solo el nombre del esquema en memoria. Los 27 resultados de `SHOW CREATE TABLE` coincidieron con Artisan, excluyendo el contador AUTO_INCREMENT. Se confirmaron 27 tablas InnoDB, 27 PK, 90 FK, 50 CHECK activos, 132 índices secundarios y tres columnas generadas STORED. Laravel agregó únicamente `migrations`.
- Dos ejecuciones de `php artisan db:seed --class=BoviControlCatalogosSeeder` y una de `php artisan db:seed` conservaron en cada pasada los tres códigos de rol y las cinco unidades (G, KG, L, ML, UND), sin duplicados y con cero usuarios.
- `php artisan migrate:rollback` dejó solo `migrations` vacía. La reinstalación reprodujo las 27 definiciones y todos los conteos.

### Referencia de Workbench

La primera comparación con Workbench confirmó 679 elementos de metadatos coincidentes. El bloqueo de conexión de la entrega basal (errores 2003 y 1045) quedó resuelto con las credenciales locales. Las 27 definiciones de `SHOW CREATE TABLE` de `bovicontrol_db` se consultaron en solo lectura y coincidieron con ambos esquemas nuevos, excluyendo los contadores AUTO_INCREMENT.

## Entorno y convenciones

- Laravel 13, PHP 8.4, Composer, MySQL y Blade.
- Hora local de finca `America/Tegucigalpa`. Guardar instantes de la aplicación en UTC.
- Importes y cantidades en decimales. HNL para facturación académica.
- Roles iniciales `administrador`, `operador` y `facturador`.
- Referencias de curso: Guía Básica API III Unidad ISC305 y Guía Seguridad API Laravel Sanctum. El documento Word localiza las secciones utilizadas.
