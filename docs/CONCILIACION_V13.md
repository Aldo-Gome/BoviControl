# Conciliación final y planes de ejecución (V13 y §2.12)

Verificado el 13 de diciembre de 2026 con PHP 8.4.28, Laravel 13.46.0 y MySQL 9.6.0 sobre `bovicontrol_testing` mediante [ConciliacionFinalTest](../tests/Feature/ConciliacionFinalTest.php).

## 1. Consultas reproducibles de conciliación (§2.12)

Todas las consultas deben devolver **0 filas** (cero descuadres):

### Inventario (`insumos` vs `movimientos_inventario`)

```sql
SELECT i.id, i.stock_actual,
       COALESCE(SUM(CASE WHEN m.sentido = 'ENTRADA' THEN m.cantidad ELSE -m.cantidad END), 0) AS calculado
FROM insumos i
LEFT JOIN movimientos_inventario m ON m.insumo_id = i.id
GROUP BY i.id, i.stock_actual
HAVING i.stock_actual <> calculado;
```

### Producción lechera (`entregas_leche` vs `detalles_facturas`)

```sql
SELECT e.id,
       COALESCE(p.producido, 0) AS producido,
       COALESCE(f.aplicado, 0) AS aplicado
FROM entregas_leche e
LEFT JOIN (SELECT entrega_leche_id, SUM(litros_producidos) AS producido FROM detalles_entregas_leche GROUP BY entrega_leche_id) p
    ON p.entrega_leche_id = e.id
LEFT JOIN (SELECT entrega_leche_id, SUM(cantidad) AS aplicado FROM detalles_facturas WHERE tipo = 'LECHE' AND aplicado = 1 GROUP BY entrega_leche_id) f
    ON f.entrega_leche_id = e.id
WHERE COALESCE(f.aplicado, 0) > COALESCE(p.producido, 0);
```

### Animales vendidos (`animales` vs `detalles_facturas`)

```sql
SELECT a.id, a.estado, COUNT(d.id) AS ventas_activas
FROM animales a
LEFT JOIN detalles_facturas d ON d.animal_vendido_id = a.id
GROUP BY a.id, a.estado
HAVING (a.estado = 'VENDIDO' AND ventas_activas <> 1)
    OR (a.estado <> 'VENDIDO' AND ventas_activas <> 0);
```

### Cabecera de facturas y aplicación de líneas

```sql
SELECT f.id
FROM facturas f
LEFT JOIN (
    SELECT factura_id,
           COALESCE(SUM(subtotal), 0) AS s,
           COALESCE(SUM(descuento), 0) AS d,
           COALESCE(SUM(impuesto), 0) AS i,
           COALESCE(SUM(total), 0) AS t,
           COALESCE(SUM(CASE WHEN aplicado = 1 THEN 1 ELSE 0 END), 0) AS apl,
           COUNT(*) AS lineas
    FROM detalles_facturas
    GROUP BY factura_id
) x ON x.factura_id = f.id
WHERE f.subtotal <> COALESCE(x.s, 0)
   OR f.descuento <> COALESCE(x.d, 0)
   OR f.impuesto <> COALESCE(x.i, 0)
   OR f.total <> COALESCE(x.t, 0)
   OR (f.estado = 'EMITIDA' AND COALESCE(x.apl, 0) <> COALESCE(x.lineas, 0))
   OR (f.estado <> 'EMITIDA' AND COALESCE(x.apl, 0) <> 0);
```

### Pagos netos (`facturas` vs `pagos_facturas`)

```sql
SELECT f.id, f.estado, f.total,
       COALESCE(SUM(CASE WHEN p.tipo = 'COBRO' THEN p.monto ELSE -p.monto END), 0) AS neto
FROM facturas f
LEFT JOIN pagos_facturas p ON p.factura_id = f.id
GROUP BY f.id, f.estado, f.total
HAVING neto < 0
    OR (f.estado = 'EMITIDA' AND neto > f.total)
    OR (f.estado = 'ANULADA' AND neto <> 0);
```

## 2. Planes de ejecución `EXPLAIN` observados (V13)

| Área | Consulta verificada | Índice utilizado por MySQL 9.6.0 |
| --- | --- | --- |
| Inventario | `SELECT * FROM movimientos_inventario WHERE insumo_id = ? ORDER BY fecha, id` | `ix_movimientos_inventario_insumo_id_fecha_id` |
| Cartera | `SELECT * FROM pagos_facturas WHERE factura_id = ? ORDER BY fecha, id` | `ix_pagos_facturas_factura_id_fecha_id` |
| Historial | `SELECT * FROM historial_lotes WHERE animal_id = ? AND fecha_salida IS NULL` | `ix_historial_lotes_animal_id_fecha_ingreso` |
| Auditoría | `SELECT * FROM auditorias WHERE modulo = 'FACTURACION' ORDER BY created_at DESC, id DESC LIMIT 20` | `ix_auditorias_modulo_created_at` |
| Leche | `SELECT * FROM detalles_facturas WHERE entrega_leche_id = ? AND aplicado = 1` | `ix_detalles_facturas_entrega_leche_id_aplicado` |

## 3. Matriz de verificación V01–V13

- **V01**: Paridad de las 27 tablas funcionales y migraciones basales verificada.
- **V02**: Restricciones `FK`, `UNIQUE`, `NOT NULL` y `CHECK` del hato verificadas en MySQL.
- **V03**: Alta inicial única, último administrador, revocación de sesión/Bearer, `401`/`403` y auditoría sin secretos verificados.
- **V04**: Competencia por último cupo y doble intervalo verificados con dos conexiones reales en MySQL aislado (`tests/Concurrent/validar.ps1`).
- **V05**: Conversiones `G`→`KG`, rechazo de cruces de dimensión, agotamiento y reversos de bodega verificados.
- **V06**: Confirmación única de alimentación, rollback ante fallo intermedio y anulación con contrapartidas verificados.
- **V07**: Sanidad con medicamento, sin insumo y rechazo de dosis cero verificados.
- **V08**: Rechazo de ordeño vacío, vaca duplicada en turno y anulación de entrega ya facturada verificados.
- **V09**: Facturación parcial de dos entregas de leche y competencia por últimos litros verificados.
- **V10**: Venta de ganado (`UND` y `KG`), rechazo de segunda venta vigente, anulación con retorno físico y reventa con nuevo número verificados.
- **V11**: Correlativos únicos, reintento idempotente con `clave_emision` y rollback completo ante fallo previo al commit verificados.
- **V12**: Ejemplo numérico de §2.6 (`242.00`), pago parcial, sobrepago `409`, reverso único `409` y rechazo de anulación con cobro neto positivo verificados.
- **V13**: Conciliación de los cinco dominios sin descuadres y planes `EXPLAIN` con uso de índices verificados en `ConciliacionFinalTest`.
