<?php
/**
 * M-Pesa Configuration File
 * Centralized M-Pesa settings for the Kenya EduHub system
 * 
 * This file now reads M-Pesa credentials from the database for better security
 * Credentials are stored in admin_mpesa_settings table and loaded dynamically
 * 
 * This file contains all M-Pesa configuration for:
 * - Parents (STK Push payments)
 * - Finance Managers (B2C withdrawals)
 * - Schools (B2C withdrawals)
 */

require_once __DIR__ . '/../config.php';

// Function to get M-Pesa settings from database
function getMpesaSettings() {
    global $conn;
    
    try {
        // Get settings from database
        $stmt = $conn->prepare("SELECT * FROM admin_mpesa_settings LIMIT 1");
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }

        return null;
    } catch (Exception $e) {
        error_log("Failed to get M-Pesa settings from database: " . $e->getMessage());
        return null;
    }
}

// Get settings from database
$mpesa_settings = getMpesaSettings();

// If database read fails, throw error (no hardcoded fallback)
if (!$mpesa_settings) {
    error_log("FATAL: Failed to load M-Pesa settings from database. Please configure M-Pesa settings in admin panel.");
    die("M-Pesa settings not configured. Please contact administrator.");
}

// Use database values
define('MPESA_ENVIRONMENT', $mpesa_settings['environment']);
define('MPESA_CALLBACK_BASE_URL', $mpesa_settings['callback_base_url']);
define('MPESA_CONSUMER_KEY', $mpesa_settings['consumer_key']);
define('MPESA_CONSUMER_SECRET', $mpesa_settings['consumer_secret']);
define('MPESA_PASSKEY', $mpesa_settings['passkey']);
define('MPESA_BUSINESS_SHORTCODE', $mpesa_settings['business_shortcode']);
define('MPESA_STK_PUSH_URL', $mpesa_settings['stk_push_url']);
define('MPESA_AUTH_URL', $mpesa_settings['auth_url']);
define('MPESA_B2C_URL', $mpesa_settings['b2c_url']);
define('MPESA_B2C_SHORTCODE', $mpesa_settings['b2c_shortcode']);
define('MPESA_B2C_INITIATOR_NAME', $mpesa_settings['b2c_initiator_name']);
define('MPESA_B2C_INITIATOR_PASSWORD', $mpesa_settings['b2c_initiator_password']);
define('MPESA_B2C_COMMAND_ID', $mpesa_settings['b2c_command_id']);
define('MPESA_TRANSACTION_TYPE', $mpesa_settings['transaction_type']);
define('MPESA_TIMEOUT', $mpesa_settings['timeout']);

// B2B constants (school disbursements to bank/paybill/till)
define('MPESA_B2B_URL', $mpesa_settings['b2b_url'] ?? null);
define('MPESA_B2B_SHORTCODE', $mpesa_settings['b2b_shortcode'] ?? null);
define('MPESA_B2B_INITIATOR_NAME', $mpesa_settings['b2b_initiator_name'] ?? null);
define('MPESA_B2B_INITIATOR_PASSWORD', $mpesa_settings['b2b_initiator_password'] ?? null);

// Callback URL paths (relative to base URL)
// These paths work on both localhost (with ngrok) and live hosting

// Parents STK Push callback
define('MPESA_PARENTS_CALLBACK_PATH', '/kenyaeduhub/parents/api/mpesa_callback.php');

// Librarians fine payment callback
define('MPESA_LIBRARIANS_CALLBACK_PATH', '/kenyaeduhub/librarians/api/mpesa_fine_callback.php');

// Schools B2C callbacks
define('MPESA_SCHOOLS_B2C_TIMEOUT_PATH', '/kenyaeduhub/schools/payments/b2c/b2c_timeout.php');
define('MPESA_SCHOOLS_B2C_RESULT_PATH', '/kenyaeduhub/schools/payments/b2c/b2c_result.php');

// Schools B2B callbacks (bank/paybill/till disbursements)
define('MPESA_SCHOOLS_B2B_TIMEOUT_PATH', '/kenyaeduhub/schools/payments/b2b/b2b_timeout.php');
define('MPESA_SCHOOLS_B2B_RESULT_PATH', '/kenyaeduhub/schools/payments/b2b/b2b_result.php');

// Payroll disbursement callbacks (kept separate from school account withdrawals)
define('MPESA_SCHOOLS_PAYROLL_B2C_TIMEOUT_PATH', '/kenyaeduhub/schools/payroll/b2c/timeout.php');
define('MPESA_SCHOOLS_PAYROLL_B2C_RESULT_PATH', '/kenyaeduhub/schools/payroll/b2c/result.php');
define('MPESA_SCHOOLS_PAYROLL_B2B_TIMEOUT_PATH', '/kenyaeduhub/schools/payroll/b2b/timeout.php');
define('MPESA_SCHOOLS_PAYROLL_B2B_RESULT_PATH', '/kenyaeduhub/schools/payroll/b2b/result.php');

// Finance Managers B2C callbacks
define('MPESA_FINANCE_B2C_TIMEOUT_PATH', '/kenyaeduhub/finance-managers/b2c/b2c_timeout.php');
define('MPESA_FINANCE_B2C_RESULT_PATH', '/kenyaeduhub/finance-managers/b2c/b2c_result.php');
?>
