<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE `animales` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `arete` VARCHAR(40) NOT NULL,
    `alias` VARCHAR(80) NULL DEFAULT NULL,
    `raza_id` BIGINT UNSIGNED NOT NULL,
    `categoria_animal_id` BIGINT UNSIGNED NOT NULL,
    `proposito_productivo_id` BIGINT UNSIGNED NOT NULL,
    `sexo` ENUM('H', 'M') NOT NULL,
    `fecha_nacimiento` DATE NULL DEFAULT NULL,
    `peso_inicial_kg` DECIMAL(18,6) NULL DEFAULT NULL,
    `madre_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `padre_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `estado` ENUM('ACTIVO', 'VENDIDO', 'BAJA') NOT NULL DEFAULT 'ACTIVO',
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `deleted_at` DATETIME(6) NULL DEFAULT NULL,
    `deleted_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_animales_arete` (`arete`),
    KEY `ix_animales_categoria_animal_id_estado` (`categoria_animal_id`, `estado`),
    KEY `ix_animales_created_by` (`created_by`),
    KEY `ix_animales_deleted_by` (`deleted_by`),
    KEY `ix_animales_estado_arete` (`estado`, `arete`),
    KEY `ix_animales_madre_id` (`madre_id`),
    KEY `ix_animales_padre_id` (`padre_id`),
    KEY `ix_animales_proposito_productivo_id` (`proposito_productivo_id`),
    KEY `ix_animales_raza_id` (`raza_id`),
    KEY `ix_animales_updated_by` (`updated_by`),
    CONSTRAINT `fk_animales_raza_id` FOREIGN KEY (`raza_id`) REFERENCES `razas` (`id`),
    CONSTRAINT `fk_animales_categoria_animal_id` FOREIGN KEY (`categoria_animal_id`) REFERENCES `categorias_animales` (`id`),
    CONSTRAINT `fk_animales_proposito_productivo_id` FOREIGN KEY (`proposito_productivo_id`) REFERENCES `propositos_productivos` (`id`),
    CONSTRAINT `fk_animales_madre_id` FOREIGN KEY (`madre_id`) REFERENCES `animales` (`id`),
    CONSTRAINT `fk_animales_padre_id` FOREIGN KEY (`padre_id`) REFERENCES `animales` (`id`),
    CONSTRAINT `fk_animales_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_animales_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_animales_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_animales_peso` CHECK (
        peso_inicial_kg IS NULL OR peso_inicial_kg > 0
    ),
    CONSTRAINT `ck_animales_progenitores` CHECK (
        madre_id IS NULL OR padre_id IS NULL OR madre_id <> padre_id
    ),
    CONSTRAINT `ck_animales_baja_logica` CHECK (
        (deleted_at IS NULL AND deleted_by IS NULL)
        OR (deleted_at IS NOT NULL AND deleted_by IS NOT NULL AND estado = 'BAJA')
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `historial_lotes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `animal_id` BIGINT UNSIGNED NOT NULL,
    `lote_id` BIGINT UNSIGNED NOT NULL,
    `fecha_ingreso` DATETIME(6) NOT NULL,
    `fecha_salida` DATETIME(6) NULL DEFAULT NULL,
    `motivo_salida` VARCHAR(255) NULL DEFAULT NULL,
    `animal_abierto_id` BIGINT UNSIGNED GENERATED ALWAYS AS (IF(fecha_salida IS NULL,animal_id,NULL)) STORED,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_historial_lotes_animal_abierto_id` (`animal_abierto_id`),
    KEY `ix_historial_lotes_animal_id_fecha_ingreso` (`animal_id`, `fecha_ingreso`),
    KEY `ix_historial_lotes_created_by` (`created_by`),
    KEY `ix_historial_lotes_lote_id_fecha_salida` (`lote_id`, `fecha_salida`),
    KEY `ix_historial_lotes_updated_by` (`updated_by`),
    CONSTRAINT `fk_historial_lotes_animal_id` FOREIGN KEY (`animal_id`) REFERENCES `animales` (`id`),
    CONSTRAINT `fk_historial_lotes_lote_id` FOREIGN KEY (`lote_id`) REFERENCES `lotes` (`id`),
    CONSTRAINT `fk_historial_lotes_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_historial_lotes_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_historial_lotes_cierre` CHECK (
        (fecha_salida IS NULL AND motivo_salida IS NULL)
        OR (fecha_salida IS NOT NULL AND fecha_salida >= fecha_ingreso AND motivo_salida IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `insumos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(30) NOT NULL,
    `nombre` VARCHAR(120) NOT NULL,
    `categoria_insumo_id` BIGINT UNSIGNED NOT NULL,
    `unidad_medida_id` BIGINT UNSIGNED NOT NULL,
    `stock_actual` DECIMAL(18,6) NOT NULL DEFAULT 0,
    `stock_minimo` DECIMAL(18,6) NOT NULL DEFAULT 0,
    `costo_unitario` DECIMAL(18,4) NOT NULL DEFAULT 0,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `deleted_at` DATETIME(6) NULL DEFAULT NULL,
    `deleted_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_insumos_codigo` (`codigo`),
    KEY `ix_insumos_categoria_insumo_id_estado` (`categoria_insumo_id`, `estado`),
    KEY `ix_insumos_created_by` (`created_by`),
    KEY `ix_insumos_deleted_by` (`deleted_by`),
    KEY `ix_insumos_nombre` (`nombre`),
    KEY `ix_insumos_unidad_medida_id` (`unidad_medida_id`),
    KEY `ix_insumos_updated_by` (`updated_by`),
    CONSTRAINT `fk_insumos_categoria_insumo_id` FOREIGN KEY (`categoria_insumo_id`) REFERENCES `categorias_insumos` (`id`),
    CONSTRAINT `fk_insumos_unidad_medida_id` FOREIGN KEY (`unidad_medida_id`) REFERENCES `unidades_medida` (`id`),
    CONSTRAINT `fk_insumos_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_insumos_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_insumos_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_insumos_saldos` CHECK (
        stock_actual >= 0 AND stock_minimo >= 0 AND costo_unitario >= 0
    ),
    CONSTRAINT `ck_insumos_estado` CHECK (
        estado IN (0, 1)
    ),
    CONSTRAINT `ck_insumos_baja_logica` CHECK (
        (deleted_at IS NULL AND deleted_by IS NULL)
        OR (deleted_at IS NOT NULL AND deleted_by IS NOT NULL AND estado = 0)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::drop('insumos');

        Schema::drop('historial_lotes');

        Schema::drop('animales');
    }
};
