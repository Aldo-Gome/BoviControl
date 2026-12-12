<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE `razas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(80) NOT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_razas_nombre` (`nombre`),
    KEY `ix_razas_created_by` (`created_by`),
    KEY `ix_razas_updated_by` (`updated_by`),
    CONSTRAINT `fk_razas_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_razas_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_razas_estado` CHECK (
        estado IN (0, 1)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `categorias_animales` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(80) NOT NULL,
    `edad_minima_meses` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `edad_maxima_meses` SMALLINT UNSIGNED NULL DEFAULT NULL,
    `sexo_aplicable` ENUM('H', 'M', 'AMBOS') NOT NULL DEFAULT 'AMBOS',
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categorias_animales_nombre` (`nombre`),
    KEY `ix_categorias_animales_created_by` (`created_by`),
    KEY `ix_categorias_animales_updated_by` (`updated_by`),
    CONSTRAINT `fk_categorias_animales_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_categorias_animales_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_categorias_animales_edad` CHECK (
        edad_maxima_meses IS NULL OR edad_maxima_meses > edad_minima_meses
    ),
    CONSTRAINT `ck_categorias_animales_estado` CHECK (
        estado IN (0, 1)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `propositos_productivos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(80) NOT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_propositos_productivos_nombre` (`nombre`),
    KEY `ix_propositos_productivos_created_by` (`created_by`),
    KEY `ix_propositos_productivos_updated_by` (`updated_by`),
    CONSTRAINT `fk_propositos_productivos_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_propositos_productivos_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_propositos_productivos_estado` CHECK (
        estado IN (0, 1)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `lotes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(80) NOT NULL,
    `ubicacion` VARCHAR(200) NULL DEFAULT NULL,
    `capacidad` INT UNSIGNED NOT NULL,
    `tipo` ENUM('POTRERO', 'CORRAL') NOT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `deleted_at` DATETIME(6) NULL DEFAULT NULL,
    `deleted_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_lotes_nombre` (`nombre`),
    KEY `ix_lotes_created_by` (`created_by`),
    KEY `ix_lotes_deleted_by` (`deleted_by`),
    KEY `ix_lotes_updated_by` (`updated_by`),
    CONSTRAINT `fk_lotes_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_lotes_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_lotes_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_lotes_capacidad` CHECK (
        capacidad > 0
    ),
    CONSTRAINT `ck_lotes_estado` CHECK (
        estado IN (0, 1)
    ),
    CONSTRAINT `ck_lotes_baja_logica` CHECK (
        (deleted_at IS NULL AND deleted_by IS NULL)
        OR (deleted_at IS NOT NULL AND deleted_by IS NOT NULL AND estado = 0)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `categorias_insumos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(80) NOT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categorias_insumos_nombre` (`nombre`),
    KEY `ix_categorias_insumos_created_by` (`created_by`),
    KEY `ix_categorias_insumos_updated_by` (`updated_by`),
    CONSTRAINT `fk_categorias_insumos_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_categorias_insumos_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_categorias_insumos_estado` CHECK (
        estado IN (0, 1)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `unidades_medida` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(12) NOT NULL,
    `nombre` VARCHAR(50) NOT NULL,
    `dimension` ENUM('MASA', 'VOLUMEN', 'CONTEO') NOT NULL,
    `factor_base` DECIMAL(18,9) NOT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_unidades_medida_codigo` (`codigo`),
    UNIQUE KEY `uq_unidades_medida_nombre` (`nombre`),
    KEY `ix_unidades_medida_created_by` (`created_by`),
    KEY `ix_unidades_medida_updated_by` (`updated_by`),
    CONSTRAINT `fk_unidades_medida_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_unidades_medida_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_unidades_medida_factor` CHECK (
        factor_base > 0
    ),
    CONSTRAINT `ck_unidades_medida_estado` CHECK (
        estado IN (0, 1)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `tipos_eventos_sanitarios` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(80) NOT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tipos_eventos_sanitarios_nombre` (`nombre`),
    KEY `ix_tipos_eventos_sanitarios_created_by` (`created_by`),
    KEY `ix_tipos_eventos_sanitarios_updated_by` (`updated_by`),
    CONSTRAINT `fk_tipos_eventos_sanitarios_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_tipos_eventos_sanitarios_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_tipos_eventos_sanitarios_estado` CHECK (
        estado IN (0, 1)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::drop('tipos_eventos_sanitarios');

        Schema::drop('unidades_medida');

        Schema::drop('categorias_insumos');

        Schema::drop('lotes');

        Schema::drop('propositos_productivos');

        Schema::drop('categorias_animales');

        Schema::drop('razas');
    }
};
