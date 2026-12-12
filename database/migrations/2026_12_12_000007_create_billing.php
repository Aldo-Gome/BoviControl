<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE `clientes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(150) NOT NULL,
    `identidad` VARCHAR(25) NULL DEFAULT NULL,
    `rtn` VARCHAR(25) NULL DEFAULT NULL,
    `telefono` VARCHAR(25) NULL DEFAULT NULL,
    `email` VARCHAR(255) NULL DEFAULT NULL,
    `direccion` VARCHAR(255) NULL DEFAULT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `deleted_at` DATETIME(6) NULL DEFAULT NULL,
    `deleted_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_clientes_identidad` (`identidad`),
    UNIQUE KEY `uq_clientes_rtn` (`rtn`),
    KEY `ix_clientes_created_by` (`created_by`),
    KEY `ix_clientes_deleted_by` (`deleted_by`),
    KEY `ix_clientes_nombre` (`nombre`),
    KEY `ix_clientes_updated_by` (`updated_by`),
    CONSTRAINT `fk_clientes_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_clientes_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_clientes_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_clientes_estado` CHECK (
        estado IN (0, 1)
    ),
    CONSTRAINT `ck_clientes_baja_logica` CHECK (
        (deleted_at IS NULL AND deleted_by IS NULL)
        OR (deleted_at IS NOT NULL AND deleted_by IS NOT NULL AND estado = 0)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `productos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(30) NOT NULL,
    `nombre` VARCHAR(120) NOT NULL,
    `tipo` ENUM('LECHE', 'GANADO') NOT NULL,
    `unidad_medida_id` BIGINT UNSIGNED NOT NULL,
    `precio` DECIMAL(18,4) NOT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `deleted_at` DATETIME(6) NULL DEFAULT NULL,
    `deleted_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_productos_codigo` (`codigo`),
    KEY `ix_productos_created_by` (`created_by`),
    KEY `ix_productos_deleted_by` (`deleted_by`),
    KEY `ix_productos_nombre` (`nombre`),
    KEY `ix_productos_tipo_estado` (`tipo`, `estado`),
    KEY `ix_productos_unidad_medida_id` (`unidad_medida_id`),
    KEY `ix_productos_updated_by` (`updated_by`),
    CONSTRAINT `fk_productos_unidad_medida_id` FOREIGN KEY (`unidad_medida_id`) REFERENCES `unidades_medida` (`id`),
    CONSTRAINT `fk_productos_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_productos_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_productos_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_productos_precio` CHECK (
        precio >= 0
    ),
    CONSTRAINT `ck_productos_estado` CHECK (
        estado IN (0, 1)
    ),
    CONSTRAINT `ck_productos_baja_logica` CHECK (
        (deleted_at IS NULL AND deleted_by IS NULL)
        OR (deleted_at IS NOT NULL AND deleted_by IS NOT NULL AND estado = 0)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `metodos_pago` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(25) NOT NULL,
    `nombre` VARCHAR(60) NOT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_metodos_pago_codigo` (`codigo`),
    UNIQUE KEY `uq_metodos_pago_nombre` (`nombre`),
    KEY `ix_metodos_pago_created_by` (`created_by`),
    KEY `ix_metodos_pago_updated_by` (`updated_by`),
    CONSTRAINT `fk_metodos_pago_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_metodos_pago_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_metodos_pago_estado` CHECK (
        estado IN (0, 1)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `series_facturacion` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `prefijo` VARCHAR(16) NOT NULL,
    `correlativo_actual` INT UNSIGNED NOT NULL DEFAULT 0,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_series_facturacion_prefijo` (`prefijo`),
    KEY `ix_series_facturacion_created_by` (`created_by`),
    KEY `ix_series_facturacion_updated_by` (`updated_by`),
    CONSTRAINT `fk_series_facturacion_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_series_facturacion_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_series_facturacion_estado` CHECK (
        estado IN (0, 1)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `facturas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `serie_facturacion_id` BIGINT UNSIGNED NOT NULL,
    `cliente_id` BIGINT UNSIGNED NOT NULL,
    `correlativo` INT UNSIGNED NULL DEFAULT NULL,
    `numero_factura` VARCHAR(32) NULL DEFAULT NULL,
    `moneda` CHAR(3) NOT NULL DEFAULT 'HNL',
    `cliente_nombre` VARCHAR(150) NULL DEFAULT NULL,
    `cliente_documento` VARCHAR(25) NULL DEFAULT NULL,
    `cliente_direccion` VARCHAR(255) NULL DEFAULT NULL,
    `subtotal` DECIMAL(18,2) NOT NULL DEFAULT 0,
    `descuento` DECIMAL(18,2) NOT NULL DEFAULT 0,
    `impuesto` DECIMAL(18,2) NOT NULL DEFAULT 0,
    `total` DECIMAL(18,2) NOT NULL DEFAULT 0,
    `estado` ENUM('BORRADOR', 'EMITIDA', 'ANULADA') NOT NULL DEFAULT 'BORRADOR',
    `emitido_at` DATETIME(6) NULL DEFAULT NULL,
    `emitido_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `clave_emision` CHAR(36) NULL DEFAULT NULL,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `anulado_at` DATETIME(6) NULL DEFAULT NULL,
    `anulado_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `motivo_anulacion` VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_facturas_clave_emision` (`clave_emision`),
    UNIQUE KEY `uq_facturas_numero_factura` (`numero_factura`),
    UNIQUE KEY `uq_facturas_serie_facturacion_id_correlativo` (`serie_facturacion_id`, `correlativo`),
    KEY `ix_facturas_anulado_by` (`anulado_by`),
    KEY `ix_facturas_cliente_id_emitido_at` (`cliente_id`, `emitido_at`),
    KEY `ix_facturas_created_by` (`created_by`),
    KEY `ix_facturas_emitido_by` (`emitido_by`),
    KEY `ix_facturas_estado_emitido_at_id` (`estado`, `emitido_at`, `id`),
    KEY `ix_facturas_updated_by` (`updated_by`),
    CONSTRAINT `fk_facturas_serie_facturacion_id` FOREIGN KEY (`serie_facturacion_id`) REFERENCES `series_facturacion` (`id`),
    CONSTRAINT `fk_facturas_cliente_id` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
    CONSTRAINT `fk_facturas_emitido_by` FOREIGN KEY (`emitido_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_facturas_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_facturas_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_facturas_anulado_by` FOREIGN KEY (`anulado_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_facturas_moneda` CHECK (
        moneda = 'HNL'
    ),
    CONSTRAINT `ck_facturas_montos` CHECK (
        subtotal >= descuento AND descuento >= 0 AND impuesto >= 0
        AND total = subtotal - descuento + impuesto
    ),
    CONSTRAINT `ck_facturas_emision` CHECK (
        (
            estado IN ('EMITIDA', 'ANULADA')
            AND correlativo IS NOT NULL AND correlativo > 0 AND numero_factura IS NOT NULL
            AND cliente_nombre IS NOT NULL
            AND emitido_at IS NOT NULL AND emitido_by IS NOT NULL AND clave_emision IS NOT NULL
        )
        OR (
            estado IN ('BORRADOR', 'ANULADA')
            AND correlativo IS NULL AND numero_factura IS NULL AND cliente_nombre IS NULL
            AND cliente_documento IS NULL AND cliente_direccion IS NULL
            AND emitido_at IS NULL AND emitido_by IS NULL AND clave_emision IS NULL
        )
    ),
    CONSTRAINT `ck_facturas_anulacion` CHECK (
        (estado = 'ANULADA' AND anulado_at IS NOT NULL AND anulado_by IS NOT NULL AND motivo_anulacion IS NOT NULL)
        OR (estado <> 'ANULADA' AND anulado_at IS NULL AND anulado_by IS NULL AND motivo_anulacion IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `detalles_facturas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `factura_id` BIGINT UNSIGNED NOT NULL,
    `producto_id` BIGINT UNSIGNED NOT NULL,
    `tipo` ENUM('LECHE', 'GANADO') NOT NULL,
    `unidad_medida_id` BIGINT UNSIGNED NOT NULL,
    `animal_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `entrega_leche_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `historial_lote_venta_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `descripcion` VARCHAR(200) NOT NULL,
    `cantidad` DECIMAL(18,6) NOT NULL,
    `precio_unitario` DECIMAL(18,4) NOT NULL,
    `subtotal` DECIMAL(18,2) NOT NULL,
    `descuento` DECIMAL(18,2) NOT NULL DEFAULT 0,
    `tasa_impuesto` DECIMAL(7,6) NOT NULL DEFAULT 0,
    `impuesto` DECIMAL(18,2) NOT NULL DEFAULT 0,
    `total` DECIMAL(18,2) NOT NULL,
    `aplicado` TINYINT(1) NOT NULL DEFAULT 0,
    `animal_vendido_id` BIGINT UNSIGNED GENERATED ALWAYS AS (IF(aplicado=1,animal_id,NULL)) STORED,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_detalles_facturas_animal_vendido_id` (`animal_vendido_id`),
    UNIQUE KEY `uq_detalles_facturas_factura_id_animal_id` (`factura_id`, `animal_id`),
    UNIQUE KEY `uq_detalles_facturas_historial_lote_venta_id` (`historial_lote_venta_id`),
    KEY `ix_detalles_facturas_animal_id` (`animal_id`),
    KEY `ix_detalles_facturas_entrega_leche_id_aplicado` (`entrega_leche_id`, `aplicado`),
    KEY `ix_detalles_facturas_producto_id` (`producto_id`),
    KEY `ix_detalles_facturas_unidad_medida_id` (`unidad_medida_id`),
    CONSTRAINT `fk_detalles_facturas_factura_id` FOREIGN KEY (`factura_id`) REFERENCES `facturas` (`id`),
    CONSTRAINT `fk_detalles_facturas_producto_id` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
    CONSTRAINT `fk_detalles_facturas_unidad_medida_id` FOREIGN KEY (`unidad_medida_id`) REFERENCES `unidades_medida` (`id`),
    CONSTRAINT `fk_detalles_facturas_animal_id` FOREIGN KEY (`animal_id`) REFERENCES `animales` (`id`),
    CONSTRAINT `fk_detalles_facturas_entrega_leche_id` FOREIGN KEY (`entrega_leche_id`) REFERENCES `entregas_leche` (`id`),
    CONSTRAINT `fk_detalles_facturas_historial_lote_venta_id` FOREIGN KEY (`historial_lote_venta_id`) REFERENCES `historial_lotes` (`id`),
    CONSTRAINT `ck_detalles_facturas_origen` CHECK (
        (tipo = 'LECHE' AND animal_id IS NULL AND entrega_leche_id IS NOT NULL AND historial_lote_venta_id IS NULL)
        OR (tipo = 'GANADO' AND animal_id IS NOT NULL AND entrega_leche_id IS NULL)
    ),
    CONSTRAINT `ck_detalles_facturas_magnitudes` CHECK (
        cantidad > 0 AND precio_unitario >= 0 AND descuento >= 0 AND descuento <= subtotal
        AND tasa_impuesto >= 0 AND tasa_impuesto <= 1
    ),
    CONSTRAINT `ck_detalles_facturas_calculo` CHECK (
        subtotal = ROUND(cantidad * precio_unitario, 2)
        AND impuesto = ROUND((subtotal - descuento) * tasa_impuesto, 2)
        AND total = subtotal - descuento + impuesto
    ),
    CONSTRAINT `ck_detalles_facturas_aplicado` CHECK (
        aplicado IN (0, 1)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `pagos_facturas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `factura_id` BIGINT UNSIGNED NOT NULL,
    `metodo_pago_id` BIGINT UNSIGNED NOT NULL,
    `tipo` ENUM('COBRO', 'REVERSO') NOT NULL,
    `monto` DECIMAL(18,2) NOT NULL,
    `fecha` DATETIME(6) NOT NULL,
    `referencia` VARCHAR(100) NULL DEFAULT NULL,
    `motivo` VARCHAR(255) NULL DEFAULT NULL,
    `reversa_de_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `clave_operacion` CHAR(36) NOT NULL,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pagos_facturas_clave_operacion` (`clave_operacion`),
    UNIQUE KEY `uq_pagos_facturas_reversa_de_id` (`reversa_de_id`),
    KEY `ix_pagos_facturas_created_by` (`created_by`),
    KEY `ix_pagos_facturas_factura_id_fecha_id` (`factura_id`, `fecha`, `id`),
    KEY `ix_pagos_facturas_metodo_pago_id` (`metodo_pago_id`),
    CONSTRAINT `fk_pagos_facturas_factura_id` FOREIGN KEY (`factura_id`) REFERENCES `facturas` (`id`),
    CONSTRAINT `fk_pagos_facturas_metodo_pago_id` FOREIGN KEY (`metodo_pago_id`) REFERENCES `metodos_pago` (`id`),
    CONSTRAINT `fk_pagos_facturas_reversa_de_id` FOREIGN KEY (`reversa_de_id`) REFERENCES `pagos_facturas` (`id`),
    CONSTRAINT `fk_pagos_facturas_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_pagos_facturas_monto` CHECK (
        monto > 0
    ),
    CONSTRAINT `ck_pagos_facturas_reverso` CHECK (
        (tipo = 'COBRO' AND reversa_de_id IS NULL AND motivo IS NULL)
        OR (tipo = 'REVERSO' AND reversa_de_id IS NOT NULL AND motivo IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::drop('pagos_facturas');

        Schema::drop('detalles_facturas');

        Schema::drop('facturas');

        Schema::drop('series_facturacion');

        Schema::drop('metodos_pago');

        Schema::drop('productos');

        Schema::drop('clientes');
    }
};
