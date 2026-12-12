-- BoviControl / ISC305 / esquema funcional basal v1.0
-- Fuente: Diseño de base de datos BoviControl, etapas 2.1–2.12.
-- Requiere MySQL 8.0.16 o posterior en modo estricto.
-- En MySQL Workbench, habilite detener la ejecución al primer error.
-- Ejecute solo en una instancia de ensayo donde bovicontrol_db aún no exista.
-- Si CREATE DATABASE falla, detenga la ejecución. El DDL realiza commits implícitos.
-- Incluye 27 tablas funcionales. Laravel instala sus tablas técnicas por separado.
-- Los datos iniciales se cargan por seeders. La validación entre filas, la
-- auditoría y las transacciones de negocio corresponden a los servicios Laravel.
-- Las FK usan la acción restrictiva predeterminada de InnoDB.
-- La conexión de aplicación debe trabajar en UTC para las marcas DATETIME(6).

CREATE DATABASE `bovicontrol_db`
    DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `bovicontrol_db`;

-- Seguridad

-- Control de acceso.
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

-- Identidades de Laravel.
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

-- Eventos de seguridad y negocio.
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

-- Completa la relación circular después de crear users.
ALTER TABLE `roles`
    ADD CONSTRAINT `fk_roles_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    ADD CONSTRAINT `fk_roles_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

-- Catálogos y lotes

-- Clasificación racial bovina.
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

-- Clasificación por sexo y edad.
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

-- Finalidad del animal.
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

-- Potreros o agrupaciones físicas.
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

-- Clasificación de bodega.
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

-- Unidades base de cantidades.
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

-- Catálogo de acciones sanitarias.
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

-- Hato e insumos

-- Registro individual del hato.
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

-- Intervalos de permanencia del animal.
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

-- Existencias y costo de referencia.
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

-- Consumos y libro de inventario

-- Cabecera de suministro.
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

-- Consumo por animal e insumo.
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

-- Cabecera de atención sanitaria.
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

-- Atención y consumo por animal.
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

-- Libro inmutable de entradas y salidas.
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

-- Producción lechera

-- Producción agrupada por fecha, turno y lote.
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

-- Producción individual del ordeño.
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

-- Facturación y cobros

-- Compradores de leche o ganado.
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

-- Conceptos comerciales.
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

-- Medios admitidos.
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

-- Numeración académica.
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

-- Documento académico de venta.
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

-- Líneas comerciales y origen físico.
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

-- Cobros y contrapartidas inmutables.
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

-- Comprobaciones de solo lectura para la instalación inicial.
SELECT COUNT(*) AS tablas_funcionales_esperadas_27
FROM information_schema.tables
WHERE table_schema = 'bovicontrol_db' AND table_type = 'BASE TABLE';

SELECT table_name, constraint_type, COUNT(*) AS cantidad
FROM information_schema.table_constraints
WHERE constraint_schema = 'bovicontrol_db'
GROUP BY table_name, constraint_type
ORDER BY table_name, constraint_type;
