-- ============================================================================
-- KenyaEduHub: B2B Payout & School Disbursement Account Schema
-- Purpose: Enable M-Pesa B2B disbursements for schools/account.php
-- Handles: Bank Accounts (via Bank Paybill), School Paybills, and Buy Goods Tills
-- Database: users_db
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. BANKS TABLE
-- Holds Kenyan commercial banks and their official M-Pesa Paybill numbers.
-- In Safaricom B2B, transferring to a bank account sends money to the
-- bank's M-Pesa Paybill (PartyB) with the school's bank account number as AccountReference.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `banks` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `bank_name` VARCHAR(100) NOT NULL,
    `bank_code` VARCHAR(20) DEFAULT NULL COMMENT 'Central Bank / Clearing code',
    `paybill_number` VARCHAR(20) NOT NULL COMMENT 'Bank official M-Pesa Paybill (PartyB in B2B)',
    `account_hint` VARCHAR(150) DEFAULT NULL COMMENT 'Format hint for bank account number',
    `account_digits_min` TINYINT UNSIGNED DEFAULT 6,
    `account_digits_max` TINYINT UNSIGNED DEFAULT 20,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_paybill` (`paybill_number`),
    KEY `idx_bank_name` (`bank_name`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Pre-populate Commercial Banks in Kenya with official M-Pesa Paybill Numbers
-- ----------------------------------------------------------------------------
INSERT INTO `banks` (`bank_name`, `bank_code`, `paybill_number`, `account_hint`, `account_digits_min`, `account_digits_max`, `status`) VALUES
('Equity Bank', '68', '247247', '13-digit Account Number (e.g. 0123456789012)', 10, 15, 'active'),
('KCB Bank Kenya', '01', '522522', '10-digit Account Number (e.g. 1234567890)', 10, 10, 'active'),
('Co-operative Bank of Kenya', '11', '400200', '14-digit Account Number (e.g. 01100123456789)', 13, 14, 'active'),
('ABSA Bank Kenya', '03', '303030', '10-digit Account Number', 10, 10, 'active'),
('NCBA Bank Kenya', '07', '888888', 'Account Number', 8, 14, 'active'),
('Stanbic Bank Kenya', '31', '522533', '10-digit Account Number', 10, 10, 'active'),
('Diamond Trust Bank (DTB)', '63', '516600', 'Account Number', 10, 14, 'active'),
('Family Bank', '70', '222111', '12-digit Account Number', 10, 12, 'active'),
('Standard Chartered Bank', '02', '329329', 'Account Number', 7, 13, 'active'),
('I&M Bank', '61', '542542', 'Account Number', 8, 14, 'active'),
('National Bank of Kenya (NBK)', '12', '625625', '10 or 12-digit Account Number', 10, 14, 'active'),
('Sidian Bank', '66', '111999', 'Account Number', 10, 12, 'active'),
('Postbank Kenya', '28', '200999', 'Account Number', 8, 14, 'active'),
('Prime Bank', '10', '982800', 'Account Number', 8, 14, 'active'),
('Kingdom Bank', '74', '529901', 'Account Number', 10, 12, 'active'),
('Gulf African Bank', '72', '985050', 'Account Number', 10, 12, 'active'),
('Credit Bank', '55', '972900', 'Account Number', 10, 12, 'active'),
('Guaranty Trust Bank (GTBank)', '53', '910200', 'Account Number', 10, 12, 'active'),
('SBM Bank Kenya', '26', '552800', 'Account Number', 10, 12, 'active'),
('Victoria Commercial Bank', '43', '810810', 'Account Number', 8, 12, 'active'),
('Habib Bank AG Zurich', '35', '784784', 'Account Number', 8, 12, 'active'),
('UBA Kenya Bank', '76', '559900', 'Account Number', 10, 12, 'active')
ON DUPLICATE KEY UPDATE 
    `bank_name` = VALUES(`bank_name`),
    `account_hint` = VALUES(`account_hint`),
    `status` = VALUES(`status`);

-- ----------------------------------------------------------------------------
-- 2. SCHOOL PAYOUT ACCOUNTS TABLE
-- Stores pre-configured or default withdrawal accounts for each school.
-- Matches the withdrawal destinations used in schools/account.php:
--   - 'bank'    : Bank Account (links to bank paybill, account number, account name)
--   - 'paybill' : School's own Paybill number and account reference
--   - 'till'    : School's own Buy Goods Till number and business name
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `school_payout_accounts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `school_id` INT NOT NULL,
    `account_type` ENUM('bank', 'paybill', 'till') NOT NULL,
    
    -- Bank Account Details (When account_type = 'bank')
    `bank_id` INT DEFAULT NULL COMMENT 'References banks(id)',
    `bank_name` VARCHAR(100) DEFAULT NULL COMMENT 'e.g. Equity Bank, KCB',
    `bank_paybill` VARCHAR(20) DEFAULT NULL COMMENT 'Bank Paybill (PartyB for M-Pesa B2B)',
    `branch_name` VARCHAR(100) DEFAULT NULL COMMENT 'Optional bank branch',
    
    -- Account Identification
    `account_number` VARCHAR(60) NOT NULL COMMENT 'Bank Account Number OR Paybill Account Reference (AccountReference for B2B)',
    `account_name` VARCHAR(150) NOT NULL COMMENT 'School / Business / Account Title',
    
    -- Paybill / Till Details (When account_type = 'paybill' or 'till')
    `business_shortcode` VARCHAR(20) DEFAULT NULL COMMENT 'School Paybill or Till Number (PartyB for B2B)',
    
    -- Status & Defaults
    `is_default` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = Default payout account',
    `is_verified` TINYINT(1) NOT NULL DEFAULT 1,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `notes` VARCHAR(255) DEFAULT NULL,
    
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    KEY `idx_school_id` (`school_id`),
    KEY `idx_account_type` (`account_type`),
    KEY `idx_status` (`status`),
    KEY `idx_school_default` (`school_id`, `is_default`),
    CONSTRAINT `fk_payout_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payout_bank` FOREIGN KEY (`bank_id`) REFERENCES `banks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. ENHANCE `school_withdrawals` TABLE FOR B2B
-- Adds columns to track payout account link and B2B command ID (BusinessPayBill, BusinessBuyGoods)
-- ----------------------------------------------------------------------------
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'school_withdrawals' AND COLUMN_NAME = 'payout_account_id');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `school_withdrawals` ADD COLUMN `payout_account_id` INT DEFAULT NULL AFTER `school_id`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'school_withdrawals' AND COLUMN_NAME = 'b2b_command_id');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `school_withdrawals` ADD COLUMN `b2b_command_id` VARCHAR(50) DEFAULT NULL AFTER `destination_type`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'school_withdrawals' AND INDEX_NAME = 'idx_payout_account');
SET @sql = IF(@idx_exists = 0, 'ALTER TABLE `school_withdrawals` ADD INDEX `idx_payout_account` (`payout_account_id`)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 4. ENHANCE `admin_mpesa_settings` TABLE FOR B2B CREDENTIALS (IF NOT PRESENT)
-- Allows B2B Shortcode, Initiator, and API URL to be configured in admin settings
-- ----------------------------------------------------------------------------
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_mpesa_settings' AND COLUMN_NAME = 'b2b_url');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `admin_mpesa_settings` ADD COLUMN `b2b_url` VARCHAR(255) DEFAULT \'https://sandbox.safaricom.co.ke/mpesa/b2b/v1/paymentrequest\' AFTER `b2c_command_id`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_mpesa_settings' AND COLUMN_NAME = 'b2b_shortcode');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `admin_mpesa_settings` ADD COLUMN `b2b_shortcode` VARCHAR(20) DEFAULT \'600991\' AFTER `b2b_url`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_mpesa_settings' AND COLUMN_NAME = 'b2b_initiator_name');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `admin_mpesa_settings` ADD COLUMN `b2b_initiator_name` VARCHAR(100) DEFAULT \'testapi\' AFTER `b2b_shortcode`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_mpesa_settings' AND COLUMN_NAME = 'b2b_initiator_password');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `admin_mpesa_settings` ADD COLUMN `b2b_initiator_password` VARCHAR(255) DEFAULT NULL AFTER `b2b_initiator_name`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET FOREIGN_KEY_CHECKS = 1;
