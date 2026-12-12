<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE `auditorias` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `modulo` VARCHAR(50) NOT NULL,
    `tabla` VARCHAR(100) NULL DEFAULT NULL,
    `registro_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `accion` VARCHAR(30) NOT NULL,
    `descripcion` TEXT NULL DEFAULT NULL,
    `valores_anteriores` JSON NULL DEFAULT NULL,
    `valores_nuevos` JSON NULL DEFAULT NULL,
    `direccion_ip` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` VARCHAR(512) NULL DEFAULT NULL,
    `origen` ENUM('WEB', 'API', 'SISTEMA') NOT NULL,
    `operacion_id` CHAR(36) NULL DEFAULT NULL,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (`id`),
    KEY `ix_auditorias_modulo_created_at` (`modulo`, `created_at`),
    KEY `ix_auditorias_operacion_id` (`operacion_id`),
    KEY `ix_auditorias_tabla_registro_id_created_at` (`tabla`, `registro_id`, `created_at`),
    KEY `ix_auditorias_user_id_created_at` (`user_id`, `created_at`),
    CONSTRAINT `fk_auditorias_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_auditorias_entidad` CHECK (
        (tabla IS NULL) = (registro_id IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
ALTER TABLE `roles`
    ADD CONSTRAINT `fk_roles_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    ADD CONSTRAINT `fk_roles_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);
SQL
        );
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropForeign('fk_roles_created_by');
            $table->dropForeign('fk_roles_updated_by');
        });

        Schema::drop('auditorias');
    }
};
