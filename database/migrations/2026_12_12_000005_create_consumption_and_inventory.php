<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE `bitacoras_alimentacion` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `fecha` DATETIME(6) NOT NULL,
    `lote_id` BIGINT UNSIGNED NOT NULL,
    `observacion` VARCHAR(500) NULL DEFAULT NULL,
    `estado` ENUM('BORRADOR', 'CONFIRMADA', 'ANULADA') NOT NULL DEFAULT 'BORRADOR',
    `clave_confirmacion` CHAR(36) NULL DEFAULT NULL,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `anulado_at` DATETIME(6) NULL DEFAULT NULL,
    `anulado_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `motivo_anulacion` VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bitacoras_alimentacion_clave_confirmacion` (`clave_confirmacion`),
    KEY `ix_bitacoras_alimentacion_anulado_by` (`anulado_by`),
    KEY `ix_bitacoras_alimentacion_created_by` (`created_by`),
    KEY `ix_bitacoras_alimentacion_estado_fecha` (`estado`, `fecha`),
    KEY `ix_bitacoras_alimentacion_lote_id_fecha` (`lote_id`, `fecha`),
    KEY `ix_bitacoras_alimentacion_updated_by` (`updated_by`),
    CONSTRAINT `fk_bitacoras_alimentacion_lote_id` FOREIGN KEY (`lote_id`) REFERENCES `lotes` (`id`),
    CONSTRAINT `fk_bitacoras_alimentacion_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_bitacoras_alimentacion_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_bitacoras_alimentacion_anulado_by` FOREIGN KEY (`anulado_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_bitacoras_alimentacion_confirmacion` CHECK (
        estado = 'BORRADOR' OR clave_confirmacion IS NOT NULL
    ),
    CONSTRAINT `ck_bitacoras_alimentacion_anulacion` CHECK (
        (estado = 'ANULADA' AND anulado_at IS NOT NULL AND anulado_by IS NOT NULL AND motivo_anulacion IS NOT NULL)
        OR (estado <> 'ANULADA' AND anulado_at IS NULL AND anulado_by IS NULL AND motivo_anulacion IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `detalles_alimentacion` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `bitacora_alimentacion_id` BIGINT UNSIGNED NOT NULL,
    `animal_id` BIGINT UNSIGNED NOT NULL,
    `insumo_id` BIGINT UNSIGNED NOT NULL,
    `cantidad` DECIMAL(18,6) NOT NULL,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_detalles_alimentacion_bitacora_alimentacion_id_ani_71f8aeafd4` (`bitacora_alimentacion_id`, `animal_id`, `insumo_id`),
    KEY `ix_detalles_alimentacion_animal_id_created_at` (`animal_id`, `created_at`),
    KEY `ix_detalles_alimentacion_insumo_id` (`insumo_id`),
    CONSTRAINT `fk_detalles_alimentacion_bitacora_alimentacion_id` FOREIGN KEY (`bitacora_alimentacion_id`) REFERENCES `bitacoras_alimentacion` (`id`),
    CONSTRAINT `fk_detalles_alimentacion_animal_id` FOREIGN KEY (`animal_id`) REFERENCES `animales` (`id`),
    CONSTRAINT `fk_detalles_alimentacion_insumo_id` FOREIGN KEY (`insumo_id`) REFERENCES `insumos` (`id`),
    CONSTRAINT `ck_detalles_alimentacion_cantidad` CHECK (
        cantidad > 0
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `bitacoras_sanidad` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `fecha` DATETIME(6) NOT NULL,
    `tipo_evento_sanitario_id` BIGINT UNSIGNED NOT NULL,
    `observacion` VARCHAR(500) NULL DEFAULT NULL,
    `estado` ENUM('BORRADOR', 'CONFIRMADA', 'ANULADA') NOT NULL DEFAULT 'BORRADOR',
    `clave_confirmacion` CHAR(36) NULL DEFAULT NULL,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `anulado_at` DATETIME(6) NULL DEFAULT NULL,
    `anulado_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `motivo_anulacion` VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bitacoras_sanidad_clave_confirmacion` (`clave_confirmacion`),
    KEY `ix_bitacoras_sanidad_anulado_by` (`anulado_by`),
    KEY `ix_bitacoras_sanidad_created_by` (`created_by`),
    KEY `ix_bitacoras_sanidad_estado_fecha` (`estado`, `fecha`),
    KEY `ix_bitacoras_sanidad_tipo_evento_sanitario_id_fecha` (`tipo_evento_sanitario_id`, `fecha`),
    KEY `ix_bitacoras_sanidad_updated_by` (`updated_by`),
    CONSTRAINT `fk_bitacoras_sanidad_tipo_evento_sanitario_id` FOREIGN KEY (`tipo_evento_sanitario_id`) REFERENCES `tipos_eventos_sanitarios` (`id`),
    CONSTRAINT `fk_bitacoras_sanidad_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_bitacoras_sanidad_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_bitacoras_sanidad_anulado_by` FOREIGN KEY (`anulado_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_bitacoras_sanidad_confirmacion` CHECK (
        estado = 'BORRADOR' OR clave_confirmacion IS NOT NULL
    ),
    CONSTRAINT `ck_bitacoras_sanidad_anulacion` CHECK (
        (estado = 'ANULADA' AND anulado_at IS NOT NULL AND anulado_by IS NOT NULL AND motivo_anulacion IS NOT NULL)
        OR (estado <> 'ANULADA' AND anulado_at IS NULL AND anulado_by IS NULL AND motivo_anulacion IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `detalles_sanidad` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `bitacora_sanidad_id` BIGINT UNSIGNED NOT NULL,
    `animal_id` BIGINT UNSIGNED NOT NULL,
    `insumo_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `dosis` DECIMAL(18,6) NULL DEFAULT NULL,
    `proxima_aplicacion` DATE NULL DEFAULT NULL,
    `observacion` VARCHAR(500) NULL DEFAULT NULL,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (`id`),
    KEY `ix_detalles_sanidad_animal_id_created_at` (`animal_id`, `created_at`),
    KEY `ix_detalles_sanidad_bitacora_sanidad_id` (`bitacora_sanidad_id`),
    KEY `ix_detalles_sanidad_insumo_id` (`insumo_id`),
    KEY `ix_detalles_sanidad_proxima_aplicacion` (`proxima_aplicacion`),
    CONSTRAINT `fk_detalles_sanidad_bitacora_sanidad_id` FOREIGN KEY (`bitacora_sanidad_id`) REFERENCES `bitacoras_sanidad` (`id`),
    CONSTRAINT `fk_detalles_sanidad_animal_id` FOREIGN KEY (`animal_id`) REFERENCES `animales` (`id`),
    CONSTRAINT `fk_detalles_sanidad_insumo_id` FOREIGN KEY (`insumo_id`) REFERENCES `insumos` (`id`),
    CONSTRAINT `ck_detalles_sanidad_dosis` CHECK (
        (insumo_id IS NULL AND dosis IS NULL)
        OR (insumo_id IS NOT NULL AND dosis IS NOT NULL AND dosis > 0)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `movimientos_inventario` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `insumo_id` BIGINT UNSIGNED NOT NULL,
    `sentido` ENUM('ENTRADA', 'SALIDA') NOT NULL,
    `cantidad` DECIMAL(18,6) NOT NULL,
    `costo_unitario` DECIMAL(18,4) NOT NULL,
    `fecha` DATETIME(6) NOT NULL,
    `origen` ENUM('APERTURA', 'COMPRA', 'AJUSTE', 'ALIMENTACION', 'SANIDAD', 'REVERSO') NOT NULL,
    `detalle_alimentacion_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `detalle_sanidad_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `reversa_de_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `clave_operacion` CHAR(36) NOT NULL,
    `observacion` VARCHAR(500) NULL DEFAULT NULL,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_movimientos_inventario_clave_operacion` (`clave_operacion`),
    UNIQUE KEY `uq_movimientos_inventario_detalle_alimentacion_id` (`detalle_alimentacion_id`),
    UNIQUE KEY `uq_movimientos_inventario_detalle_sanidad_id` (`detalle_sanidad_id`),
    UNIQUE KEY `uq_movimientos_inventario_reversa_de_id` (`reversa_de_id`),
    KEY `ix_movimientos_inventario_created_by` (`created_by`),
    KEY `ix_movimientos_inventario_insumo_id_fecha_id` (`insumo_id`, `fecha`, `id`),
    CONSTRAINT `fk_movimientos_inventario_insumo_id` FOREIGN KEY (`insumo_id`) REFERENCES `insumos` (`id`),
    CONSTRAINT `fk_movimientos_inventario_detalle_alimentacion_id` FOREIGN KEY (`detalle_alimentacion_id`) REFERENCES `detalles_alimentacion` (`id`),
    CONSTRAINT `fk_movimientos_inventario_detalle_sanidad_id` FOREIGN KEY (`detalle_sanidad_id`) REFERENCES `detalles_sanidad` (`id`),
    CONSTRAINT `fk_movimientos_inventario_reversa_de_id` FOREIGN KEY (`reversa_de_id`) REFERENCES `movimientos_inventario` (`id`),
    CONSTRAINT `fk_movimientos_inventario_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_movimientos_inventario_magnitudes` CHECK (
        cantidad > 0 AND costo_unitario >= 0
    ),
    CONSTRAINT `ck_movimientos_inventario_origen` CHECK (
        (origen = 'ALIMENTACION' AND detalle_alimentacion_id IS NOT NULL
            AND detalle_sanidad_id IS NULL AND reversa_de_id IS NULL)
        OR (origen = 'SANIDAD' AND detalle_alimentacion_id IS NULL
            AND detalle_sanidad_id IS NOT NULL AND reversa_de_id IS NULL)
        OR (origen = 'REVERSO' AND detalle_alimentacion_id IS NULL
            AND detalle_sanidad_id IS NULL AND reversa_de_id IS NOT NULL)
        OR (origen IN ('APERTURA', 'COMPRA', 'AJUSTE')
            AND detalle_alimentacion_id IS NULL AND detalle_sanidad_id IS NULL
            AND reversa_de_id IS NULL)
    ),
    CONSTRAINT `ck_movimientos_inventario_sentido` CHECK (
        (origen NOT IN ('ALIMENTACION', 'SANIDAD') OR sentido = 'SALIDA')
        AND (origen NOT IN ('APERTURA', 'COMPRA') OR sentido = 'ENTRADA')
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::drop('movimientos_inventario');

        Schema::drop('detalles_sanidad');

        Schema::drop('bitacoras_sanidad');

        Schema::drop('detalles_alimentacion');

        Schema::drop('bitacoras_alimentacion');
    }
};
