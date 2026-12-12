# BoviControl

BoviControl es un proyecto nuevo de gestión ganadera y facturación académica para ISC305. Implementar en Laravel 13 con PHP 8.4, Blade SSR y MySQL. Usar AgroGestor únicamente como referencia de dominio.

## Antes de implementar

- Leer [Proyecto y estado](docs/PROYECTO.md) y la tarea vigente en [Plan de implementación](docs/IMPLEMENTACION.md).
- Para cambios de datos, leer [Base de datos](docs/BASE_DE_DATOS.md) y consultar el diccionario físico del Word.
- Trabajar en el proyecto nuevo de BoviControl. La carpeta AgroGestor y el esquema `bovicontrol_db` existente en Workbench son referencias. Las migraciones y las pruebas de escritura se ejecutan en un esquema separado de ensayo.
- Confirmar el esquema de destino antes de ejecutar migraciones, seeders o pruebas. Limitar las operaciones de reinicio y rollback al esquema descartable designado para pruebas.
- La aplicación local usa `bovicontrol_ensayo`. PHPUnit usa exclusivamente `bovicontrol_testing` con migraciones y catálogos ya instalados. Comprobar `SELECT DATABASE()` antes de escribir y revertir los datos de prueba con transacciones.
- Consultar `app/Services/Acceso.php`, `app/Policies/UserPolicy.php` y `tests/Feature/AccesoTest.php` para los controles de acceso. Las nuevas rutas privadas deben usar `auth` y `AccesoVigente`. Resolver roles por código y conservar al menos un administrador activo.
- Consultar `app/Services/Hato.php`, `app/Policies/AnimalPolicy.php` y `tests/Feature/HatoTest.php` antes de trabajar en lotes o animales. El servicio de dominio llama a `app/Services/Auditoria.php` dentro de la misma transacción con campos explícitamente permitidos. No reutilizar aretes ni editar genealogías sin validar ciclos bajo bloqueo.
- Usar las migraciones versionadas como fuente ejecutable. Las siete basales ya se probaron. Evolucionar mediante nuevas migraciones y conservar una sola creación de `users`. Consultar `.env.example` para los drivers y `database/seeders/DatabaseSeeder.php` para los catálogos iniciales sin credenciales.
- Trabajar una funcionalidad por vez. Al cierre, actualizar el estado, las pruebas y la siguiente tarea en los dos documentos de planificación. Detenerse para revisión sin modificar el área de preparación, hacer commits ni publicar.
- Aplicar Policies, Form Requests y servicios transaccionales en los módulos que los requieran. La web y la futura API comparten las reglas de negocio. Mantener credenciales y secretos fuera del control de versiones y de la auditoría.
- Entregar cambios acotados a la tarea activa. Registrar las pruebas ejecutadas, los resultados y cualquier punto pendiente. Si surge una discrepancia entre el Word y las migraciones, explicar su impacto antes de cambiar el diseño.

## Referencias incluidas

- [Diseño integral de base de datos](<referencias/BoviControl - Diseño integral de base de datos.docx>)
- [SQL basal corregido](referencias/bovicontrol_db.sql)
- [Migraciones y seeder de Laravel 13](referencias/bovicontrol_migraciones_laravel13.zip)
