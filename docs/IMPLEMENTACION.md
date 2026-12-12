# Plan de implementación

## Completada · instalación basal

Las siete migraciones de BoviControl sustituyen las del esqueleto. Solo la primera crea `users`. El seeder predeterminado delega en `BoviControlCatalogosSeeder`. La instalación, la paridad con el SQL basal, la repetición del seeder, el rollback y la reinstalación pasaron en MySQL aislado. Ver [resultados y limitación de acceso a Workbench](PROYECTO.md).

Para reproducir la instalación, configurar la conexión local con credenciales privadas siguiendo `.env.example`. Verificar el destino efectivo de Laravel y usar un esquema de ensayo nuevo y vacío. Ejecutar `php artisan migrate` y `php artisan db:seed`. Mantener sesión y caché en archivo y cola síncrona mientras no existan las tablas técnicas de esos drivers.

## Tarea vigente · acceso y auditoría

Implementar inicio y cierre de sesión Blade con `username` y contraseña, sesiones protegidas por CSRF, autorización por rol, desactivación de acceso y auditoría de ingresos, salidas y cambios de rol. Crear el primer administrador por un mecanismo seguro de alta. Sembrar roles y unidades sin introducir usuarios con credenciales conocidas.

La entrega se verifica iniciando sesión como administrador y como operador, intentando acceder a una operación restringida y comprobando la auditoría correspondiente. Revisar también el bloqueo de acceso para cuentas deshabilitadas.

## Orden posterior

Hato y lotes → bodega → alimentación y sanidad → producción lechera → facturación. Incorporar la API REST a medida que se estabilicen los casos de uso. Las pruebas del Word guían la aceptación de cada módulo.
