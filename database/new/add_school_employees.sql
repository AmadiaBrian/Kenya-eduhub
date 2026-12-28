-- Adds a central HR record for school employees and links existing staff profiles.
-- Existing staff are imported as separate records rather than guessed duplicates.
-- Requires the shared `banks` catalog from admin/settings.php or
-- database/setup_b2b_payout_accounts.sql.
-- DESTRUCTIVE RESET: running this script deletes existing employees and employee
-- links, then recreates/backfills them from teachers, finance_managers, and librarians.

SET @employee_reset_sql = IF(
  EXISTS (
    SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'teachers'
      AND CONSTRAINT_NAME = 'fk_teacher_employee'
  ),
  'ALTER TABLE `teachers` DROP FOREIGN KEY `fk_teacher_employee`',
  'SELECT 1'
);
PREPARE employee_reset_stmt FROM @employee_reset_sql;
EXECUTE employee_reset_stmt;
DEALLOCATE PREPARE employee_reset_stmt;

SET @employee_reset_sql = IF(
  EXISTS (
    SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'finance_managers'
      AND CONSTRAINT_NAME = 'fk_finance_manager_employee'
  ),
  'ALTER TABLE `finance_managers` DROP FOREIGN KEY `fk_finance_manager_employee`',
  'SELECT 1'
);
PREPARE employee_reset_stmt FROM @employee_reset_sql;
EXECUTE employee_reset_stmt;
DEALLOCATE PREPARE employee_reset_stmt;

SET @employee_reset_sql = IF(
  EXISTS (
    SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'librarians'
      AND CONSTRAINT_NAME = 'fk_librarian_employee'
  ),
  'ALTER TABLE `librarians` DROP FOREIGN KEY `fk_librarian_employee`',
  'SELECT 1'
);
PREPARE employee_reset_stmt FROM @employee_reset_sql;
EXECUTE employee_reset_stmt;
DEALLOCATE PREPARE employee_reset_stmt;

SET @employee_reset_sql = IF(
  EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'teachers'
      AND COLUMN_NAME = 'employee_id'
  ),
  'ALTER TABLE `teachers` DROP COLUMN `employee_id`',
  'SELECT 1'
);
PREPARE employee_reset_stmt FROM @employee_reset_sql;
EXECUTE employee_reset_stmt;
DEALLOCATE PREPARE employee_reset_stmt;

SET @employee_reset_sql = IF(
  EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'finance_managers'
      AND COLUMN_NAME = 'employee_id'
  ),
  'ALTER TABLE `finance_managers` DROP COLUMN `employee_id`',
  'SELECT 1'
);
PREPARE employee_reset_stmt FROM @employee_reset_sql;
EXECUTE employee_reset_stmt;
DEALLOCATE PREPARE employee_reset_stmt;

SET @employee_reset_sql = IF(
  EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'librarians'
      AND COLUMN_NAME = 'employee_id'
  ),
  'ALTER TABLE `librarians` DROP COLUMN `employee_id`',
  'SELECT 1'
);
PREPARE employee_reset_stmt FROM @employee_reset_sql;
EXECUTE employee_reset_stmt;
DEALLOCATE PREPARE employee_reset_stmt;

DROP TABLE IF EXISTS `employees`;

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
  `address` text DEFAULT NULL,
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
  `notes` text DEFAULT NULL,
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

ALTER TABLE `teachers`
  ADD COLUMN `employee_id` int(11) DEFAULT NULL AFTER `school_id`,
  ADD UNIQUE KEY `unique_teacher_employee` (`employee_id`),
  ADD CONSTRAINT `fk_teacher_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

ALTER TABLE `finance_managers`
  ADD COLUMN `employee_id` int(11) DEFAULT NULL AFTER `school_id`,
  ADD UNIQUE KEY `unique_finance_manager_employee` (`employee_id`),
  ADD CONSTRAINT `fk_finance_manager_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

ALTER TABLE `librarians`
  ADD COLUMN `employee_id` int(11) DEFAULT NULL AFTER `school_id`,
  ADD UNIQUE KEY `unique_librarian_employee` (`employee_id`),
  ADD CONSTRAINT `fk_librarian_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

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
