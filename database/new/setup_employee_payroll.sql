-- Unified employee and payroll setup. Employee records are preserved.
-- Creates the shared bank catalog if it is not already installed.
-- Apply this file in the selected database; it is safe to re-run.

CREATE TABLE IF NOT EXISTS `banks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bank_name` varchar(100) NOT NULL,
  `bank_code` varchar(20) DEFAULT NULL,
  `paybill_number` varchar(20) NOT NULL,
  `account_hint` varchar(150) DEFAULT NULL,
  `account_digits_min` tinyint(3) unsigned DEFAULT 6,
  `account_digits_max` tinyint(3) unsigned DEFAULT 20,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_paybill` (`paybill_number`),
  KEY `idx_bank_name` (`bank_name`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `employees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `school_id` int(11) NOT NULL,
  `employee_number` varchar(40) DEFAULT NULL,
  `full_name` varchar(200) NOT NULL,
  `employee_type` varchar(100) NOT NULL,
  `gender` varchar(30) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `national_id` varchar(40) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text,
  `department` varchar(100) DEFAULT NULL,
  `employment_category` enum('government','school_board') NOT NULL DEFAULT 'school_board',
  `employment_type` varchar(50) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `salary_amount` decimal(12,2) DEFAULT NULL,
  `salary_currency` char(3) NOT NULL DEFAULT 'KES',
  `salary_period` varchar(20) NOT NULL DEFAULT 'monthly',
  `salary_rate_basis` enum('per_day','per_week','per_month','contract_total') NOT NULL DEFAULT 'per_month',
  `contract_end_date` date DEFAULT NULL,
  `salary_payer` enum('school','government','other','unknown') NOT NULL DEFAULT 'unknown',
  `bank_id` int(11) DEFAULT NULL,
  `bank_branch` varchar(120) DEFAULT NULL,
  `bank_account_name` varchar(200) DEFAULT NULL,
  `bank_account_number` varchar(100) DEFAULT NULL,
  `emergency_contact_name` varchar(200) DEFAULT NULL,
  `emergency_contact_phone` varchar(30) DEFAULT NULL,
  `notes` text,
  `status` enum('active','on_leave','inactive','terminated') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_school_employee_number` (`school_id`,`employee_number`),
  KEY `idx_employee_school_status` (`school_id`,`status`),
  KEY `idx_employee_school_type` (`school_id`,`employee_type`),
  KEY `idx_employee_bank` (`bank_id`),
  CONSTRAINT `fk_employee_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_employee_bank` FOREIGN KEY (`bank_id`) REFERENCES `banks` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add profile links only when each column, index, or foreign key is missing.
SET @employee_link_sql = IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'teachers' AND COLUMN_NAME = 'employee_id'), 'SELECT 1', 'ALTER TABLE `teachers` ADD COLUMN `employee_id` int(11) DEFAULT NULL AFTER `school_id`');
PREPARE employee_link_stmt FROM @employee_link_sql; EXECUTE employee_link_stmt; DEALLOCATE PREPARE employee_link_stmt;
SET @employee_link_sql = IF(EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'teachers' AND INDEX_NAME = 'unique_teacher_employee'), 'SELECT 1', 'ALTER TABLE `teachers` ADD UNIQUE KEY `unique_teacher_employee` (`employee_id`)');
PREPARE employee_link_stmt FROM @employee_link_sql; EXECUTE employee_link_stmt; DEALLOCATE PREPARE employee_link_stmt;
SET @employee_link_sql = IF(EXISTS (SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'teachers' AND CONSTRAINT_NAME = 'fk_teacher_employee'), 'SELECT 1', 'ALTER TABLE `teachers` ADD CONSTRAINT `fk_teacher_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL');
PREPARE employee_link_stmt FROM @employee_link_sql; EXECUTE employee_link_stmt; DEALLOCATE PREPARE employee_link_stmt;

SET @employee_link_sql = IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'finance_managers' AND COLUMN_NAME = 'employee_id'), 'SELECT 1', 'ALTER TABLE `finance_managers` ADD COLUMN `employee_id` int(11) DEFAULT NULL AFTER `school_id`');
PREPARE employee_link_stmt FROM @employee_link_sql; EXECUTE employee_link_stmt; DEALLOCATE PREPARE employee_link_stmt;
SET @employee_link_sql = IF(EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'finance_managers' AND INDEX_NAME = 'unique_finance_manager_employee'), 'SELECT 1', 'ALTER TABLE `finance_managers` ADD UNIQUE KEY `unique_finance_manager_employee` (`employee_id`)');
PREPARE employee_link_stmt FROM @employee_link_sql; EXECUTE employee_link_stmt; DEALLOCATE PREPARE employee_link_stmt;
SET @employee_link_sql = IF(EXISTS (SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'finance_managers' AND CONSTRAINT_NAME = 'fk_finance_manager_employee'), 'SELECT 1', 'ALTER TABLE `finance_managers` ADD CONSTRAINT `fk_finance_manager_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL');
PREPARE employee_link_stmt FROM @employee_link_sql; EXECUTE employee_link_stmt; DEALLOCATE PREPARE employee_link_stmt;

SET @employee_link_sql = IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'librarians' AND COLUMN_NAME = 'employee_id'), 'SELECT 1', 'ALTER TABLE `librarians` ADD COLUMN `employee_id` int(11) DEFAULT NULL AFTER `school_id`');
PREPARE employee_link_stmt FROM @employee_link_sql; EXECUTE employee_link_stmt; DEALLOCATE PREPARE employee_link_stmt;
SET @employee_link_sql = IF(EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'librarians' AND INDEX_NAME = 'unique_librarian_employee'), 'SELECT 1', 'ALTER TABLE `librarians` ADD UNIQUE KEY `unique_librarian_employee` (`employee_id`)');
PREPARE employee_link_stmt FROM @employee_link_sql; EXECUTE employee_link_stmt; DEALLOCATE PREPARE employee_link_stmt;
SET @employee_link_sql = IF(EXISTS (SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'librarians' AND CONSTRAINT_NAME = 'fk_librarian_employee'), 'SELECT 1', 'ALTER TABLE `librarians` ADD CONSTRAINT `fk_librarian_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL');
PREPARE employee_link_stmt FROM @employee_link_sql; EXECUTE employee_link_stmt; DEALLOCATE PREPARE employee_link_stmt;

INSERT IGNORE INTO `employees`
    (`school_id`, `employee_number`, `full_name`, `employee_type`, `gender`, `national_id`, `email`, `phone`, `address`, `status`)
SELECT `school_id`, CONCAT('LEGACY-T-', `id`), CONCAT_WS(' ', `first_name`, `last_name`), 'Teacher',
       NULL, NULLIF(`id_number`, ''), NULLIF(`email`, ''), NULLIF(`phone`, ''), `address`,
       CASE WHEN `status` = 'inactive' THEN 'inactive' ELSE 'active' END
FROM `teachers`;

UPDATE `teachers` t
JOIN `employees` e
  ON e.`school_id` = t.`school_id`
 AND e.`employee_number` = CONCAT('LEGACY-T-', t.`id`)
SET t.`employee_id` = e.`id`;

INSERT IGNORE INTO `employees`
    (`school_id`, `employee_number`, `full_name`, `employee_type`, `national_id`, `email`, `phone`, `address`, `status`)
SELECT `school_id`, CONCAT('LEGACY-FM-', `id`), CONCAT_WS(' ', `first_name`, `last_name`), 'Finance Manager',
       NULLIF(`id_number`, ''), NULLIF(`email`, ''), NULLIF(`phone`, ''), `address`,
       CASE WHEN `status` = 'inactive' THEN 'inactive' ELSE 'active' END
FROM `finance_managers`;

UPDATE `finance_managers` fm
JOIN `employees` e
  ON e.`school_id` = fm.`school_id`
 AND e.`employee_number` = CONCAT('LEGACY-FM-', fm.`id`)
SET fm.`employee_id` = e.`id`;

INSERT IGNORE INTO `employees`
    (`school_id`, `employee_number`, `full_name`, `employee_type`, `email`, `phone`, `status`)
SELECT `school_id`, CONCAT('LEGACY-LIB-', `id`), CONCAT_WS(' ', `first_name`, `last_name`), 'Librarian',
       NULLIF(`email`, ''), NULLIF(`phone`, ''),
       CASE WHEN `status` = 'inactive' THEN 'inactive' ELSE 'active' END
FROM `librarians`;

UPDATE `librarians` l
JOIN `employees` e
  ON e.`school_id` = l.`school_id`
 AND e.`employee_number` = CONCAT('LEGACY-LIB-', l.`id`)
SET l.`employee_id` = e.`id`;


-- Adds a separate employment category while preserving employment arrangement.
SET @employee_category_sql = IF(
  EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'employees'
      AND COLUMN_NAME = 'employment_category'
  ),
  'SELECT 1',
  'ALTER TABLE `employees` ADD COLUMN `employment_category` ENUM(''government'',''school_board'') NOT NULL DEFAULT ''school_board'' AFTER `department`'
);
PREPARE employee_category_stmt FROM @employee_category_sql;
EXECUTE employee_category_stmt;
DEALLOCATE PREPARE employee_category_stmt;


-- Payroll schema follows employee creation and legacy profile linking above.
-- This file is intentionally not executed by the application.
--
-- Payroll plans are versioned: end a plan and create a new one when pay terms
-- change. Period rows and payment rows preserve the payroll history.

-- This is the single payroll setup file for both new and existing databases.
-- The conditional ALTER statements below upgrade existing payroll tables too,
-- so do not run separate payroll destination or disbursement migrations.
SET @payroll_setup_sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'salary_rate_basis'),
  'SELECT 1',
  'ALTER TABLE `employees` ADD COLUMN `salary_rate_basis` ENUM(''per_day'',''per_week'',''per_month'',''contract_total'') NOT NULL DEFAULT ''per_month'' AFTER `salary_period`'
);
PREPARE payroll_setup_stmt FROM @payroll_setup_sql;
EXECUTE payroll_setup_stmt;
DEALLOCATE PREPARE payroll_setup_stmt;

SET @payroll_setup_sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'contract_end_date'),
  'SELECT 1',
  'ALTER TABLE `employees` ADD COLUMN `contract_end_date` DATE DEFAULT NULL AFTER `hire_date`'
);
PREPARE payroll_setup_stmt FROM @payroll_setup_sql;
EXECUTE payroll_setup_stmt;
DEALLOCATE PREPARE payroll_setup_stmt;

CREATE TABLE IF NOT EXISTS `employee_payroll_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `school_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `pay_frequency` enum('daily','weekly','monthly','end_of_contract') NOT NULL,
  `rate_basis` enum('per_day','per_week','per_month','contract_total') NOT NULL,
  `rate_amount` decimal(12,2) NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'KES',
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `status` enum('active','paused','ended') NOT NULL DEFAULT 'active',
  `status_reason` varchar(500) DEFAULT NULL,
  `pay_day_of_week` tinyint(3) unsigned DEFAULT NULL COMMENT 'ISO weekday: Monday=1 through Sunday=7',
  `pay_day_of_month` tinyint(3) unsigned DEFAULT NULL COMMENT '1-31; use the last day when the month is shorter',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employee_payroll_plan_employee` (`id`,`employee_id`),
  KEY `idx_payroll_plan_school_status` (`school_id`,`status`),
  KEY `idx_payroll_plan_employee_dates` (`employee_id`,`effective_from`,`effective_to`),
  CONSTRAINT `fk_payroll_plan_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_payroll_plan_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_payroll_plan_rate` CHECK (`rate_amount` >= 0),
  CONSTRAINT `chk_payroll_plan_dates` CHECK (`effective_to` IS NULL OR `effective_to` >= `effective_from`),
  CONSTRAINT `chk_payroll_plan_weekday` CHECK (`pay_day_of_week` IS NULL OR (`pay_day_of_week` BETWEEN 1 AND 7)),
  CONSTRAINT `chk_payroll_plan_monthday` CHECK (`pay_day_of_month` IS NULL OR (`pay_day_of_month` BETWEEN 1 AND 31))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `employee_payroll_periods` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `payroll_plan_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `due_date` date NOT NULL,
  `units_worked` decimal(8,2) NOT NULL DEFAULT 1.00 COMMENT 'For example, days worked when a daily rate is paid weekly',
  `rate_amount` decimal(12,2) NOT NULL COMMENT 'Rate copied from the plan when this period is created',
  `amount_due` decimal(12,2) NOT NULL,
  `status` enum('pending','partially_paid','paid','cancelled') NOT NULL DEFAULT 'pending',
  `notes` varchar(1000) DEFAULT NULL,
  `settled_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payroll_period_plan_dates` (`payroll_plan_id`,`period_start`,`period_end`),
  UNIQUE KEY `uq_payroll_period_id_employee` (`id`,`employee_id`),
  KEY `idx_payroll_period_employee_dates` (`employee_id`,`period_start`,`period_end`),
  KEY `idx_payroll_period_due_status` (`due_date`,`status`),
  CONSTRAINT `fk_payroll_period_plan_employee` FOREIGN KEY (`payroll_plan_id`,`employee_id`) REFERENCES `employee_payroll_plans` (`id`,`employee_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_payroll_period_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_payroll_period_dates` CHECK (`period_end` >= `period_start`),
  CONSTRAINT `chk_payroll_period_amounts` CHECK (`units_worked` >= 0 AND `rate_amount` >= 0 AND `amount_due` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `employee_payroll_payments` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `payroll_period_id` bigint(20) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `paid_on` datetime NOT NULL,
  `payment_method` enum('cash','bank_transfer','mobile_money','mpesa_b2b','mpesa_b2c','cheque','other') NOT NULL DEFAULT 'other',
  `destination_phone` varchar(30) DEFAULT NULL,
  `destination_bank_name` varchar(120) DEFAULT NULL,
  `destination_bank_branch` varchar(120) DEFAULT NULL,
  `destination_account_name` varchar(200) DEFAULT NULL,
  `destination_account_number` varchar(100) DEFAULT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `notes` varchar(1000) DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL COMMENT 'School user id; intentionally no FK until the school-user account model is settled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_payroll_payment_period` (`payroll_period_id`,`paid_on`),
  KEY `idx_payroll_payment_employee_date` (`employee_id`,`paid_on`),
  CONSTRAINT `fk_payroll_payment_period_employee` FOREIGN KEY (`payroll_period_id`,`employee_id`) REFERENCES `employee_payroll_periods` (`id`,`employee_id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_payroll_payment_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `employee_payroll_disbursements` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `school_id` int(11) NOT NULL,
  `payroll_period_id` bigint(20) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `payment_method` enum('mpesa_b2b','mpesa_b2c') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `destination_phone` varchar(30) DEFAULT NULL,
  `destination_bank_name` varchar(120) DEFAULT NULL,
  `destination_bank_branch` varchar(120) DEFAULT NULL,
  `destination_account_name` varchar(200) DEFAULT NULL,
  `destination_account_number` varchar(100) DEFAULT NULL,
  `destination_paybill` varchar(20) DEFAULT NULL,
  `status` enum('initiating','pending','completed','failed') NOT NULL DEFAULT 'initiating',
  `originator_conversation_id` varchar(100) DEFAULT NULL,
  `conversation_id` varchar(100) DEFAULT NULL,
  `mpesa_receipt_number` varchar(100) DEFAULT NULL,
  `result_code` varchar(30) DEFAULT NULL,
  `result_desc` varchar(1000) DEFAULT NULL,
  `request_payload` longtext DEFAULT NULL,
  `callback_payload` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_payroll_disbursement_school_status` (`school_id`,`status`,`created_at`),
  KEY `idx_payroll_disbursement_period` (`payroll_period_id`,`status`),
  KEY `idx_payroll_disbursement_conversation` (`conversation_id`,`originator_conversation_id`),
  CONSTRAINT `fk_payroll_disbursement_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_payroll_disbursement_period_employee` FOREIGN KEY (`payroll_period_id`,`employee_id`) REFERENCES `employee_payroll_periods` (`id`,`employee_id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_payroll_disbursement_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Upgrade payroll tables created by earlier versions of this setup.
ALTER TABLE `employee_payroll_plans`
  MODIFY COLUMN `pay_frequency` enum('daily','weekly','monthly','end_of_contract') NOT NULL,
  MODIFY COLUMN `rate_basis` enum('per_day','per_week','per_month','contract_total') NOT NULL;

ALTER TABLE `employee_payroll_payments`
  MODIFY COLUMN `payment_method` enum('cash','bank_transfer','mobile_money','mpesa_b2b','mpesa_b2c','cheque','other') NOT NULL DEFAULT 'other';

SET @payroll_setup_sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_payroll_payments' AND COLUMN_NAME = 'destination_phone'),
  'SELECT 1',
  'ALTER TABLE `employee_payroll_payments` ADD COLUMN `destination_phone` varchar(30) DEFAULT NULL AFTER `payment_method`'
);
PREPARE payroll_setup_stmt FROM @payroll_setup_sql;
EXECUTE payroll_setup_stmt;
DEALLOCATE PREPARE payroll_setup_stmt;

SET @payroll_setup_sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_payroll_payments' AND COLUMN_NAME = 'destination_bank_name'),
  'SELECT 1',
  'ALTER TABLE `employee_payroll_payments` ADD COLUMN `destination_bank_name` varchar(120) DEFAULT NULL AFTER `destination_phone`'
);
PREPARE payroll_setup_stmt FROM @payroll_setup_sql;
EXECUTE payroll_setup_stmt;
DEALLOCATE PREPARE payroll_setup_stmt;

SET @payroll_setup_sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_payroll_payments' AND COLUMN_NAME = 'destination_bank_branch'),
  'SELECT 1',
  'ALTER TABLE `employee_payroll_payments` ADD COLUMN `destination_bank_branch` varchar(120) DEFAULT NULL AFTER `destination_bank_name`'
);
PREPARE payroll_setup_stmt FROM @payroll_setup_sql;
EXECUTE payroll_setup_stmt;
DEALLOCATE PREPARE payroll_setup_stmt;

SET @payroll_setup_sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_payroll_payments' AND COLUMN_NAME = 'destination_account_name'),
  'SELECT 1',
  'ALTER TABLE `employee_payroll_payments` ADD COLUMN `destination_account_name` varchar(200) DEFAULT NULL AFTER `destination_bank_branch`'
);
PREPARE payroll_setup_stmt FROM @payroll_setup_sql;
EXECUTE payroll_setup_stmt;
DEALLOCATE PREPARE payroll_setup_stmt;

SET @payroll_setup_sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_payroll_payments' AND COLUMN_NAME = 'destination_account_number'),
  'SELECT 1',
  'ALTER TABLE `employee_payroll_payments` ADD COLUMN `destination_account_number` varchar(100) DEFAULT NULL AFTER `destination_account_name`'
);
PREPARE payroll_setup_stmt FROM @payroll_setup_sql;
EXECUTE payroll_setup_stmt;
DEALLOCATE PREPARE payroll_setup_stmt;

-- Payroll rules are enforced by the PHP endpoints. This setup intentionally
-- creates no triggers because shared-hosting database users may lack TRIGGER
-- privileges.
