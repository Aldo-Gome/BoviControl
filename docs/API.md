# Infraestructura REST y Sanctum

Estado del 13 de diciembre de 2026. Los pasos 4–8 están implementados. Los pasos 9–11 siguen pendientes. Ver el [orden de trabajo](IMPLEMENTACION.md), el [estado comprobado](PROYECTO.md) y las [reglas de persistencia](BASE_DE_DATOS.md).

## 4–5 · Infraestructura implementada

La única ruta API publicada es `GET /api/v1`. Es pública y devuelve HTTP 200 con `{"data":{"version":"v1"}}`. No expone información del servidor o de la finca. El prefijo `api` viene del registro en `bootstrap/app.php`. El archivo `routes/api.php` agrega `v1` y el prefijo de nombres `api.v1.`.

| Componente | Comportamiento verificado |
| --- | --- |
| `config/sanctum.php`, `config/auth.php` y User | Sanctum 4.5.0, proveedor de usuarios, Bearer sin guard de sesión, dos horas de vigencia global y sin ruta de cookies de SPA |
| `bootstrap/app.php` | El grupo `api.privada` incluye `auth:sanctum`, `CuentaApiActiva` y `throttle:api-protegida`. Añadir las Policies de cada operación al publicar rutas |
| `app/Providers/AppServiceProvider.php` | `throttle:api-login` admite seis solicitudes por IP y minuto. El límite protegido admite 60 por usuario y minuto entre sus tokens |
| `app/Http/ApiExceptionRenderer.php` | Para `api/*` devuelve `message` y, en validación, `errors`, incluso sin Accept. Conserva las cabeceras HTTP pertinentes y oculta las trazas. Blade mantiene su comportamiento |
| `tests/Feature/Api/V1/InfraestructuraTest.php` | Las rutas privadas y de límites se registran solo en la prueba. Se usan tokens reales creados en transacciones revertidas. Falta validar el ciclo con los endpoints de 9a |

La tabla técnica de tokens está instalada en ensayo y pruebas. Ver [estado de la migración 08](BASE_DE_DATOS.md). Las guías originales de ISC305 no están en el repositorio. Sigue pendiente cotejar la evidencia académica exigida con las guías citadas en el Word.

## 6–8 · Autenticación, auditoría y revocación compartidas

**Objetivo.** Mantener una sola regla de acceso para web y API, con credenciales independientes por canal.

**Integración actual.** `Autenticacion::ingresarWeb` devuelve User para iniciar la sesión Blade. `emitirToken` recibe los campos validados de LoginRequest y devuelve NewAccessToken. El controlador de 9a deberá seleccionar solo el token en claro, el vencimiento y los campos públicos del titular. `cerrarToken` recibe el usuario autenticado por Sanctum y elimina únicamente su token actual. La autenticación fallida lanza AuthenticationException, que se traduce a un error de formulario web o a HTTP 401 para API.

**Dependencias.** Paso 5, Policies y gestión web de cuentas. Conservar las validaciones de contraseña y la protección del último administrador.

**Reglas implementadas y cubiertas en `tests/Feature/AutenticacionTest.php`**

1. Compartir validación de credenciales, comprobación de cuenta y rol, actualización de último acceso y eventos de ingreso. Reservar al canal web la regeneración de sesión y CSRF. Emitir el Bearer solo para API. Mantener mensajes genéricos en accesos fallidos y auditarlos fuera de la transacción fallida.
2. Determinar el origen por contexto interno de ejecución. El servidor asigna WEB a Blade, API a rutas REST y SISTEMA a comandos y procesos internos. Sustituir la inferencia basada únicamente en `hasSession()`. Resolver actor, fecha, UUID, entidad, acción y cambios permitidos en servidor. Ignorar cualquier intento de imponerlos desde el cuerpo o las cabeceras.
3. Aplicar expiración de dos horas desde la emisión, sin renovación por uso. Entregar el token en claro solo al emitirlo. Excluirlo junto con contraseñas, hashes y credenciales de respuestas posteriores, logs, auditoría y exportaciones.
4. Revocar únicamente el token presentado en el cierre API. Al desactivar una cuenta, cambiar su rol o su contraseña, revocar todos sus tokens e invalidar sesiones web anteriores. Concentrar esos cambios y su auditoría en la misma transacción. Serializar emisión y revocación para impedir que un ingreso concurrente sobreviva a una desactivación.

**Riesgos.** Divergencia de permisos, sesiones antiguas válidas, pérdida de auditoría o emisión de un token tras revocar la cuenta.

**Aceptación y resultado.** Probar dos tokens por usuario, cierre individual, revocación total por cada causa y rechazo tras reactivar. Verificar que cambios fallidos reviertan datos y auditoría. Comprobar los tres orígenes, incluidos intentos de falsificarlos, y que una cookie web sola no dé acceso a la API. Conservar las pruebas de sesión y CSRF. Completar estas comprobaciones por HTTP en 9a y 9b.

## 9a · Primeros endpoints

**Objetivo.** Validar la integración completa antes de exponer otros recursos.

**Archivos previstos.** `routes/api.php`, controlador de autenticación en `Api/V1`, `UserResource`, pruebas HTTP de autenticación y documentación del contrato.

**Dependencias.** Pasos 4–8. El login recibe `username` y `password`. Las demás solicitudes requieren la cabecera `Authorization: Bearer <token>`.

| Método y ruta | Éxito propuesto | Pruebas de aceptación |
| --- | --- | --- |
| `POST /api/v1/login` | 200 con token, tipo Bearer, vencimiento y perfil público | 401 para credenciales incorrectas o acceso inactivo, 422 para datos inválidos y 429 en la séptima solicitud por minuto desde la misma IP |
| `GET /api/v1/me` | 200 con el perfil y rol del titular | 401 sin token, con token inválido, revocado o vencido. Verificar justo antes y al cumplirse las dos horas |
| `POST /api/v1/logout` | 204 sin cuerpo | 401 al reutilizar el token. Un segundo token independiente conserva acceso |

**Contrato propuesto.** Usar `data` en respuestas con recurso, `links` y `meta` al paginar, `message` para errores y `errors` por campo al validar. Las respuestas 204 no llevan cuerpo. Aplicar 60 solicitudes protegidas por minuto por usuario entre todas las rutas y tokens. Probar 429 en la solicitud 61 y recuperación al renovar la ventana.

**Riesgos y resultado.** Evitar autenticación por cookie, exposición de atributos privados y pruebas que simulen el guard sin validar el token. Ejecutar el flujo completo con tokens emitidos por el login y comprobar los registros de auditoría. El resultado esperado es un ciclo de acceso REST reproducible junto al acceso web.

## 9b–11 · Cierre de acceso y hato antes de lotes

| Avance y objetivo | Archivos previstos y dependencias | Riesgo y aceptación esperada |
| --- | --- | --- |
| 9b. Usuarios y roles | Tras 9a, rutas, controladores y recursos de usuarios y roles, consultas compartidas, Acceso, Form Requests, Policies y pruebas | Evitar escalada de permisos. Cubrir listado, alta, consulta, cambio de rol y estado, cambio seguro de contraseña y consulta de roles por código. Probar 403, último administrador, revocación y V03 |
| 10. CRUD de animales y catálogos | Tras 9b, Hato, modelos y relaciones, consultas, Form Requests, Policies, controladores Blade y API, vistas, recursos y pruebas | Compartir búsqueda, filtros y paginación en servidor. Devolver recursos desde altas y cambios. Verificar permisos y paridad, arete permanente, genealogía acíclica bajo bloqueo y catálogos desactivables. La baja exige motivo y cierre transaccional de cualquier ubicación abierta. No implementar borrado físico ni ventas en este flujo |
| 11. Evidencias de Postman | Tras validar las rutas anteriores, colección y plantilla de entorno en `postman/`, con instrucciones de ejecución | Importar en un entorno limpio, ejecutar solo contra pruebas y verificar respuestas y ausencia de secretos en archivos exportados |

La colección se llamará **BoviControl API - ISC305**. Organizar por autenticación, usuarios, roles, animales y catálogos. Añadir después cada módulo con su entrega. Usar una URL base de pruebas, variables locales para credenciales y token temporal, autenticación Bearer heredada salvo login, ejemplos ficticios, captura del token al ingresar y limpieza al salir.

Comprobar 200 en consultas, 201 en altas, 204 al cerrar sesión, 401 sin credenciales válidas, 403 sin permiso, 404 para recursos inexistentes, 409 en conflictos de negocio, 422 para validación y 429 por exceso de solicitudes, según corresponda. Registrar resultados reproducibles sin guardar secretos. No iniciar potreros hasta revisar la colección, la suite de ambos canales y los criterios de cierre del plan.
