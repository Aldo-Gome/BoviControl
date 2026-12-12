# Proyecto y estado

## Objetivo

Desarrollar BoviControl para Programación Web ISC305. El sistema registra las operaciones de una finca bovina y emite comprobantes académicos en HNL para ventas de leche y ganado.

El alcance funcional cubre seis módulos: Hato y animales, Potreros y lotes, Bodega e insumos, Alimentación y sanidad, Producción lechera y Facturación. Usuarios, roles y auditoría son transversales. El alcance inicial contempla una finca, una bodega, turnos AM/PM y renderizado del lado servidor con Blade. La API REST se incorpora de forma incremental con Sanctum.

El proyecto reutiliza conocimiento del dominio de AgroGestor como referencia. Las reglas aprobadas y las nuevas implementaciones pertenecen a BoviControl.

## Estado al 12 de diciembre de 2026

Instalación basal, acceso SSR con auditoría y registro del hato completados con PHP 8.4.28, Laravel 13.46.0 y MySQL 9.6.0. Las etapas 2.1–2.12 están en el Word. La siguiente entrega es potreros y lotes.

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
