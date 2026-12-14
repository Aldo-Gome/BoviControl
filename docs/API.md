# Infraestructura REST y Sanctum

Estado del 13 de diciembre de 2026. Implementación verificada hasta 9b. Quedan pendientes los pasos 10 y 11. Ver el [orden de trabajo](IMPLEMENTACION.md), el [estado comprobado](PROYECTO.md) y las [reglas de persistencia](BASE_DE_DATOS.md).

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

Además de 401 y 429, se espera 403 al carecer del permiso, 404 para una cuenta o rol inexistente, 409 al intentar dejar el sistema sin administrador activo y 422 ante errores de validación. El conjunto de pruebas de acceso, autenticación y [administración](../tests/Feature/Api/V1/UsuariosTest.php) cubre V03. Las evidencias de Postman siguen pendientes.

## 10–11 · Cierre de acceso y hato antes de lotes

| Avance y objetivo | Archivos previstos y dependencias | Riesgo y aceptación esperada |
| --- | --- | --- |
| 10. CRUD de animales y catálogos | Tras 9b, Hato, modelos y relaciones, consultas, Form Requests, Policies, controladores Blade y API, vistas, recursos y pruebas | Compartir búsqueda, filtros y paginación en servidor. Devolver recursos desde altas y cambios. Verificar permisos y paridad, arete permanente, genealogía acíclica bajo bloqueo y catálogos desactivables. La baja exige motivo y cierre transaccional de cualquier ubicación abierta. No implementar borrado físico ni ventas en este flujo |
| 11. Evidencias de Postman | Tras validar las rutas anteriores, colección y plantilla de entorno en `postman/`, con instrucciones de ejecución | Importar en un entorno limpio, ejecutar solo contra pruebas y verificar respuestas y ausencia de secretos en archivos exportados |

La colección se llamará **BoviControl API - ISC305**. Organizar por autenticación, usuarios, roles, animales y catálogos. Añadir después cada módulo con su entrega. Usar una URL base de pruebas, variables locales para credenciales y token temporal, autenticación Bearer heredada salvo login, ejemplos ficticios, captura del token al ingresar y limpieza al salir.

Comprobar 200 en consultas, 201 en altas, 204 al cerrar sesión, 401 sin credenciales válidas, 403 sin permiso, 404 para recursos inexistentes, 409 en conflictos de negocio, 422 para validación y 429 por exceso de solicitudes, según corresponda. Registrar resultados reproducibles sin guardar secretos. No iniciar potreros hasta revisar la colección, la suite de ambos canales y los criterios de cierre del plan.
