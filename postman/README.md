# BoviControl API - ISC305

La [colección v2.1](BoviControl.postman_collection.json) y la [plantilla de entorno](Testing.postman_environment.json) se ejecutan juntas en una iteración por grupo de pruebas. Ver el [contrato de las 96 rutas](../docs/API.md). El primer GET verifica que el adaptador transaccional respondió antes de habilitar las demás solicitudes.

## Ejecución automática desde la raíz

Se necesitan PHP 8.4 con dependencias de Composer, Node.js con npm y el MySQL local de pruebas instalado según [Base de datos](../docs/BASE_DE_DATOS.md). Usar la conexión privada local sin caché de configuración. Se requieren las diez migraciones, los tres roles activos, las cinco unidades y cero usuarios en `bovicontrol_testing`. No ejecutar otras pruebas simultáneamente.

Instalar Newman una vez en la carpeta ignorada de pruebas. En Windows se puede usar `npm.cmd`.

```sh
npm install --prefix storage/framework/testing/postman --no-save --package-lock=false --ignore-scripts --no-audit --no-fund newman@6.2.1
node postman/validar.cjs
node postman/validar.cjs --bodega
node postman/validar.cjs --bitacoras
node postman/validar.cjs --leche
node postman/validar.cjs --facturacion
node postman/validar.cjs --leche-semanal
```

El ejecutor abre un puerto temporal en 127.0.0.1 y genera en memoria un administrador de prueba y una clave aleatoria. Newman importa los dos JSON en un proceso limpio. La regresión registra 72 solicitudes y 204 aserciones. Bodega registra 33 solicitudes y 92 aserciones. Alimentación y sanidad registra 42 solicitudes y 111 aserciones. Producción lechera registra 36 solicitudes y 91 aserciones. Facturación histórica registra 39 solicitudes y 94 aserciones. Leche semanal registra 35 solicitudes y 86 aserciones. La fecha del corte semanal se fija solo en el adaptador transaccional. Ejecutar cada comando por separado para usar un administrador y una ventana de limitación propios. Todos deben terminar con cero fallos y rollback confirmado. Un error de ejecución, una solicitud omitida o una comprobación fallida producen una salida distinta de cero.

## Postman Desktop

1. Importar ambos JSON en un espacio local sin sincronización. Seleccionar **BoviControl ISC305 · Testing**. Mantener vacíos los valores compartidos. No guardar respuestas reales como ejemplos ni exportar el entorno poblado.
2. Preparar el Collection Runner con una iteración, sin demoras, sin persistir variables ni respuestas. Para regresión seleccionar 01–08 y 14. Para bodega seleccionar 01, 09 y 14. Para alimentación y sanidad seleccionar 01, 10 y 14. Para producción lechera seleccionar 01, 11 y 14. Para facturación histórica seleccionar 01, 12 y 14 y arrancar con `--postman --facturacion`. Para leche semanal seleccionar 01, 13 y 14 y arrancar con `--postman --leche-semanal`. Iniciar un adaptador nuevo para cada grupo. Mantener desactivada la redirección automática. Usar el cliente local, sin proxy para 127.0.0.1.
3. Desde la raíz en PowerShell 7 ejecutar el bloque siguiente. Elegir una clave **desechable** de 16 a 64 caracteres entre letras ASCII, números, guion y guion bajo. Usar esa misma clave solo en el valor local secreto de `password`.

```powershell
$env:BOVI_POSTMAN_CLAVE = Read-Host 'Clave temporal de prueba' -MaskInput
try {
    node postman/validar.cjs --postman
} finally {
    Remove-Item Env:BOVI_POSTMAN_CLAVE -ErrorAction SilentlyContinue
}
```

4. Copiar de la terminal los valores locales de `base_url`, `username` y `prueba`. Esta última variable identifica la ejecución local mediante la cabecera `X-Bovi-Prueba`. Iniciar el Runner antes de que transcurran tres minutos. Para regresión, completar los siete intentos de login de ese flujo en el mismo minuto de limitación.
5. Al terminar pulsar Enter en la terminal y comprobar el rollback. El adaptador se cierra automáticamente a los tres minutos. Vaciar los cuatro valores locales y limpiar el historial de solicitudes de prueba. Para repetir, iniciar otra ejecución desde cero. Si falla el primer GET o se omiten solicitudes, revisar el entorno y reiniciar el adaptador.

## Cobertura

| Carpetas | Evidencia |
| --- | --- |
| 01 y 11 · Autenticación | Versión, 401 sin autorización, login Bearer de dos horas, perfil, logout 204 y rechazo del token cerrado |
| 02 · Roles | Tres códigos iniciales, detalle y 404 |
| 03 · Usuarios | Último administrador 409, creación 201, consulta paginada, 403 del operador y revocación al cambiar clave, rol y estado |
| 04 · Límite | Cuenta inactiva 401, validación 422 y séptimo login 429 con Retry-After. El límite protegido de 60 se prueba en PHPUnit |
| 05 y 08 · Catálogos | Alta, edición, consulta, filtros, desactivación y reactivación de razas, categorías y propósitos |
| 07 · Potreros y lotes | Alta y edición, ocupación, ingreso, traslado, historial y baja de lote vacío |
| 09 · Bodega e insumos | Catálogos, ficha, apertura, compra, ajuste, libro, saldos, baja con historial preservado y reversos de apertura, compra y ajuste |
| 10 · Alimentación y sanidad | Borradores, confirmación única, catálogo, consumo convertido, atención sin insumo, anulación, contrapartidas y conciliación |
| 11 · Producción lechera | Borradores, rechazo de macho y entrega vacía (V08), edición, duplicado vigente, confirmación única, anulación, clasificación y carga de vacas del lote de ganado |
| 12 · Facturación | Clientes, series, métodos, productos, borradores HNL (§2.6), emisión (V09/V11), cobros, reversos, anulación (V12) y liberación de leche |
| 06 · Animales | Alta, corrección, filtros, arete permanente, autorreferencia, motivo obligatorio, baja y 404 posterior |

Los ID, las claves auxiliares y los tokens se mantienen en variables de la ejecución. El Bearer principal se hereda de la colección. La cuenta secundaria usa su propio Bearer. El cierre retira el principal y la solicitud siguiente usa su copia revocada una sola vez. Los 12 ejemplos guardados son ficticios.

## Aislamiento y alcance

[validar.cjs](validar.cjs) transporta las peticiones locales al [kernel HTTP de Laravel](laravel.php) por entrada y salida estándar. El adaptador confirma `SELECT DATABASE()` antes de escribir, inicia una transacción externa, reinicia las guardias entre solicitudes y mantiene la caché en memoria para los límites. Al terminar revierte y coteja los conteos de las tablas afectadas. MySQL puede avanzar los contadores AUTO_INCREMENT aun después de la reversión.

No apuntar la colección a `artisan serve`, a ensayo ni a Workbench. La reversión depende de una sola conexión en el adaptador. No se prueban aquí TLS, un servidor de despliegue ni conexiones concurrentes. Los casos negativos son deliberados. Para evidencias conservar únicamente totales, nombres de pruebas y códigos HTTP sin encabezados de autorización, credenciales ni cuerpos de login.
