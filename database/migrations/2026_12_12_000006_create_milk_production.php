<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE `entregas_leche` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `fecha` DATE NOT NULL,
    `lote_id` BIGINT UNSIGNED NOT NULL,
    `turno` ENUM('AM', 'PM') NOT NULL,
    `estado` ENUM('BORRADOR', 'CONFIRMADA', 'ANULADA') NOT NULL DEFAULT 'BORRADOR',
    `clave_confirmacion` CHAR(36) NULL DEFAULT NULL,
    `vigente` TINYINT UNSIGNED GENERATED ALWAYS AS (IF(estado='ANULADA',NULL,1)) STORED,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `anulado_at` DATETIME(6) NULL DEFAULT NULL,
    `anulado_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `motivo_anulacion` VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_entregas_leche_clave_confirmacion` (`clave_confirmacion`),
    UNIQUE KEY `uq_entregas_leche_lote_id_fecha_turno_vigente` (`lote_id`, `fecha`, `turno`, `vigente`),
    KEY `ix_entregas_leche_anulado_by` (`anulado_by`),
    KEY `ix_entregas_leche_created_by` (`created_by`),
    KEY `ix_entregas_leche_estado_fecha_id` (`estado`, `fecha`, `id`),
    KEY `ix_entregas_leche_updated_by` (`updated_by`),
    CONSTRAINT `fk_entregas_leche_lote_id` FOREIGN KEY (`lote_id`) REFERENCES `lotes` (`id`),
    CONSTRAINT `fk_entregas_leche_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_entregas_leche_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_entregas_leche_anulado_by` FOREIGN KEY (`anulado_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_entregas_leche_confirmacion` CHECK (
        estado = 'BORRADOR' OR clave_confirmacion IS NOT NULL
    ),
    CONSTRAINT `ck_entregas_leche_anulacion` CHECK (
        (estado = 'ANULADA' AND anulado_at IS NOT NULL AND anulado_by IS NOT NULL AND motivo_anulacion IS NOT NULL)
        OR (estado <> 'ANULADA' AND anulado_at IS NULL AND anulado_by IS NULL AND motivo_anulacion IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `detalles_entregas_leche` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `entrega_leche_id` BIGINT UNSIGNED NOT NULL,
    `animal_id` BIGINT UNSIGNED NOT NULL,
    `litros_producidos` DECIMAL(18,6) NOT NULL,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_detalles_entregas_leche_entrega_leche_id_animal_id` (`entrega_leche_id`, `animal_id`),
    KEY `ix_detalles_entregas_leche_animal_id_entrega_leche_id` (`animal_id`, `entrega_leche_id`),
    CONSTRAINT `fk_detalles_entregas_leche_entrega_leche_id` FOREIGN KEY (`entrega_leche_id`) REFERENCES `entregas_leche` (`id`),
    CONSTRAINT `fk_detalles_entregas_leche_animal_id` FOREIGN KEY (`animal_id`) REFERENCES `animales` (`id`),
    CONSTRAINT `ck_detalles_entregas_leche_litros` CHECK (
        litros_producidos > 0
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::drop('detalles_entregas_leche');

        Schema::drop('entregas_leche');
    }
};
