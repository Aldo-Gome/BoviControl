# BoviControl

BoviControl es un proyecto nuevo de gestión ganadera y facturación académica para ISC305. Implementar en Laravel 13 con PHP 8.4, Blade SSR y MySQL. Usar AgroGestor únicamente como referencia de dominio.

## Antes de implementar

- Leer [Proyecto y estado](docs/PROYECTO.md) y la tarea vigente en [Plan de implementación](docs/IMPLEMENTACION.md).
- Para cambios de datos, leer [Base de datos](docs/BASE_DE_DATOS.md) y consultar el diccionario físico del Word.
- Trabajar en el proyecto nuevo de BoviControl. La carpeta AgroGestor y el esquema `bovicontrol_db` existente en Workbench son referencias. Las migraciones y las pruebas de escritura se ejecutan en un esquema separado de ensayo.
- Confirmar el esquema de destino antes de ejecutar migraciones, seeders o pruebas. Sin autorización expresa no ejecutar `migrate:fresh`, eliminar bases ni realizar operaciones destructivas. Limitar los reinicios y las reversiones de migraciones autorizados al esquema descartable de pruebas.
- La aplicación local usa `bovicontrol_ensayo`. PHPUnit usa exclusivamente `bovicontrol_testing` con migraciones y catálogos ya instalados. Comprobar `SELECT DATABASE()` antes de escribir y revertir los datos de prueba con transacciones.
- Consultar `app/Services/Acceso.php`, `app/Services/Autenticacion.php`, `app/Policies/UserPolicy.php`, `tests/Feature/AccesoTest.php` y `tests/Feature/AutenticacionTest.php`. Usar Autenticacion para ingresos y cierre del token actual. Canalizar cambios de rol, estado y contraseña por Acceso para revocar sesiones y tokens dentro de la transacción. Las rutas privadas Blade usan sesión, CSRF, `auth` y `AccesoVigente`. Las rutas privadas de `/api/v1/` requieren Bearer, `auth:sanctum`, cuenta y rol activos y Policies. Resolver roles por código y conservar al menos un administrador activo.
- Consultar `app/Services/Hato.php`, `app/Policies/AnimalPolicy.php` y `tests/Feature/HatoTest.php` antes de trabajar en lotes o animales. El servicio de dominio llama a `app/Services/Auditoria.php` dentro de la misma transacción con campos explícitamente permitidos. No reutilizar aretes ni editar genealogías sin validar ciclos bajo bloqueo.
- Compartir `app/Services/ConsultaHato.php`, `CatalogosHato.php` y `Genealogia.php` entre Blade y API. Revisar `tests/Feature/Api/V1/HatoTest.php` y [el contrato del hato](docs/API.md). Coordinar futuros movimientos con `Hato::baja`, que bloquea animal, intervalo abierto y lote. Conservar el motivo, la marca UTC y la operación de auditoría común. No usar borrado directo ni tramitar ventas como bajas.
- Para movimientos de lotes, consultar `app/Services/Lotes.php`, `app/Services/Hato.php` y `tests/Feature/LotesTest.php`. Bloquear el animal y serializar cambios de cupo en el lote. Ordenar los lotes por ID en traslados y consultar ocupación con lectura actual dentro de la transacción. Las fechas de los movimientos proceden del servidor. Repetir V04 concurrente con `tests/Concurrent/validar.ps1`, que arranca una instancia MySQL separada y verifica dos conexiones reales antes de liberar los bloqueos.
- Usar las migraciones versionadas como fuente ejecutable. Las siete basales ya se probaron. Evolucionar mediante nuevas migraciones y conservar una sola creación de `users`. Consultar `.env.example` para los drivers y `database/seeders/DatabaseSeeder.php` para los catálogos iniciales sin credenciales.
- Mantener el diseño híbrido SQL y migraciones. No editar migraciones aplicadas. Preferir Schema Builder en las nuevas y documentar cualquier necesidad técnica de SQL directo.
- Antes de cada etapa, presentar objetivo, archivos previstos, dependencias, riesgos, pruebas de aceptación y resultado esperado. Trabajar un avance funcional por vez. Al cierre, actualizar estado, pruebas y siguiente tarea, indicar pendientes y sugerir un commit independiente. El usuario prepara, confirma y publica los cambios. No alterar el área de preparación ni hacer commits.
- Entregar cambios acotados a la tarea activa. Registrar las pruebas ejecutadas, los resultados y cualquier punto pendiente. Si surge una discrepancia entre el Word y las migraciones, explicar su impacto antes de cambiar el diseño.

## Entrega incremental aprobada el 12 de diciembre de 2026

- Desarrollar cada módulo en Blade SSR y API REST con Laravel Sanctum. Revisar el [orden y los criterios de cierre](docs/IMPLEMENTACION.md). No iniciar otro módulo con API pendiente sin excepción justificada y aprobada. Mantener Blade sin React, Vue, Inertia ni SPA independiente.
- Separar controladores web y API. Compartir Eloquent, relaciones, Form Requests, Policies, consultas complejas, cálculos y servicios transaccionales. Extraer solo lo necesario. Devolver desde las escrituras los resultados que consumen Blade y los API Resources.
- Consultar el [contrato de API y Sanctum](docs/API.md) y `tests/Feature/Api/V1/InfraestructuraTest.php`. Agregar las rutas en el grupo `v1` de `routes/api.php`. Usar `throttle:api-login` para login y `api.privada` más Policies en rutas protegidas. Mantener tokens de dos horas, límites de 6 solicitudes de login y 60 protegidas por minuto, revocación efectiva y JSON uniforme. Registrar desde el servidor el origen WEB, API o SISTEMA. Excluir secretos de Git, registros, auditoría y exportaciones.
- Para Postman, consultar [ejecución y aislamiento](postman/README.md). Ampliar `postman/BoviControl.postman_collection.json` con cada módulo. Mantener vacía la plantilla de entorno. Validar con `node postman/validar.cjs` de forma secuencial, sin pruebas paralelas. El adaptador CLI usa una sola transacción en `bovicontrol_testing`. Incluir las tablas nuevas en los conteos de `postman/laravel.php`. No dirigir la colección de escritura a un servidor ordinario ni exportar secretos o respuestas de login.
- Mantener por módulo pruebas web y API y la colección `BoviControl API - ISC305`. Al revisar un avance, distinguir entre código ya probado, trabajo planificado y requisitos académicos pendientes de cotejo.
- Usar `app/Http/Controllers/Api/V1/AutenticacionController.php` y `app/Http/Resources/UserResource.php` como referencia del contrato JSON. Exponer solo campos autorizados por operación. El token en claro se entrega únicamente en el login. Validar el flujo con las rutas publicadas.
- Para cuentas, consultar `app/Services/ConsultaUsuarios.php`, `app/Http/Requests/CredencialesRequest.php` y `tests/Feature/Api/V1/UsuariosTest.php`. Aceptar credenciales solo en el cuerpo. Separar el perfil propio del recurso administrativo. Mantener el cambio de clave personal fuera de la edición de rol y estado.

## Referencias incluidas

- [Diseño integral de base de datos](<referencias/BoviControl - Diseño integral de base de datos.docx>)
- [SQL basal corregido](referencias/bovicontrol_db.sql)
- [Migraciones y seeder de Laravel 13](referencias/bovicontrol_migraciones_laravel13.zip)
