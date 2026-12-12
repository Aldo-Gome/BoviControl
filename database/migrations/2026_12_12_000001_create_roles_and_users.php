<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $baselineTables = [
            'roles',
            'users',
            'auditorias',
            'razas',
            'categorias_animales',
            'propositos_productivos',
            'lotes',
            'categorias_insumos',
            'unidades_medida',
            'tipos_eventos_sanitarios',
            'animales',
            'historial_lotes',
            'insumos',
            'bitacoras_alimentacion',
            'detalles_alimentacion',
            'bitacoras_sanidad',
            'detalles_sanidad',
            'movimientos_inventario',
            'entregas_leche',
            'detalles_entregas_leche',
            'clientes',
            'productos',
            'metodos_pago',
            'series_facturacion',
            'facturas',
            'detalles_facturas',
            'pagos_facturas',
        ];

        foreach ($baselineTables as $table) {
            if (Schema::hasTable($table)) {
                throw new RuntimeException(
                    "El esquema ya contiene la tabla {$table}. Usa un esquema de ensayo vacío."
                );
            }
        }

        DB::unprepared(<<<'SQL'
CREATE TABLE `roles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(30) NOT NULL,
    `nombre` VARCHAR(50) NOT NULL,
    `descripcion` VARCHAR(255) NULL DEFAULT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roles_codigo` (`codigo`),
    UNIQUE KEY `uq_roles_nombre` (`nombre`),
    KEY `ix_roles_created_by` (`created_by`),
    KEY `ix_roles_updated_by` (`updated_by`),
    CONSTRAINT `ck_roles_estado` CHECK (
        estado IN (0, 1)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );

        DB::unprepared(<<<'SQL'
CREATE TABLE `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `rol_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `email_verified_at` DATETIME(6) NULL DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `telefono` VARCHAR(20) NULL DEFAULT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `ultimo_acceso_at` DATETIME(6) NULL DEFAULT NULL,
    `remember_token` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_username` (`username`),
    KEY `ix_users_created_by` (`created_by`),
    KEY `ix_users_rol_id_estado` (`rol_id`, `estado`),
    KEY `ix_users_updated_by` (`updated_by`),
    CONSTRAINT `fk_users_rol_id` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`),
    CONSTRAINT `fk_users_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_users_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
    CONSTRAINT `ck_users_estado` CHECK (
        estado IN (0, 1)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign('fk_users_created_by');
            $table->dropForeign('fk_users_updated_by');
        });

        Schema::drop('users');

        Schema::drop('roles');
    }
};
