# Proyecto y estado

## Objetivo

Desarrollar BoviControl para Programación Web ISC305. El sistema registra las operaciones de una finca bovina y emite comprobantes académicos en HNL para ventas de leche y ganado.

El alcance funcional cubre seis módulos: Hato y animales, Potreros y lotes, Bodega e insumos, Alimentación y sanidad, Producción lechera y Facturación. Usuarios, roles y auditoría son transversales. El alcance inicial contempla una finca, una bodega, turnos AM/PM y renderizado del lado servidor con Blade. La API REST se incorpora de forma incremental con Sanctum.

El proyecto reutiliza conocimiento del dominio de AgroGestor como referencia. Las reglas aprobadas y las nuevas implementaciones pertenecen a BoviControl.

## Estado al 12 de diciembre de 2026

Instalación basal completada con PHP 8.4.28, Laravel 13.46.0 y MySQL 9.6.0. Las etapas 2.1–2.12 están en el Word. La siguiente entrega es acceso y auditoría, todavía sin iniciar.

### Validación de migraciones

- En MySQL temporal (`127.0.0.1:34391`) se verificaron el directorio aislado, el esquema vacío `bovicontrol_migrations_test` y la sesión de Laravel en UTC. La instancia se cerró y se eliminó al finalizar. Se usaron variables de proceso. El `.env` local sigue en SQLite.
- `php -l` pasó en las siete migraciones, ambos seeders y la configuración de base de datos. `php artisan migrate` instaló las siete. `migrate:status` mostró las siete en el lote 1 y el segundo `migrate` devolvió `Nothing to migrate`.
- Los nombres y el orden de las 317 columnas de las 27 tablas del SQL coinciden con el diccionario físico del Word (§2.8). Se cargó el SQL corregido en `bc_baseline` cambiando solo el nombre del esquema en memoria. Los 27 resultados de `SHOW CREATE TABLE` coincidieron con Artisan, excluyendo el contador AUTO_INCREMENT. Se confirmaron 27 tablas InnoDB, 27 PK, 90 FK, 50 CHECK activos, 132 índices secundarios y tres columnas generadas STORED. Laravel agregó únicamente `migrations`.
- Dos ejecuciones de `php artisan db:seed --class=BoviControlCatalogosSeeder` y una de `php artisan db:seed` conservaron en cada pasada los tres códigos de rol y las cinco unidades (G, KG, L, ML, UND), sin duplicados y con cero usuarios.
- `php artisan migrate:rollback` dejó solo `migrations` vacía. La reinstalación reprodujo las 27 definiciones y todos los conteos.

### Referencia de Workbench

La comparación anterior con Workbench confirmó 679 elementos de metadatos coincidentes. En esta ejecución se validó la equivalencia con el SQL basal del repositorio. La consulta directa devolvió `ERROR 2003 (HY000): Can't connect to MySQL server on 'localhost:3306' (10013)` en el entorno restringido y, con conexión habilitada, `ERROR 1045 (28000): Access denied for user 'root'@'localhost' (using password: NO)`. Para renovar esa comparación, usar una sesión autorizada de solo lectura y contrastar los 27 `SHOW CREATE TABLE` de `bovicontrol_db` con una instalación de ensayo según [Base de datos](BASE_DE_DATOS.md). La referencia quedó intacta.

## Entorno y convenciones

- Laravel 13, PHP 8.4, Composer, MySQL y Blade.
- Hora local de finca `America/Tegucigalpa`. Guardar instantes de la aplicación en UTC.
- Importes y cantidades en decimales. HNL para facturación académica.
- Roles iniciales `administrador`, `operador` y `facturador`.
- Referencias de curso: Guía Básica API III Unidad ISC305 y Guía Seguridad API Laravel Sanctum. El documento Word localiza las secciones utilizadas.
