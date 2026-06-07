-- ============================================================
-- SISTEM MANAJEMEN KONTRAK SUPPLIER & DISTRIBUTOR
-- Database Schema - MySQL/MariaDB
-- Dibuat untuk: Laragon + HeidiSQL
-- ============================================================

CREATE DATABASE IF NOT EXISTS `contract_mgmt`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `contract_mgmt`;

-- ============================================================
-- TABEL: roles
-- ============================================================
CREATE TABLE `roles` (
  `id`          TINYINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(20)       NOT NULL COMMENT 'admin | supplier | distributor',
  `description` VARCHAR(100)      NULL,
  `created_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_role_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL: users
-- ============================================================
CREATE TABLE `users` (
  `id`              INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `role_id`         TINYINT UNSIGNED  NOT NULL,
  `username`        VARCHAR(50)       NOT NULL,
  `email`           VARCHAR(100)      NOT NULL,
  `password_hash`   VARCHAR(255)      NOT NULL COMMENT 'bcrypt hash',
  `full_name`       VARCHAR(100)      NOT NULL,
  `is_active`       TINYINT(1)        NOT NULL DEFAULT 1,
  `failed_attempts` TINYINT UNSIGNED  NOT NULL DEFAULT 0,
  `locked_until`    DATETIME          NULL,
  `last_login`      DATETIME          NULL,
  `created_at`      TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_email` (`email`),
  KEY `fk_users_role` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL: suppliers
-- ============================================================
CREATE TABLE `suppliers` (
  `id`           INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED   NOT NULL,
  `supplier_code` VARCHAR(10)   NOT NULL COMMENT 'SUP01 .. SUP15',
  `company_name` VARCHAR(150)   NOT NULL,
  `address`      TEXT           NULL,
  `phone`        VARCHAR(20)    NULL,
  `npwp`         VARCHAR(25)    NULL,
  `bank_account` VARCHAR(30)    NULL COMMENT 'Disimpan terenkripsi di aplikasi',
  `is_active`    TINYINT(1)     NOT NULL DEFAULT 1,
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_supplier_code` (`supplier_code`),
  UNIQUE KEY `uq_supplier_user` (`user_id`),
  CONSTRAINT `fk_suppliers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL: distributors
-- ============================================================
CREATE TABLE `distributors` (
  `id`               INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `user_id`          INT UNSIGNED   NOT NULL,
  `distributor_code` VARCHAR(10)    NOT NULL COMMENT 'DIS01 .. DIS15',
  `company_name`     VARCHAR(150)   NOT NULL,
  `address`          TEXT           NULL,
  `phone`            VARCHAR(20)    NULL,
  `npwp`             VARCHAR(25)    NULL,
  `bank_account`     VARCHAR(30)    NULL,
  `is_active`        TINYINT(1)     NOT NULL DEFAULT 1,
  `created_at`       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_distributor_code` (`distributor_code`),
  UNIQUE KEY `uq_distributor_user` (`user_id`),
  CONSTRAINT `fk_distributors_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL: contracts
-- ============================================================
CREATE TABLE `contracts` (
  `id`              INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `contract_number` VARCHAR(10)      NOT NULL COMMENT 'DK01 .. DK15',
  `supplier_id`     INT UNSIGNED     NOT NULL,
  `distributor_id`  INT UNSIGNED     NOT NULL,
  `title`           VARCHAR(200)     NOT NULL,
  `description`     TEXT             NULL,
  `value`           DECIMAL(18,2)    NOT NULL DEFAULT 0.00 COMMENT 'Nilai kontrak dalam Rupiah',
  `start_date`      DATE             NOT NULL,
  `end_date`        DATE             NOT NULL,
  `status`          ENUM('draft','active','completed','terminated') NOT NULL DEFAULT 'draft',
  `signed_at`       DATETIME         NULL,
  `created_by`      INT UNSIGNED     NOT NULL COMMENT 'user_id admin/supplier',
  `created_at`      TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contract_number` (`contract_number`),
  KEY `fk_contracts_supplier` (`supplier_id`),
  KEY `fk_contracts_distributor` (`distributor_id`),
  KEY `fk_contracts_created_by` (`created_by`),
  CONSTRAINT `fk_contracts_supplier`    FOREIGN KEY (`supplier_id`)    REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_contracts_distributor` FOREIGN KEY (`distributor_id`) REFERENCES `distributors` (`id`),
  CONSTRAINT `fk_contracts_created_by`  FOREIGN KEY (`created_by`)     REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL: file_uploads
-- ============================================================
CREATE TABLE `file_uploads` (
  `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `contract_id`     INT UNSIGNED    NOT NULL,
  `uploaded_by`     INT UNSIGNED    NOT NULL COMMENT 'user_id',
  `original_name`   VARCHAR(255)    NOT NULL,
  `stored_name`     VARCHAR(255)    NOT NULL COMMENT 'nama file terenkripsi/random di server',
  `file_path`       VARCHAR(500)    NOT NULL COMMENT 'path relatif dari root private',
  `mime_type`       VARCHAR(100)    NOT NULL,
  `file_size`       INT UNSIGNED    NOT NULL COMMENT 'bytes',
  `checksum_sha256` VARCHAR(64)     NOT NULL COMMENT 'integritas file',
  `is_active`       TINYINT(1)      NOT NULL DEFAULT 1,
  `created_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_files_contract` (`contract_id`),
  KEY `fk_files_user` (`uploaded_by`),
  CONSTRAINT `fk_files_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`),
  CONSTRAINT `fk_files_user`     FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL: payments
-- ============================================================
CREATE TABLE `payments` (
  `id`             INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `contract_id`    INT UNSIGNED      NOT NULL,
  `paid_by`        INT UNSIGNED      NOT NULL COMMENT 'user_id distributor/admin',
  `payment_code`   VARCHAR(20)       NOT NULL COMMENT 'PAY-xxxxxx unik',
  `amount`         DECIMAL(18,2)     NOT NULL,
  `payment_method` ENUM('transfer','virtual_account','e_wallet') NOT NULL DEFAULT 'transfer',
  `reference_no`   VARCHAR(100)      NULL COMMENT 'Nomor referensi bank',
  `status`         ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `paid_at`        DATETIME          NOT NULL,
  `verified_at`    DATETIME          NULL,
  `verified_by`    INT UNSIGNED      NULL,
  `notes`          TEXT              NULL,
  `idempotency_key` VARCHAR(64)      NOT NULL COMMENT 'Mencegah pembayaran ganda',
  `created_at`     TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_code` (`payment_code`),
  UNIQUE KEY `uq_idempotency` (`idempotency_key`),
  KEY `fk_payments_contract` (`contract_id`),
  KEY `fk_payments_paid_by` (`paid_by`),
  KEY `fk_payments_verified_by` (`verified_by`),
  CONSTRAINT `fk_payments_contract`     FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`),
  CONSTRAINT `fk_payments_paid_by`      FOREIGN KEY (`paid_by`)     REFERENCES `users` (`id`),
  CONSTRAINT `fk_payments_verified_by`  FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL: sessions
-- ============================================================
CREATE TABLE `sessions` (
  `id`            VARCHAR(128)    NOT NULL,
  `user_id`       INT UNSIGNED    NOT NULL,
  `ip_address`    VARCHAR(45)     NOT NULL,
  `user_agent`    VARCHAR(300)    NULL,
  `payload`       TEXT            NULL COMMENT 'Session data terenkripsi',
  `last_activity` INT UNSIGNED    NOT NULL COMMENT 'Unix timestamp',
  `created_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_sessions_user` (`user_id`),
  KEY `idx_last_activity` (`last_activity`),
  CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL: audit_logs
-- ============================================================
CREATE TABLE `audit_logs` (
  `id`         BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED     NULL COMMENT 'NULL jika unauthenticated',
  `action`     VARCHAR(100)     NOT NULL COMMENT 'LOGIN, VIEW_CONTRACT, UPLOAD, DOWNLOAD, PAYMENT, etc.',
  `module`     VARCHAR(50)      NOT NULL,
  `target_id`  INT UNSIGNED     NULL COMMENT 'ID record yang diakses',
  `ip_address` VARCHAR(45)      NOT NULL,
  `user_agent` VARCHAR(300)     NULL,
  `request_uri` VARCHAR(500)    NULL,
  `status`     ENUM('success','failure','warning') NOT NULL DEFAULT 'success',
  `detail`     TEXT             NULL COMMENT 'JSON detail tambahan',
  `created_at` TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL: rate_limits (API/Login rate limiting)
-- ============================================================
CREATE TABLE `rate_limits` (
  `id`         INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `identifier` VARCHAR(100)   NOT NULL COMMENT 'IP atau user_id:action',
  `action`     VARCHAR(50)    NOT NULL,
  `attempts`   SMALLINT       NOT NULL DEFAULT 1,
  `window_end` DATETIME       NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rate_limit` (`identifier`, `action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
