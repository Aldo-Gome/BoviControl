# Infraestructura REST y Sanctum

Estado del 13 de diciembre de 2026. Implementación verificada hasta cobros, reversos y anulación de facturación (16c). Las dos carreras de V04 se comprobaron en MySQL aislado. Ver el [orden de trabajo](IMPLEMENTACION.md), el [estado comprobado](PROYECTO.md) y las [reglas de persistencia](BASE_DE_DATOS.md).

## 4–5 · Infraestructura implementada

La ruta de versión `GET /api/v1` es pública y devuelve HTTP 200 con `{"data":{"version":"v1"}}`. No expone información del servidor o de la finca. El prefijo `api` viene del registro en `bootstrap/app.php`. El archivo `routes/api.php` agrega `v1` y el prefijo de nombres `api.v1.`.

| Componente | Comportamiento verificado |
| --- | --- |
| `config/sanctum.php`, `config/auth.php` y User | Sanctum 4.5.0, proveedor de usuarios, Bearer sin guard de sesión, dos horas de vigencia global y sin ruta de cookies de SPA |
| `bootstrap/app.php` | El grupo `api.privada` incluye `auth:sanctum`, `CuentaApiActiva` y `throttle:api-protegida`. Añadir las Policies de cada operación al publicar rutas |
| `app/Providers/AppServiceProvider.php` | `throttle:api-login` admite seis solicitudes por IP y minuto. El límite protegido admite 60 por usuario y minuto entre sus tokens |
| `app/Http/ApiExceptionRenderer.php` | Para `api/*` devuelve `message` y, en validación, `errors`, incluso sin Accept. Conserva las cabeceras HTTP pertinentes y oculta las trazas. Blade mantiene su comportamiento |
| `tests/Feature/Api/V1/InfraestructuraTest.php` | Se prueban las rutas de 9a, sus límites y los errores JSON. Las pruebas de códigos de error aislados usan rutas temporales |

La tabla técnica de tokens está instalada en ensayo y pruebas. Ver [estado de la migración 08](BASE_DE_DATOS.md). Las guías originales de ISC305 no están en el repositorio. Sigue pendiente cotejar la evidencia académica exigida con las guías citadas en el Word.

## 6–8 · Autenticación, auditoría y revocación compartidas

**Objetivo.** Mantener una sola regla de acceso para web y API, con credenciales independientes por canal.

**Integración actual.** `Autenticacion::ingresarWeb` devuelve User para iniciar la sesión Blade. `emitirToken` recibe los campos validados de LoginRequest y devuelve NewAccessToken. El controlador de 9a selecciona explícitamente los campos de la respuesta. `cerrarToken` recibe el usuario autenticado por Sanctum y elimina únicamente su token actual. La autenticación fallida lanza AuthenticationException, que se traduce a un error de formulario web o a HTTP 401 para API.

**Dependencias.** Paso 5, Policies y gestión web de cuentas. Conservar las validaciones de contraseña y la protección del último administrador.

**Reglas implementadas y cubiertas en `tests/Feature/AutenticacionTest.php`**

1. Compartir validación de credenciales, comprobación de cuenta y rol, actualización de último acceso y eventos de ingreso. Reservar al canal web la regeneración de sesión y CSRF. Emitir el Bearer solo para API. Mantener mensajes genéricos en accesos fallidos y auditarlos fuera de la transacción fallida.
2. Determinar el origen por contexto interno de ejecución. El servidor asigna WEB a Blade, API a rutas REST y SISTEMA a comandos y procesos internos. Sustituir la inferencia basada únicamente en `hasSession()`. Resolver actor, fecha, UUID, entidad, acción y cambios permitidos en servidor. Ignorar cualquier intento de imponerlos desde el cuerpo o las cabeceras.
3. Aplicar expiración de dos horas desde la emisión, sin renovación por uso. Entregar el token en claro solo al emitirlo. Excluirlo junto con contraseñas, hashes y credenciales de respuestas posteriores, logs, auditoría y exportaciones.
4. Revocar únicamente el token presentado en el cierre API. Al desactivar una cuenta, cambiar su rol o su contraseña, revocar todos sus tokens e invalidar sesiones web anteriores. Concentrar esos cambios y su auditoría en la misma transacción. Serializar emisión y revocación para impedir que un ingreso concurrente sobreviva a una desactivación.

**Riesgos.** Divergencia de permisos, sesiones antiguas válidas, pérdida de auditoría o emisión de un token tras revocar la cuenta.

**Aceptación y resultado.** Probar dos tokens por usuario, cierre individual, revocación total por cada causa y rechazo tras reactivar. Verificar que cambios fallidos reviertan datos y auditoría. Comprobar los tres orígenes, incluidos intentos de falsificarlos, y que una cookie web sola no dé acceso a la API. Conservar las pruebas de sesión y CSRF. El cambio de contraseña por HTTP está cubierto en 9b.

## 9a · Contrato de autenticación

Las rutas de [routes/api.php](../routes/api.php) utilizan [AutenticacionController](../app/Http/Controllers/Api/V1/AutenticacionController.php) y [UserResource](../app/Http/Resources/UserResource.php). El ejemplo usa variables locales de Postman. La colección exportable corresponde a la etapa 11.

1. Enviar `POST /api/v1/login` con `Content-Type: application/json` y el siguiente cuerpo. No incluir credenciales en la URL.

   ```json
   {"username":"{{username}}","password":"{{password}}"}
   ```

2. El HTTP 200 contiene `data.token`, `data.token_type` (Bearer), `data.expires_at` (UTC ISO 8601) y `data.user`. Conservar el token solo en la sesión local de pruebas. Expira dos horas después de emitirse.
3. Consultar `GET /api/v1/me` con `Authorization: Bearer {{token}}`. Devuelve HTTP 200 con el mismo perfil bajo `data`. Ejemplo ficticio de respuesta de perfil

   ```json
   {
     "data": {
       "id": 42,
       "name": "Persona de ejemplo",
       "username": "ejemplo",
       "rol": {"codigo": "operador", "nombre": "Operador de finca"}
     }
   }
   ```

4. Enviar `POST /api/v1/logout` con el mismo Bearer. Devuelve HTTP 204 sin cuerpo. Repetir el perfil con ese token debe producir 401. Otro token del titular conserva su vigencia.

El perfil y el cierre exigen `api.privada` y `UserPolicy::sesionPropia`. El servidor obtiene el titular del token. Login y perfil indican `Cache-Control: no-store, private`. El login no inicia una sesión Blade y el cierre API no cierra sesiones web.

| Caso | Respuesta |
| --- | --- |
| Credenciales inválidas, cuenta o rol inactivo, Bearer ausente, inválido, revocado o caducado | 401 con mensaje genérico |
| Datos de login incompletos o inválidos | 422 con `message` y `errors` por campo |
| Séptima solicitud de login por IP en un minuto | 429 con `Retry-After` |
| Solicitud protegida 61 por usuario en un minuto, sumando rutas y tokens | 429 con `Retry-After` |

Para listados paginados mantener `data`, `links` y `meta`. No serializar modelos completos ni incluir secretos en ejemplos, registros o evidencia.

## 9b · Administración de usuarios y consulta de roles

Las siete rutas requieren Bearer vigente, cuenta y rol activos. Solo el titular puede cambiar su propia contraseña. Para las otras seis operaciones se requiere la Policy de administración. La cuenta se desactiva conservando el historial. No se ofrece borrado físico ni edición de los tres roles iniciales.

| Método y ruta | Solicitud y resultado |
| --- | --- |
| `GET /api/v1/usuarios` | 200 con `data`, `links` y `meta`. Orden por username, 15 cuentas por página |
| `GET /api/v1/usuarios/{id}` | 200 con la cuenta solicitada |
| `POST /api/v1/usuarios` | Enviar `name`, `username`, `email`, `rol_id`, `password` y `password_confirmation`. 201 con la cuenta activa y cabecera Location |
| `PATCH /api/v1/usuarios/{id}` | Enviar `rol_id`, `estado` booleano o ambos. 200 con la cuenta resultante. Si cambia el acceso se revocan las sesiones y los tokens de esa cuenta |
| `GET /api/v1/roles` | 200 con los roles ordenados por código |
| `GET /api/v1/roles/{codigo}` | 200 con el rol. Usar su ID para asignarlo si está activo |
| `PATCH /api/v1/me/clave` | Enviar `current_password`, `password` y `password_confirmation` en el cuerpo. 204 sin contenido. Iniciar sesión de nuevo |

Ejemplo de filtros compartidos con Blade

```http
GET /api/v1/usuarios?buscar=finca&rol=operador&estado=0&page=1
```

Los filtros son opcionales. `buscar` busca coincidencias en nombre, usuario o correo. `rol` recibe el código del catálogo y `estado` admite 0 o 1. La cuenta administrativa devuelve `id`, `username`, `name`, `email`, `estado` y `rol`. El rol contiene `id`, `codigo`, `nombre` y `estado`. El perfil de 9a conserva su selección reducida de campos.

La contraseña nueva requiere confirmación, mínimo 12 caracteres, máximo 72 bytes y ser distinta de la actual al cambiarla. Los campos de credenciales se leen solo del cuerpo. Evitar incluirlos en consultas, ejemplos exportados o registros.

Además de 401 y 429, se espera 403 al carecer del permiso, 404 para una cuenta o rol inexistente, 409 al intentar dejar el sistema sin administrador activo y 422 ante errores de validación. El conjunto de pruebas de acceso, autenticación y [administración](../tests/Feature/Api/V1/UsuariosTest.php) cubre V03. La colección de la etapa 11 incluye estos flujos.

## 10 · Animales y catálogos

Todas las rutas usan el prefijo `/api/v1`, Bearer y la Policy de animales. El facturador no tiene acceso. Los resultados individuales se entregan en `data`. Las listas incluyen `data`, `links` y `meta`, con 15 registros por página y `page` desde 1. Las altas devuelven el recurso y la cabecera `Location`.

| Método y ruta | Permiso | Resultado |
| --- | --- | --- |
| GET `/animales` o `/animales/{animal}` | Administrador y operador | 200. Lista o ficha con nombres de catálogos y aretes de progenitores |
| POST `/animales` | Administrador y operador | 201. Alta con arete único permanente |
| PATCH `/animales/{animal}` | Administrador | 200. Corrección parcial de una ficha activa |
| DELETE `/animales/{animal}` | Administrador | 204. Baja lógica con cuerpo JSON `{"motivo":"Retiro administrativo"}`, hasta 255 caracteres |
| GET `/catalogos/{tipo}` o `/catalogos/{tipo}/{id}` | Administrador y operador | 200. El operador solo ve opciones activas |
| POST `/catalogos/{tipo}` | Administrador | 201. Crear opción activa |
| PATCH `/catalogos/{tipo}/{id}` | Administrador | 200. Editar campos o reactivar con `{"estado":true}` |
| DELETE `/catalogos/{tipo}/{id}` | Administrador | 204. Desactivar conservando las referencias |

Los tipos válidos son `razas`, `categorias_animales` y `propositos_productivos`. Filtrar por `buscar` (nombre) y `estado` (0 o 1). Enviar un `nombre` único de hasta 80 caracteres. Para categorías añadir `sexo_aplicable` (H, M o AMBOS), `edad_minima_meses` inclusiva y, opcionalmente, `edad_maxima_meses` exclusiva. Usar `null` para retirar el máximo. Una categoría en uso se puede renombrar, desactivar o ampliar. Reducir el intervalo o restringir el sexo requiere otra categoría.

Para registrar un animal, reemplazar los identificadores del ejemplo por los de opciones activas.

```json
{"arete":"HN-001","sexo":"H","raza_id":1,"categoria_animal_id":2,"proposito_productivo_id":3}
```

Son opcionales `alias`, `fecha_nacimiento` (AAAA-MM-DD), `peso_inicial_kg` positivo de hasta seis decimales, `madre_id` y `padre_id`. Para desvincular un progenitor enviar su campo con `null`. Omitir siempre el arete en PATCH. El servidor controla estado, responsables y auditoría. Buscar por arete o alias con `buscar` y filtrar por `sexo`, `estado` (ACTIVO o VENDIDO) y los tres identificadores de catálogo. Las bajas salen de la consulta y mantienen reservado el arete.

Además de 401, 403 y 429, se espera 404 para recursos ausentes, tipos desconocidos o bajas, 409 ante conflictos de estado o restricciones de una categoría asignada y 422 por datos inválidos, incluidos ciclos, modificación del arete o falta de motivo. Ver [pruebas API](../tests/Feature/Api/V1/HatoTest.php) y [pruebas Blade](../tests/Feature/HatoTest.php).

## 11 · Colección de Postman validada con Newman

La [colección BoviControl API - ISC305](../postman/BoviControl.postman_collection.json) incluye las 96 rutas Laravel publicadas, catorce carpetas y 12 ejemplos ficticios. Importar también la [plantilla vacía](../postman/Testing.postman_environment.json). Seguir las [instrucciones del ejecutor](../postman/README.md) para generar las variables de prueba y revertir los datos. El adaptador local agrega una cabecera de verificación al GET inicial. Esa cabecera solo existe en pruebas.

El flujo captura el Bearer en memoria, usa una segunda cuenta para revocaciones y comprueba que el token cerrado deja de funcionar. Incluye 200, 201, 204, 401, 403, 404, 409, 422 y 429. Los siete intentos de login se ejecutan en orden dentro de la misma ventana. El límite de 60 solicitudes protegidas se verifica en PHPUnit. Agregar a cada módulo sus casos antes del cierre. Ver [resultados y límites de la validación](PROYECTO.md).

## 12 · Potreros y lotes

Las rutas de esta tabla usan `/api/v1` y un token Bearer vigente. Administrador y operador consultan lotes, consultan historial y registran movimientos. Solo el administrador gestiona lotes.

| Método y ruta | Respuesta y reglas |
| --- | --- |
| GET `/lotes` | 200 con paginación y ocupación actual. Filtros `buscar` por nombre o ubicación, `tipo` y `estado` (0 o 1). |
| POST `/lotes` | 201. Recibe nombre único, ubicación opcional, capacidad positiva y tipo `POTRERO` o `CORRAL`. |
| GET `/lotes/{lote}` | 200 con capacidad, ocupación y estado. |
| PATCH `/lotes/{lote}` | 200. Admite cambios parciales y estado booleano. No permite desactivar un lote ocupado ni reducir su capacidad por debajo de la ocupación. |
| DELETE `/lotes/{lote}` | 204. Baja lógica si está vacío. Las referencias al lote se conservan en el historial. |
| GET `/animales/{animal}/ubicaciones` | 200 con historial paginado. Incluye animales dados de baja. |
| POST `/animales/{animal}/ubicaciones` | 201 con cabecera Location. Enviar `lote_id`. Para trasladar incluir `origen_id` y `motivo` de hasta 255 caracteres. |
| GET `/animales/{animal}/ubicaciones/{intervalo}` | 200 si el intervalo pertenece al animal. |

Los movimientos usan la hora UTC del servidor y rechazan con 409 un origen desactualizado, un animal no activo, un destino inactivo o sin cupo y una fecha incompatible con el historial. Una validación de datos devuelve 422. La baja administrativa del animal usa el endpoint de hato y cierra el intervalo actual. Un movimiento fallido conserva el historial previo.

## 13a · Bodega e insumos

Base `/api/v1/bodega`. Administrador y operador pueden consultar. Las escrituras requieren administrador.

| Método y ruta | Contrato |
| --- | --- |
| GET `/unidades` | 200 con las unidades sembradas, dimensión y factor base. |
| GET `/categorias`, GET `/categorias/{id}` | 200 con lista paginada o detalle. |
| POST `/categorias` | 201 con Location. Requiere `nombre` único. |
| PATCH `/categorias/{id}` | 200. Acepta `nombre` y `estado`. Una categoría inactiva conserva sus referencias. |
| GET `/insumos` | 200 con paginación. Filtros `buscar`, `categoria_insumo_id`, `estado` y `bajo_minimo`. Los dos últimos usan 0 o 1. |
| POST `/insumos` | 201 con Location. Requiere `codigo` único, `nombre`, `categoria_insumo_id` y `unidad_medida_id`. Admite `stock_minimo` y `costo_unitario`. El saldo inicial es cero. |
| GET `/insumos/{id}` | 200 con ficha, existencias y campo `baja`. |
| PATCH `/insumos/{id}` | 200 con cambios parciales de ficha y estado. `stock_actual` se calcula mediante movimientos. |
| DELETE `/insumos/{id}` | 204 con baja lógica si el stock es cero. Conserva la ficha y el libro. |
| GET `/insumos/{id}/movimientos`, GET `/insumos/{id}/movimientos/{movimiento}` | 200 con libro paginado o asiento del insumo. Las fechas se expresan en UTC y la cantidad y el costo usan la unidad de stock. |
| POST `/insumos/{id}/movimientos` | 201 con Location. Recibe `origen`, `cantidad`, `unidad_medida_id` de entrada y `clave_operacion` UUID. Para `AJUSTE` exige `sentido` (`ENTRADA` o `SALIDA`) y `observacion` con el motivo. Para `APERTURA` y `COMPRA` el servidor establece `ENTRADA`. |

Enviar magnitudes decimales como cadenas con punto decimal. Una apertura se admite como primer asiento. La unidad de stock puede cambiar hasta el primer asiento. El costo vigente de la ficha se copia al movimiento al registrarlo. Las claves repetidas reciben 409 y no duplican asientos. También se devuelve 409 cuando el saldo sería negativo, el insumo está inactivo o se intenta desactivarlo con existencias. La dimensión incompatible, el conteo fraccionario, el ajuste sin motivo y la conversión que pierde precisión devuelven 422.

El flujo de Postman de bodega se ejecuta con `node postman/validar.cjs --bodega`. La guía incluye las rutas y cómo ejecutar en un entorno transaccional. [Instrucciones de Postman](../postman/README.md).

## 13b · Reversos de bodega

`POST /api/v1/bodega/insumos/{insumo}/movimientos/{movimiento}/reversos` requiere Bearer de administrador. Se envían `motivo` de hasta 500 caracteres y `clave_operacion` UUID. La API devuelve 201 con Location hacia el nuevo asiento. En `data`, el nuevo asiento lleva `origen: REVERSO`, `reversa_de_id` con el identificador original y `observacion` con el motivo.

El reverso conserva el original, copia su cantidad y su costo, invierte el sentido y actualiza el saldo dentro de la misma transacción que la auditoría. Se admiten los orígenes APERTURA, COMPRA y AJUSTE de insumos activos. Los consumos de alimentación y sanidad se revertirán desde sus bitácoras.

Devuelve 404 si el insumo no existe, está dado de baja o el asiento no pertenece al insumo. Devuelve 409 ante un asiento que ya tiene contrapartida, un origen no admitido, un insumo inactivo, una clave repetida o un saldo resultante fuera de rango. Los datos inválidos devuelven 422. El libro conserva ambos asientos para conciliación.

## 14a · Alimentación y sanidad

Las rutas usan `/api/v1`. Administrador y operador registran borradores, consultan y confirman. Solo el administrador gestiona el catálogo de eventos sanitarios.

| Método y ruta | Operación |
| --- | --- |
| GET `/bitacoras/{tipo}` | 200 con listado paginado. Filtrar por `estado` o buscar en la observación mediante `buscar`. |
| POST `/bitacoras/{tipo}` | 201 con Location, cabecera y detalles del borrador. |
| GET `/bitacoras/{tipo}/{id}` | 200 con detalle, fecha UTC y fecha local. |
| PUT `/bitacoras/{tipo}/{id}` | 200. Sustituye cabecera y detalles del borrador. Enviar la lista completa para conservar los detalles. |
| POST `/bitacoras/{tipo}/{id}/confirmar` | 200. Recibe `clave_confirmacion` UUID. Congela los detalles y registra las salidas. |
| GET `/eventos-sanitarios`, GET `/eventos-sanitarios/{id}` | 200 con catálogo paginado o detalle. |
| POST `/eventos-sanitarios`, PATCH `/eventos-sanitarios/{id}` | 201 o 200. El nombre es único. La edición permite activar o desactivar con `estado`. |

El tipo es `alimentacion` o `sanidad`. Enviar `fecha` local de Tegucigalpa en formato `AAAA-MM-DDTHH:mm` con segundos opcionales y, si se requiere, `observacion`. Alimentación requiere `lote_id`. Sanidad requiere `tipo_evento_sanitario_id`. Cada detalle lleva `animal_id`. Para consumos enviar juntos `insumo_id`, `cantidad` decimal positiva y `unidad_medida_id` de captura. La respuesta devuelve la cantidad ya convertida y la unidad de stock. Sanidad admite atenciones sin consumo omitiendo los tres campos y permite `proxima_aplicacion` y `observacion` por detalle.

Confirmar exige al menos un detalle. Alimentación comprueba pertenencia al lote durante el intervalo `[ingreso, salida)` de la fecha de suministro. El stock se evalúa sumando los consumos del mismo insumo. El estado, los asientos, el saldo y la auditoría se confirman en una transacción. Un segundo intento sobre la misma bitácora recibe 409 y conserva el libro; también reciben 409 la edición de una confirmada, la ubicación incompatible y las existencias insuficientes. Las validaciones de entrada devuelven 422.

Ejecutar `node postman/validar.cjs --bitacoras` para comprobar el flujo. El mismo grupo incluye la anulación de bitácoras confirmadas.

## 14b · Anulación de bitácoras confirmadas

`POST /api/v1/bitacoras/{tipo}/{id}/anular` requiere Bearer de administrador. Enviar `motivo` de hasta 255 caracteres. Devuelve 200 con estado `ANULADA`, fecha UTC `anulado_at`, responsable `anulado_by`, `motivo_anulacion` y detalles originales.

Cada salida recibe una entrada `REVERSO` con misma cantidad y costo histórico. Su campo `reversa_de_id` identifica la salida. Las atenciones sin consumo no agregan asientos. Si un insumo consumido se desactivó o se dio de baja tras agotarse, la devolución de stock reactiva su ficha original con auditoría. Bodega, la bitácora y la auditoría se actualizan dentro de la misma transacción.

Una segunda anulación o un borrador reciben 409. También devuelve 409 si faltan salidas trazables, ya hay contrapartidas o el saldo superaría el rango del inventario. Motivo inválido devuelve 422 y acceso sin permiso devuelve 403. La bitácora anulada queda disponible para consulta.

## 15a · Producción lechera

Base `/api/v1/entregas-leche`. Administrador y operador pueden consultar, registrar y editar borradores y confirmar entregas. El facturador recibe 403.

| Método y ruta | Operación |
| --- | --- |
| GET `/entregas-leche` | 200 con listado paginado, producción y disponibilidad. Filtros `lote_id`, `turno`, `estado`, `fecha_desde`, `fecha_hasta`. |
| POST `/entregas-leche` | 201 con Location, cabecera y detalles del borrador. |
| GET `/entregas-leche/{entrega}` | 200 con ficha, producción, litros aplicados, disponibles y detalles por vaca. |
| PUT `/entregas-leche/{entrega}` | 200. Sustituye cabecera y detalles del borrador. |
| POST `/entregas-leche/{entrega}/confirmar` | 200. Recibe `clave_confirmacion` UUID y congela los detalles. |
| POST `/entregas-leche/{entrega}/anular` | 200. Requiere administrador y `motivo` de hasta 255 caracteres. Conserva detalles y rechaza con 409 si hay litros facturados. |

Enviar `fecha` (`AAAA-MM-DD`), `lote_id`, `turno` (`AM` o `PM`) y `detalles` con `animal_id` y `litros_producidos` decimal positivo de hasta seis decimales. El servidor evalúa la pertenencia al lote en `historial_lotes` (`[ingreso, salida)`) según los cortes configurados en `America/Tegucigalpa` (`AM` `05:00:00`, `PM` `15:00:00`). Solo se admiten vacas activas (`sexo = H`, `estado = ACTIVO`) con `fecha_nacimiento <= fecha` si se conoce.

Confirmar exige al menos un detalle, revalida lote, vacas y pertenencia bajo bloqueo, y rechaza con 409 si la entrega no es borrador, si una vaca ya figura en otra entrega confirmada del mismo día y turno, o si la clave ya se utilizó. Una entrega vigente duplicada en `(lote_id, fecha, turno)` también devuelve 409. Las validaciones de entrada devuelven 422. Ejecutar `node postman/validar.cjs --leche` para comprobar el flujo en Postman.

## 16a · Facturación académica (catálogos y borradores)

Base `/api/v1/facturacion`. Administrador y facturador operan clientes y borradores; el operador recibe 403. Solo el administrador crea o edita productos, métodos de pago y series de facturación.

| Método y ruta | Operación |
| --- | --- |
| GET `/clientes`, GET `/clientes/{cliente}` | 200 con lista paginada o ficha del cliente. |
| POST `/clientes`, PATCH `/clientes/{cliente}` | 201 con Location o 200. |
| GET `/productos`, GET `/productos/{producto}` | 200 con lista paginada o ficha del producto. |
| POST `/productos`, PATCH `/productos/{producto}` | 201 con Location o 200 (solo administrador). |
| GET `/metodos-pago`, GET `/metodos-pago/{metodo}` | 200 con lista paginada o detalle. |
| POST `/metodos-pago`, PATCH `/metodos-pago/{metodo}` | 201 con Location o 200 (solo administrador). |
| GET `/series`, GET `/series/{serie}` | 200 con lista paginada o detalle. |
| POST `/series`, PATCH `/series/{serie}` | 201 con Location o 200 (solo administrador). |
| GET `/facturas`, GET `/facturas/{factura}` | 200 con lista paginada o detalle con líneas calculadas. |
| POST `/facturas`, PUT `/facturas/{factura}` | 201 con Location o 200. Crea o reemplaza borrador en HNL. |
| POST `/facturas/{factura}/emitir` | 200. Recibe `clave_emision` UUID, asigna correlativo y número, congela datos, aplica leche y marca ganado `VENDIDO`. Reintento con la misma clave devuelve 200 sin avanzar la serie. |
| POST `/facturas/{factura}/anular` | 200. Recibe `motivo` y opcionalmente `lote_retorno_id`. Borrador se anula sin numeración; emitida exige administrador y cobro neto cero, libera leche y retorna ganado a `ACTIVO`. |
| GET `/facturas/{factura}/pagos`, GET `/facturas/{factura}/pagos/{pago}` | 200 con historial o detalle de pago/reverso. |
| POST `/facturas/{factura}/pagos` | 201 con Location. Registra cobro parcial o total con `metodo_pago_id`, `monto`, `referencia` opcional y `clave_operacion` UUID. Rechaza sobrepago con 409. |
| POST `/facturas/{factura}/pagos/{pago}/reversos` | 201 con Location (solo administrador). Inserta contrapartida `REVERSO` única con `motivo` y `clave_operacion` UUID. |

Ejecutar `node postman/validar.cjs --facturacion` para comprobar el flujo en Postman.

## Lotes de ganado y carga de vacas

- `GET /api/v1/lotes-ganado` y `GET /api/v1/lotes-ganado/{id}` consultan grupos y sus miembros. `POST` en la colección y `PUT` en el detalle los administran. Enviar `nombre`, `estado` y la lista completa `animales` con IDs de animales activos. Crear o editar una clasificación no mueve animales. El listado y la consulta están disponibles al operador y administrador. Las escrituras requieren administrador.
- `GET /api/v1/lotes-ganado/{id}/vacas?fecha=AAAA-MM-DD` devuelve las hembras activas de la clasificación aptas para la fecha. Blade usa la consulta equivalente con sesión para cargar una fila por vaca. Los litros se capturan por animal.
- Para registrar ordeño por clasificación, enviar `lote_ganado_id` en `/api/v1/entregas-leche`. El parámetro `lote_id` se conserva por compatibilidad con la ubicación histórica y es mutuamente excluyente. El listado admite el filtro `lote_ganado_id`. Los casos nuevos se ejecutan con `node postman/validar.cjs --leche`.

## Entregas semanales y venta de ganado

Bajo `/api/v1/facturacion`, con permiso de facturación:

| Ruta | Operación |
| --- | --- |
| GET `/leche/entregas-semanales` y GET `/leche/entregas-semanales/{id}` | Listar y consultar entregas, orígenes de ordeño y facturas relacionadas. |
| POST `/leche/entregas-semanales` | Registrar `fecha_cierre`, `litros_entregados` y `observacion` opcional. Devuelve 201. |
| POST `/leche/entregas-semanales/{id}/facturas` | Crear un borrador con `cliente_id`, `serie_facturacion_id`, `producto_id` de tipo LECHE y precio o tasa opcionales. Los litros vienen de la entrega. Devuelve 201 con Location. |
| GET y POST `/ganado/facturas` | Listar y crear ventas de ganado. El alta recibe el contrato habitual de borrador con líneas GANADO. |

La fecha de cierre es el sábado posterior al último viernes del período. El sábado de cierre se excluye del cálculo de litros. Registrar, crear factura, emitir y cobrar leche semanal requieren que ese sábado sea el día local actual. Se reutilizan los endpoints de emisión, pagos, reversos y anulación. Los reintentos idempotentes ya procesados conservan su resultado. La regla de sábado no cambia los cobros de facturas históricas emitidas sin una entrega semanal.

Devuelve 409 si los litros superan lo disponible, la fecha no es el sábado de cierre, existe otra factura vigente de la semana o se intenta usar leche directa en un borrador de ganado. Una factura semanal toma sus orígenes y cantidades de la entrega registrada. No admite edición de líneas. Para corregir un borrador comercial, anularlo y crear otro mientras corresponda el cierre. Los importes conservan el redondeo de la facturación por línea.

Validar con `node postman/validar.cjs --leche-semanal`. El adaptador de pruebas fija el sábado de la operación sin cambiar el reloj de autenticación.
