-- ============================================================
-- MAHACRED — Multi-Tenant Loan EMI Collection Platform
-- Complete Database Schema
-- MySQL 8.0+ / InnoDB / utf8mb4
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. SOCIETIES (must be created before admins)
-- ============================================================
DROP TABLE IF EXISTS `societies`;
CREATE TABLE `societies` (
    `id`                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code`                  VARCHAR(20) NOT NULL COMMENT 'Short unique code e.g. PCCS01',
    `name`                  VARCHAR(255) NOT NULL,
    `legal_name`            VARCHAR(255) NULL,
    `registration_number`   VARCHAR(100) NULL,
    `institution_type`      ENUM('cooperative','nbfc','mfi','other') NOT NULL DEFAULT 'cooperative',
    `address`               TEXT NULL,
    `city`                  VARCHAR(100) NULL,
    `district`              VARCHAR(100) NULL,
    `state`                 VARCHAR(100) NULL,
    `pincode`               VARCHAR(10) NULL,
    `contact_person`        VARCHAR(150) NULL,
    `contact_phone`         VARCHAR(15) NULL,
    `contact_email`         VARCHAR(255) NULL,
    `phonepe_merchant_id`   VARCHAR(100) NULL COMMENT 'End merchant MID for PhonePe',
    `phonepe_callback_url`  VARCHAR(500) NULL,
    `status`                ENUM('active','suspended','inactive') NOT NULL DEFAULT 'active',
    `activated_at`          DATETIME NULL,
    `suspended_at`          DATETIME NULL,
    `notes`                 TEXT NULL,
    `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_societies_code` (`code`),
    INDEX `idx_societies_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. ADMINS (super admin + society admins)
-- ============================================================
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
    `id`                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `society_id`            INT UNSIGNED NULL COMMENT 'NULL = super admin',
    `role`                  ENUM('super_admin','society_admin') NOT NULL DEFAULT 'society_admin',
    `full_name`             VARCHAR(150) NOT NULL,
    `email`                 VARCHAR(255) NOT NULL,
    `mobile`                VARCHAR(15) NOT NULL,
    `password_hash`         VARCHAR(255) NOT NULL COMMENT 'bcrypt',
    `is_active`             TINYINT(1) NOT NULL DEFAULT 1,
    `failed_attempts`       TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `locked_until`          DATETIME NULL,
    `last_login_at`         DATETIME NULL,
    `last_login_ip`         VARCHAR(45) NULL,
    `password_changed_at`   DATETIME NULL,
    `reset_token`           VARCHAR(100) NULL,
    `reset_token_expires`   DATETIME NULL,
    `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_admins_email` (`email`),
    INDEX `idx_admins_society` (`society_id`),
    CONSTRAINT `fk_admins_society` FOREIGN KEY (`society_id`) REFERENCES `societies`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. BORROWERS
-- ============================================================
DROP TABLE IF EXISTS `borrowers`;
CREATE TABLE `borrowers` (
    `id`                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `society_id`            INT UNSIGNED NOT NULL,
    `full_name`             VARCHAR(200) NOT NULL,
    `mobile_number`         VARCHAR(15) NOT NULL,
    `alternate_mobile`      VARCHAR(15) NULL,
    `email`                 VARCHAR(255) NULL,
    `address`               TEXT NULL,
    `city`                  VARCHAR(100) NULL,
    `district`              VARCHAR(100) NULL,
    `state`                 VARCHAR(100) NULL,
    `pincode`               VARCHAR(10) NULL,
    `id_proof_type`         ENUM('aadhaar','pan','voter_id','driving_license','passport','other') NULL,
    `id_proof_last4`        VARCHAR(4) NULL,
    `customer_reference_no` VARCHAR(100) NULL COMMENT 'Society internal reference',
    `notes`                 TEXT NULL,
    `status`                ENUM('active','inactive','blacklisted') NOT NULL DEFAULT 'active',
    `created_by`            INT UNSIGNED NULL,
    `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_borrowers_society` (`society_id`),
    INDEX `idx_borrowers_mobile` (`society_id`, `mobile_number`),
    INDEX `idx_borrowers_name` (`society_id`, `full_name`(50)),
    UNIQUE KEY `uk_borrowers_ref` (`society_id`, `customer_reference_no`),
    CONSTRAINT `fk_borrowers_society` FOREIGN KEY (`society_id`) REFERENCES `societies`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. LOANS
-- ============================================================
DROP TABLE IF EXISTS `loans`;
CREATE TABLE `loans` (
    `id`                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `society_id`            INT UNSIGNED NOT NULL,
    `borrower_id`           INT UNSIGNED NOT NULL,
    `loan_account_number`   VARCHAR(50) NOT NULL,
    `loan_type`             ENUM('term_loan','gold_loan','personal_loan','pigmy','group_loan','other') NOT NULL DEFAULT 'term_loan',
    `principal_amount`      DECIMAL(14,2) NOT NULL,
    `outstanding_amount`    DECIMAL(14,2) NOT NULL,
    `emi_amount`            DECIMAL(12,2) NOT NULL,
    `penalty_amount`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `interest_rate`         DECIMAL(5,2) NULL COMMENT 'Annual percentage',
    `start_date`            DATE NOT NULL,
    `end_date`              DATE NULL,
    `frequency`             ENUM('daily','weekly','biweekly','monthly','quarterly') NOT NULL DEFAULT 'monthly',
    `due_day`               TINYINT UNSIGNED NULL COMMENT '1-28 for monthly',
    `total_installments`    SMALLINT UNSIGNED NOT NULL,
    `paid_installments`     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `pending_installments`  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `overdue_installments`  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `status`                ENUM('active','closed','defaulted','restructured','cancelled') NOT NULL DEFAULT 'active',
    `remarks`               TEXT NULL,
    `created_by`            INT UNSIGNED NULL,
    `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_loans_account` (`society_id`, `loan_account_number`),
    INDEX `idx_loans_society` (`society_id`),
    INDEX `idx_loans_borrower` (`society_id`, `borrower_id`),
    INDEX `idx_loans_status` (`society_id`, `status`),
    CONSTRAINT `fk_loans_society` FOREIGN KEY (`society_id`) REFERENCES `societies`(`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_loans_borrower` FOREIGN KEY (`borrower_id`) REFERENCES `borrowers`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. EMI SCHEDULES
-- ============================================================
DROP TABLE IF EXISTS `emi_schedules`;
CREATE TABLE `emi_schedules` (
    `id`                        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `society_id`                INT UNSIGNED NOT NULL,
    `loan_id`                   INT UNSIGNED NOT NULL,
    `borrower_id`               INT UNSIGNED NOT NULL,
    `installment_number`        SMALLINT UNSIGNED NOT NULL,
    `due_date`                  DATE NOT NULL,
    `emi_amount`                DECIMAL(12,2) NOT NULL,
    `penalty_amount`            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `total_due`                 DECIMAL(12,2) NOT NULL,
    `paid_amount`               DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `status`                    ENUM('upcoming','due','notified','collection_initiated','paid','partial','failed','overdue','waived','cancelled') NOT NULL DEFAULT 'upcoming',
    `overdue_days`              SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `payment_transaction_id`    INT UNSIGNED NULL,
    `notify_sent_at`            DATETIME NULL,
    `collection_attempted_at`   DATETIME NULL,
    `paid_at`                   DATETIME NULL,
    `remarks`                   TEXT NULL,
    `created_at`                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_emi_loan_inst` (`loan_id`, `installment_number`),
    INDEX `idx_emi_society_date` (`society_id`, `due_date`),
    INDEX `idx_emi_status` (`society_id`, `status`),
    INDEX `idx_emi_due` (`due_date`, `status`),
    CONSTRAINT `fk_emi_society` FOREIGN KEY (`society_id`) REFERENCES `societies`(`id`),
    CONSTRAINT `fk_emi_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans`(`id`),
    CONSTRAINT `fk_emi_borrower` FOREIGN KEY (`borrower_id`) REFERENCES `borrowers`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. MANDATES (PhonePe AutoPay subscriptions)
-- ============================================================
DROP TABLE IF EXISTS `mandates`;
CREATE TABLE `mandates` (
    `id`                        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `society_id`                INT UNSIGNED NOT NULL,
    `loan_id`                   INT UNSIGNED NOT NULL,
    `borrower_id`               INT UNSIGNED NOT NULL,
    `merchant_subscription_id`  VARCHAR(100) NOT NULL COMMENT 'Generated by Mahacred',
    `phonepe_subscription_id`   VARCHAR(100) NULL COMMENT 'Returned by PhonePe',
    `merchant_user_id`          VARCHAR(100) NOT NULL,
    `merchant_id`               VARCHAR(100) NOT NULL COMMENT 'End merchant MID',
    `auth_amount`               DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `max_amount`                DECIMAL(12,2) NOT NULL,
    `frequency`                 ENUM('DAILY','WEEKLY','BIWEEKLY','MONTHLY','QUARTERLY','YEARLY','AS_PRESENTED') NOT NULL DEFAULT 'MONTHLY',
    `subscription_type`         ENUM('FIXED','VARIABLE') NOT NULL DEFAULT 'FIXED',
    `recurring_count`           SMALLINT UNSIGNED NULL,
    `valid_from`                DATE NOT NULL,
    `valid_upto`                DATE NOT NULL,
    `status`                    ENUM('CREATED','PENDING','ACTIVE','PAUSED','REVOKED','CANCELLED','EXPIRED','FAILED','DECLINED') NOT NULL DEFAULT 'CREATED',
    `checkout_url`              VARCHAR(1000) NULL,
    `callback_received`         TINYINT(1) NOT NULL DEFAULT 0,
    `auth_transaction_id`       VARCHAR(100) NULL,
    `status_last_checked`       DATETIME NULL,
    `failure_reason`            VARCHAR(500) NULL,
    `created_by`                INT UNSIGNED NULL,
    `created_at`                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_mandates_merchant_sub` (`merchant_subscription_id`),
    INDEX `idx_mandates_society` (`society_id`),
    INDEX `idx_mandates_loan` (`society_id`, `loan_id`),
    INDEX `idx_mandates_status` (`society_id`, `status`),
    INDEX `idx_mandates_borrower` (`society_id`, `borrower_id`),
    CONSTRAINT `fk_mandates_society` FOREIGN KEY (`society_id`) REFERENCES `societies`(`id`),
    CONSTRAINT `fk_mandates_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans`(`id`),
    CONSTRAINT `fk_mandates_borrower` FOREIGN KEY (`borrower_id`) REFERENCES `borrowers`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. MANDATE EVENTS (status change log)
-- ============================================================
DROP TABLE IF EXISTS `mandate_events`;
CREATE TABLE `mandate_events` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `mandate_id`    INT UNSIGNED NOT NULL,
    `event_type`    VARCHAR(100) NOT NULL,
    `old_status`    VARCHAR(50) NULL,
    `new_status`    VARCHAR(50) NULL,
    `event_data`    JSON NULL,
    `source`        ENUM('api_call','webhook','status_poll','manual') NOT NULL DEFAULT 'api_call',
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_me_mandate` (`mandate_id`),
    CONSTRAINT `fk_me_mandate` FOREIGN KEY (`mandate_id`) REFERENCES `mandates`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. PAYMENT TRANSACTIONS (EMI debit records)
-- ============================================================
DROP TABLE IF EXISTS `payment_transactions`;
CREATE TABLE `payment_transactions` (
    `id`                        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `society_id`                INT UNSIGNED NOT NULL,
    `loan_id`                   INT UNSIGNED NOT NULL,
    `borrower_id`               INT UNSIGNED NOT NULL,
    `emi_schedule_id`           INT UNSIGNED NOT NULL,
    `mandate_id`                INT UNSIGNED NOT NULL,
    `merchant_transaction_id`   VARCHAR(100) NOT NULL COMMENT 'Generated by Mahacred',
    `phonepe_transaction_id`    VARCHAR(100) NULL,
    `merchant_order_id`         VARCHAR(100) NULL,
    `amount`                    DECIMAL(12,2) NOT NULL COMMENT 'In rupees',
    `amount_paise`              BIGINT NOT NULL COMMENT 'In paise for PhonePe',
    `status`                    ENUM('notify_pending','notify_sent','notify_failed','execute_pending','execute_sent','processing','success','failed','refunded','cancelled') NOT NULL DEFAULT 'notify_pending',
    `payment_state`             VARCHAR(50) NULL COMMENT 'PhonePe state field',
    `failure_reason`            VARCHAR(500) NULL,
    `phonepe_response_code`     VARCHAR(50) NULL,
    `notify_sent_at`            DATETIME NULL,
    `execute_sent_at`           DATETIME NULL,
    `completed_at`              DATETIME NULL,
    `attempt_count`             TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `next_retry_at`             DATETIME NULL,
    `settlement_id`             VARCHAR(100) NULL,
    `created_at`                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_ptx_merchant_txn` (`merchant_transaction_id`),
    INDEX `idx_ptx_society` (`society_id`),
    INDEX `idx_ptx_emi` (`emi_schedule_id`),
    INDEX `idx_ptx_status` (`society_id`, `status`),
    INDEX `idx_ptx_date` (`society_id`, `created_at`),
    CONSTRAINT `fk_ptx_society` FOREIGN KEY (`society_id`) REFERENCES `societies`(`id`),
    CONSTRAINT `fk_ptx_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans`(`id`),
    CONSTRAINT `fk_ptx_borrower` FOREIGN KEY (`borrower_id`) REFERENCES `borrowers`(`id`),
    CONSTRAINT `fk_ptx_emi` FOREIGN KEY (`emi_schedule_id`) REFERENCES `emi_schedules`(`id`),
    CONSTRAINT `fk_ptx_mandate` FOREIGN KEY (`mandate_id`) REFERENCES `mandates`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. PAYMENT ATTEMPTS (per-API-call log for each txn)
-- ============================================================
DROP TABLE IF EXISTS `payment_attempts`;
CREATE TABLE `payment_attempts` (
    `id`                        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `payment_transaction_id`    INT UNSIGNED NOT NULL,
    `attempt_number`            TINYINT UNSIGNED NOT NULL,
    `action`                    ENUM('notify','execute','status_check') NOT NULL,
    `request_payload`           JSON NULL,
    `response_payload`          JSON NULL,
    `http_status_code`          SMALLINT NULL,
    `phonepe_response_code`     VARCHAR(50) NULL,
    `is_success`                TINYINT(1) NOT NULL DEFAULT 0,
    `error_message`             VARCHAR(500) NULL,
    `duration_ms`               INT UNSIGNED NULL,
    `created_at`                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pa_txn` (`payment_transaction_id`),
    CONSTRAINT `fk_pa_txn` FOREIGN KEY (`payment_transaction_id`) REFERENCES `payment_transactions`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 10. WEBHOOK LOGS
-- ============================================================
DROP TABLE IF EXISTS `webhook_logs`;
CREATE TABLE `webhook_logs` (
    `id`                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `event_type`            VARCHAR(100) NULL,
    `raw_headers`           TEXT NULL,
    `raw_body`              TEXT NULL,
    `parsed_data`           JSON NULL,
    `signature_valid`       TINYINT(1) NULL,
    `processing_status`     ENUM('received','processed','failed','duplicate','ignored') NOT NULL DEFAULT 'received',
    `error_message`         VARCHAR(500) NULL,
    `ip_address`            VARCHAR(45) NULL,
    `society_id`            INT UNSIGNED NULL,
    `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_wl_type` (`event_type`),
    INDEX `idx_wl_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 11. API LOGS
-- ============================================================
DROP TABLE IF EXISTS `api_logs`;
CREATE TABLE `api_logs` (
    `id`                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `society_id`        INT UNSIGNED NULL,
    `direction`         ENUM('outgoing','incoming') NOT NULL DEFAULT 'outgoing',
    `service`           VARCHAR(50) NOT NULL DEFAULT 'phonepe',
    `endpoint`          VARCHAR(500) NOT NULL,
    `method`            VARCHAR(10) NOT NULL DEFAULT 'POST',
    `request_headers`   JSON NULL,
    `request_body`      TEXT NULL,
    `response_code`     SMALLINT NULL,
    `response_body`     TEXT NULL,
    `duration_ms`       INT UNSIGNED NULL,
    `is_success`        TINYINT(1) NOT NULL DEFAULT 0,
    `error_message`     VARCHAR(500) NULL,
    `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_al_society` (`society_id`),
    INDEX `idx_al_service` (`service`, `created_at`),
    INDEX `idx_al_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 12. AUDIT LOGS
-- ============================================================
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `admin_id`      INT UNSIGNED NULL,
    `society_id`    INT UNSIGNED NULL,
    `action`        VARCHAR(100) NOT NULL COMMENT 'e.g. borrower.create, loan.edit',
    `entity_type`   VARCHAR(50) NULL,
    `entity_id`     INT UNSIGNED NULL,
    `old_values`    JSON NULL,
    `new_values`    JSON NULL,
    `ip_address`    VARCHAR(45) NULL,
    `user_agent`    VARCHAR(500) NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_audit_admin` (`admin_id`),
    INDEX `idx_audit_society` (`society_id`),
    INDEX `idx_audit_action` (`action`),
    INDEX `idx_audit_entity` (`entity_type`, `entity_id`),
    INDEX `idx_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 13. NOTIFICATIONS
-- ============================================================
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `society_id`    INT UNSIGNED NULL,
    `admin_id`      INT UNSIGNED NULL,
    `type`          ENUM('info','success','warning','error') NOT NULL DEFAULT 'info',
    `title`         VARCHAR(200) NOT NULL,
    `message`       TEXT NOT NULL,
    `is_read`       TINYINT(1) NOT NULL DEFAULT 0,
    `link`          VARCHAR(500) NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notif_admin` (`admin_id`, `is_read`),
    INDEX `idx_notif_society` (`society_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 14. SETTINGS
-- ============================================================
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `society_id`    INT UNSIGNED NULL COMMENT 'NULL = global setting',
    `setting_key`   VARCHAR(100) NOT NULL,
    `setting_value` TEXT NULL,
    `setting_type`  ENUM('string','integer','boolean','json') NOT NULL DEFAULT 'string',
    `description`   VARCHAR(255) NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_settings_key` (`society_id`, `setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 15. EXPORTS
-- ============================================================
DROP TABLE IF EXISTS `exports`;
CREATE TABLE `exports` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `society_id`    INT UNSIGNED NULL,
    `admin_id`      INT UNSIGNED NOT NULL,
    `report_type`   VARCHAR(100) NOT NULL,
    `format`        ENUM('csv','xlsx','pdf') NOT NULL DEFAULT 'csv',
    `file_path`     VARCHAR(500) NULL,
    `file_size`     INT UNSIGNED NULL,
    `status`        ENUM('queued','processing','completed','failed') NOT NULL DEFAULT 'queued',
    `filters`       JSON NULL,
    `error_message` VARCHAR(500) NULL,
    `downloaded_at` DATETIME NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_exports_admin` (`admin_id`),
    INDEX `idx_exports_society` (`society_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
