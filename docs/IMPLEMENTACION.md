# Plan de implementación

## Completada · instalación basal

Las siete migraciones de BoviControl sustituyen las del esqueleto. Solo la primera crea `users`. El seeder predeterminado delega en `BoviControlCatalogosSeeder`. Se verificaron instalación, paridad con el SQL basal y Workbench, repetición del seeder, rollback y reinstalación. Ver [resultados](PROYECTO.md).

Para reproducir la instalación, configurar la conexión local con credenciales privadas siguiendo `.env.example`. Verificar el destino efectivo de Laravel y usar un esquema de ensayo nuevo y vacío. Ejecutar `php artisan migrate` y `php artisan db:seed`. Mantener sesión y caché en archivo y cola síncrona mientras no existan las tablas técnicas de esos drivers.

## Completada · acceso y auditoría

Se implementaron el alta inicial por Artisan, acceso Blade, administración de usuarios por rol, revocación de sesiones y auditoría. Ver [entorno, alta y pruebas](PROYECTO.md). Para repetir `php vendor/bin/phpunit`, preparar primero `bovicontrol_testing` con las migraciones y catálogos. Las pruebas revierten sus datos.

## Completada · catálogos y registro de animales

Se implementaron los tres catálogos, el alta con progenitores opcionales y la consulta del hato. La suite pasó con 17 pruebas, incluido V02. Ver [alcance, permisos y resultados](PROYECTO.md).

## Tarea vigente · potreros y lotes

Implementar lotes, cupos, ingreso y traslado de animales con historial de ubicación. Comprobar V04 con dos ingresos que compiten por el último cupo y dos intentos de abrir intervalos para un mismo animal. Aplicar bloqueos transaccionales y auditoría. Coordinar la baja administrativa del animal con el cierre de su ubicación y exigir motivo. La venta corresponde a facturación.

## Orden posterior

Bodega → alimentación y sanidad → producción lechera → facturación. Incorporar la API REST a medida que se estabilicen los casos de uso. Las pruebas del Word guían la aceptación de cada módulo.
