# Plan de implementación

## Tarea vigente · entrega semanal y facturación de leche

El primer ajuste separa los lotes de ganado de los potreros y corrales. El formulario de ordeño usa los lotes de ganado para cargar las vacas y deja los litros para captura manual. Revisar y registrar este avance antes de cambiar la facturación.

El siguiente avance separará los circuitos de venta de leche y ganado en Blade y API. Registrar una entrega real por período y seleccionar esa entrega desde el circuito de leche para facturar y cobrar. La regla solicitada se interpreta como período local de sábado a viernes inclusive, entrega y cobro el sábado de cierre. La leche del propio sábado entra al período siguiente y se cobra el próximo sábado. Ejemplo: sábado 12 a viernes 18 de diciembre de 2026 se cobra el sábado 19. La leche del sábado 19 corresponde al cierre del sábado 26. Verificar esa interpretación contra el flujo de AgroGestor si está disponible. Diferenciar litros producidos, entregados y facturados. Impedir la duplicación de cobros o facturas aplicadas y preservar folios e historial existentes. Cubrir límites de semana, día de cobro, conciliación y separación de ventas en ambos canales.

## Estado anterior · módulos implementados y conciliación V13 completada

Todos los módulos funcionales (hato, potreros y lotes, bodega e insumos, alimentación y sanidad, producción lechera y facturación) cuentan con Blade SSR, API REST Sanctum, pruebas automatizadas y colección Postman validada con Newman. La conciliación final V13 y los planes `EXPLAIN` quedaron registrados en [CONCILIACION_V13.md](CONCILIACION_V13.md).

Antes de cada etapa presentar objetivo, archivos, dependencias, riesgos, pruebas de aceptación y resultado esperado. Al terminar un avance, registrar resultados y pendientes y proponer un commit independiente para que el usuario lo realice. La revisión documental y las entregas parciales no equivalen al cierre del módulo.

| Orden | Avance | Condición para pasar al siguiente |
| --- | --- | --- |
| 1–3 | Revisar hato, probar en MySQL de pruebas y presentar resultados | Cumplido en `bb3f2b3`, ya registrado por el usuario. [Resultados](PROYECTO.md) |
| 4–5 | Incorporar Sanctum y registrar `/api/v1/` | Cumplido en pruebas. Sanctum 4.5.0, migración 08, versión pública, contrato JSON y suite de 24 pruebas aprobada |
| 6–8 | Compartir autenticación, corregir origen y revocar tokens | Validado con rutas temporales y 34 pruebas de la suite. [Resultados y alcance](PROYECTO.md) |
| 9a | Publicar login, perfil y logout | Cumplido. Flujo HTTP con Bearer real, expiración, errores, límites y auditoría. V03 continúa en 9b |
| 9b | Usuarios y roles | Validado en Blade y API. V03 cubierto por pruebas automatizadas de alta inicial, último administrador, revocación, permisos y auditoría. [Resultados](PROYECTO.md) |
| 10 | CRUD de animales y catálogos en ambos canales | Validado en Blade y API con 53 pruebas de la suite. Incluye filtros, paginación, ciclos, baja, ubicación y reversión por fallo de auditoría. [Resultados](PROYECTO.md) |
| 11 | Consolidar la colección inicial de Postman | Validada con Newman en importación limpia y con cliente independiente. 58 solicitudes, 169 aserciones y rollback confirmado. [Resultados](PROYECTO.md) |
| 12 | Potreros y lotes | Verificado en Blade, API y Postman. Los dos escenarios concurrentes de V04 pasaron en una instancia temporal de MySQL. |
| 13a | Bodega e insumos, primer avance | Catálogos, ficha, apertura, compras, ajustes y libro verificados en Blade y API. V05 aprobado |
| 13b | Reversos de bodega | Validado en Blade, API y Postman. Se conservan originales, contrapartidas y conciliación del saldo. |
| 14a | Bitácoras y confirmaciones | Blade, API y Postman. Confirmación única y rollback de V06 comprobados. V07 aprobado |
| 14b | Anulación de bitácoras | Validada en Blade, API y Postman. V06 completo con contrapartidas exactas y rollback. |
| 15a | Producción lechera, primer avance | Borradores, consulta, disponibilidad derivada y confirmación en Blade, API y Postman. Falta anulación en 15b. |
| 15b | Anulación de producción lechera | Validada en Blade, API y Postman. V08 completo con bloqueo de entregas facturadas y rollback. |
| 16a | Facturación, catálogos y borradores | Clientes, productos, series, métodos y borradores HNL verificados en Blade, API y Postman. Falta emisión (16b) y cobros/anulación (16c). |
| 16b | Emisión de facturas | Correlativo, congelamiento, aplicación de leche (V09), venta de ganado (V10) e idempotencia/rollback (V11) verificados. Falta cobros y anulación (16c). |
| 16c | Cobros, reversos y anulación | Pagos parciales/totales, reversos (V12), anulación de borrador/emitida con retorno y reventa (V10) verificados en Blade, API y Postman. |
| 17 | Conciliación final y V13 | Cero descuadres en los 5 dominios, 5 planes `EXPLAIN` con índices, 97 pruebas PHPUnit y 5 grupos Newman aprobados. |

## Criterios de cierre por módulo

Aplicar según corresponda. Documentar las excepciones y obtener aprobación explícita antes de iniciar otro módulo con la API anterior pendiente.

- [x] Modelos Eloquent y relaciones, servicios compartidos, validaciones, autorización y transacciones.
- [x] Controladores web con vistas Blade y controladores API separados con API Resources.
- [x] CRUD permitido por el dominio, búsqueda, filtros y paginación en servidor para ambos canales.
- [x] Auditoría con origen y campos controlados por el servidor. Secretos excluidos.
- [x] Pruebas automatizadas web y API, incluidos permisos, fallos y casos del Word correspondientes.
- [x] Solicitudes y ejemplos verificados en `BoviControl API - ISC305` y documentación técnica actualizada.
- [x] Resultados revisados y commit independiente por avance funcional realizado por el usuario.

## Completada · instalación basal

Las siete migraciones de BoviControl sustituyen las del esqueleto. Solo la primera crea `users`. El seeder predeterminado delega en `BoviControlCatalogosSeeder`. Se verificaron instalación, paridad con el SQL basal y Workbench, repetición del seeder, rollback y reinstalación. Ver [resultados](PROYECTO.md).

Para reproducir la instalación, configurar la conexión local con credenciales privadas siguiendo `.env.example`. Verificar el destino efectivo de Laravel y usar un esquema de ensayo nuevo y vacío. Ejecutar `php artisan migrate` y `php artisan db:seed`. Mantener sesión y caché en archivo y cola síncrona mientras no existan las tablas técnicas de esos drivers.

## Avance web validado · acceso y auditoría

Se implementaron el alta inicial por Artisan, acceso Blade, administración de usuarios por rol, revocación de sesiones y auditoría. Ver [entorno, alta y pruebas](PROYECTO.md). Para repetir `php vendor/bin/phpunit`, preparar primero `bovicontrol_testing` con las migraciones y catálogos. Las pruebas revierten sus datos.

## Antecedente web · catálogos y registro de animales

Se implementaron los tres catálogos, el alta con progenitores opcionales y la consulta del hato. La suite pasó con 17 pruebas, incluido V02. Ver [alcance, permisos y resultados](PROYECTO.md).

## Reglas de potreros y lotes

Implementar lotes, cupos, ingreso y traslado de animales con historial de ubicación. Comprobar V04 con dos ingresos que compiten por el último cupo y dos intentos de abrir intervalos para un mismo animal. Aplicar bloqueos transaccionales y auditoría. Coordinar la baja administrativa del animal con el cierre de su ubicación y exigir motivo. La venta corresponde a facturación.

## Orden posterior

Bodega → alimentación y sanidad → producción lechera → facturación. Desarrollar Blade, API y Postman juntos en cada módulo. Verificar V05–V12 según corresponda y cerrar con conciliación, planes de ejecución y evidencias de V13 y del apartado 2.12 del Word.
