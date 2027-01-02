<?php
// Load PHPMailer at the top of the file
require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';
require_once '../PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Session is started by index.php router
require_once '../config.php';
require_once '../includes/helpers.php';
require_once '../includes/security_lite.php';

// Generate CSRF token
$csrf_token = generateCSRFLite();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!isset($user['role']) || $user['role'] !== 'admin') {
    header("Location: ../dashboard/index.php");
    exit();
}

// Handle form submissions
$success = '';
$error = '';

// Load provider configuration for migration into Admin Settings. Secrets are
// never rendered into the page; blank password fields mean keep the value.
require_once __DIR__ . '/../live/live_meeting_livekit.php';
require_once __DIR__ . '/../live/zego_meeting_zego.php';
$video_meeting_settings = [];
$video_meeting_settings_ready = false;
try {
    $videoTableCheck = $conn->query("SHOW TABLES LIKE 'admin_live_video_settings'");
    $video_meeting_settings_ready = $videoTableCheck && $videoTableCheck->num_rows > 0;
    if ($video_meeting_settings_ready) {
        $videoSettingsResult = $conn->query('SELECT * FROM admin_live_video_settings WHERE id = 1 LIMIT 1');
        $video_meeting_settings = $videoSettingsResult ? ($videoSettingsResult->fetch_assoc() ?: []) : [];
    }
} catch (Throwable $e) {
    $video_meeting_settings_ready = false;
}

$video_livekit_url = array_key_exists('livekit_url', $video_meeting_settings) ? (string) $video_meeting_settings['livekit_url'] : LIVEKIT_URL;
$video_livekit_api_key = array_key_exists('livekit_api_key', $video_meeting_settings) ? (string) $video_meeting_settings['livekit_api_key'] : LIVEKIT_API_KEY;
$video_zego_app_id = array_key_exists('zego_app_id', $video_meeting_settings) ? (string) $video_meeting_settings['zego_app_id'] : (string) ($zegoConfig['app_id'] ?? '');
$video_zego_server_url = array_key_exists('zego_server_url', $video_meeting_settings) ? (string) $video_meeting_settings['zego_server_url'] : (string) ($zegoConfig['server_url'] ?? '');
$video_livekit_secret_configured = array_key_exists('livekit_api_secret', $video_meeting_settings)
    ? !empty($video_meeting_settings['livekit_api_secret'])
    : LIVEKIT_API_SECRET !== '';
$video_zego_secret_configured = array_key_exists('zego_server_secret', $video_meeting_settings)
    ? !empty($video_meeting_settings['zego_server_secret'])
    : !empty($zegoConfig['server_secret']);

// Get current SMTP settings from database
$smtp_settings = [];
try {
    $stmt = $conn->prepare("SELECT * FROM admin_smtp_settings LIMIT 1");
    $stmt->execute();
    $result = $stmt->get_result();
    $smtp_settings = $result->fetch_assoc();
} catch (Exception $e) {
    // Table might not exist yet
}

// Get current SMS settings from database
$sms_settings = [];
try {
    // Create table first if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS admin_sms_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        sms_provider VARCHAR(20) DEFAULT 'mobitech',
        mobitech_api_key VARCHAR(255),
        mobitech_sender_id VARCHAR(11),
        textsms_api_key VARCHAR(255),
        textsms_partner_id VARCHAR(255),
        textsms_sender_id VARCHAR(11),
        sms_enabled INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    $stmt = $conn->prepare("SELECT * FROM admin_sms_settings ORDER BY id ASC LIMIT 1");
    $stmt->execute();
    $result = $stmt->get_result();
    $sms_settings = $result->fetch_assoc();
} catch (Exception $e) {
    // Table might not exist yet or other error
    $sms_settings = [];
}

// Get current M-Pesa settings from database
$mpesa_settings = [];
try {
    $stmt = $conn->prepare("SELECT * FROM admin_mpesa_settings LIMIT 1");
    $stmt->execute();
    $result = $stmt->get_result();
    $mpesa_settings = $result->fetch_assoc();
} catch (Exception $e) {
    // Table might not exist yet or other error
    $mpesa_settings = [];
}

// Get current site settings from database
$site_settings = [];
try {
    // Create table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS admin_site_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        site_name VARCHAR(255) DEFAULT 'Kenya EduHub',
        site_description TEXT,
        admin_email VARCHAR(255),
        max_file_size INT DEFAULT 10,
        allowed_extensions VARCHAR(255) DEFAULT 'pdf,doc,docx,ppt,pptx,xls,xlsx,txt',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    $stmt = $conn->prepare("SELECT * FROM admin_site_settings LIMIT 1");
    $stmt->execute();
    $result = $stmt->get_result();
    $site_settings = $result->fetch_assoc();
} catch (Exception $e) {
    // Table might not exist yet or other error
    $site_settings = [];
}

// Get current system settings from database
$system_settings = [];
try {
    // Create table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS admin_system_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        maintenance_mode INT DEFAULT 0,
        debug_mode INT DEFAULT 0,
        session_timeout INT DEFAULT 30,
        max_login_attempts INT DEFAULT 5,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    $stmt = $conn->prepare("SELECT * FROM admin_system_settings LIMIT 1");
    $stmt->execute();
    $result = $stmt->get_result();
    $system_settings = $result->fetch_assoc();
} catch (Exception $e) {
    // Table might not exist yet or other error
    $system_settings = [];
}

// Get current backup settings from database
$backup_settings = [];
try {
    // Create table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS admin_backup_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        backup_enabled INT DEFAULT 0,
        backup_frequency VARCHAR(20) DEFAULT 'daily',
        backup_path VARCHAR(255),
        backup_retention_days INT DEFAULT 7,
        auto_backup INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    $stmt = $conn->prepare("SELECT * FROM admin_backup_settings LIMIT 1");
    $stmt->execute();
    $result = $stmt->get_result();
    $backup_settings = $result->fetch_assoc();
} catch (Exception $e) {
    // Table might not exist yet or other error
    $backup_settings = [];
}

// Get recent backup files
$backup_files = [];
$backup_path = $backup_settings['backup_path'] ?? '../backups';
$backup_path = rtrim($backup_path, '/');

// Helper function to format bytes
function formatBytes($bytes) {
    if ($bytes === 0) return '0 Bytes';
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}

if (is_dir($backup_path)) {
    $files = glob($backup_path . '/backup_*');
    foreach ($files as $file) {
        $backup_files[] = [
            'name' => basename($file),
            'size' => filesize($file),
            'date' => filemtime($file),
            'path' => $file
        ];
    }
    
    // Sort by date descending
    usort($backup_files, function($a, $b) {
        return $b['date'] - $a['date'];
    });
    
    // Show only last 10 backups
    $backup_files = array_slice($backup_files, 0, 10);
}

// Get commercial banks for M-Pesa B2B
$banks = [];
try {
    $conn->query("CREATE TABLE IF NOT EXISTS banks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        bank_name VARCHAR(100) NOT NULL,
        bank_code VARCHAR(20) DEFAULT NULL,
        paybill_number VARCHAR(20) NOT NULL,
        account_hint VARCHAR(150) DEFAULT NULL,
        account_digits_min TINYINT UNSIGNED DEFAULT 6,
        account_digits_max TINYINT UNSIGNED DEFAULT 20,
        status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uk_paybill (paybill_number)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Pre-populate default Kenyan commercial banks if table is empty
    $check_banks = $conn->query("SELECT COUNT(*) as count FROM banks");
    if ($check_banks && ($b_row = $check_banks->fetch_assoc()) && $b_row['count'] == 0) {
        $conn->query("INSERT INTO banks (bank_name, bank_code, paybill_number, account_hint, status) VALUES
            ('Equity Bank', '68', '247247', '13-digit Account Number (e.g. 0123456789012)', 'active'),
            ('KCB Bank Kenya', '01', '522522', '10-digit Account Number', 'active'),
            ('Co-operative Bank of Kenya', '11', '400200', '14-digit Account Number', 'active'),
            ('ABSA Bank Kenya', '03', '303030', '10-digit Account Number', 'active'),
            ('NCBA Bank Kenya', '07', '888888', 'Account Number', 'active'),
            ('Stanbic Bank Kenya', '31', '522533', '10-digit Account Number', 'active'),
            ('Diamond Trust Bank (DTB)', '63', '516600', 'Account Number', 'active'),
            ('Family Bank', '70', '222111', '12-digit Account Number', 'active'),
            ('Standard Chartered Bank', '02', '329329', 'Account Number', 'active'),
            ('I&M Bank', '61', '542542', 'Account Number', 'active'),
            ('National Bank of Kenya (NBK)', '12', '625625', 'Account Number', 'active'),
            ('Sidian Bank', '66', '111999', 'Account Number', 'active'),
            ('Postbank Kenya', '28', '200999', 'Account Number', 'active'),
            ('Prime Bank', '10', '982800', 'Account Number', 'active'),
            ('Kingdom Bank', '74', '529901', 'Account Number', 'active'),
            ('Credit Bank', '55', '972900', 'Account Number', 'active'),
            ('Guaranty Trust Bank (GTBank)', '53', '910200', 'Account Number', 'active'),
            ('SBM Bank Kenya', '26', '552800', 'Account Number', 'active')
        ");
    }

    $banks_res = $conn->query("SELECT * FROM banks ORDER BY bank_name ASC");
    if ($banks_res) {
        $banks = $banks_res->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    error_log("Failed to load banks: " . $e->getMessage());
    $banks = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_live_video_settings':
                try {
                    if (!validateCSRFLite($_POST['csrf_token'] ?? '')) {
                        throw new Exception('Your session expired. Refresh the page and try again.');
                    }
                    if (!$video_meeting_settings_ready) {
                        throw new Exception('Apply database/migrate_admin_live_video_credentials.sql to users_db first.');
                    }

                    $livekit_url = trim((string) ($_POST['livekit_url'] ?? ''));
                    $livekit_api_key = trim((string) ($_POST['livekit_api_key'] ?? ''));
                    $livekit_secret_input = trim((string) ($_POST['livekit_api_secret'] ?? ''));
                    $zego_app_id = trim((string) ($_POST['zego_app_id'] ?? ''));
                    $zego_server_url = trim((string) ($_POST['zego_server_url'] ?? ''));
                    $zego_secret_input = trim((string) ($_POST['zego_server_secret'] ?? ''));

                    if (isset($_POST['clear_livekit_credentials'])) {
                        $livekit_url = '';
                        $livekit_api_key = '';
                        $livekit_secret_input = '';
                    }
                    if (isset($_POST['clear_zego_credentials'])) {
                        $zego_app_id = '';
                        $zego_server_url = '';
                        $zego_secret_input = '';
                    }

                    foreach (['Server 1 URL' => $livekit_url, 'Server 2 URL' => $zego_server_url] as $urlLabel => $urlValue) {
                        if ($urlValue !== '' && (!filter_var($urlValue, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($urlValue, PHP_URL_SCHEME)), ['ws', 'wss'], true))) {
                            throw new Exception($urlLabel . ' must be a valid ws:// or wss:// address.');
                        }
                    }
                    if ($zego_app_id !== '' && !preg_match('/^[1-9][0-9]{0,17}$/', $zego_app_id)) {
                        throw new Exception('Server 2 App ID must contain digits only.');
                    }

                    $currentVideoSettings = [];
                    $currentVideoResult = $conn->query('SELECT * FROM admin_live_video_settings WHERE id = 1 LIMIT 1');
                    if ($currentVideoResult) {
                        $currentVideoSettings = $currentVideoResult->fetch_assoc() ?: [];
                    }
                    $livekit_api_secret = isset($_POST['clear_livekit_secret'])
                        ? ''
                        : ($livekit_secret_input !== '' ? $livekit_secret_input : (array_key_exists('livekit_api_secret', $currentVideoSettings) ? (string) $currentVideoSettings['livekit_api_secret'] : LIVEKIT_API_SECRET));
                    $zego_server_secret = isset($_POST['clear_zego_secret'])
                        ? ''
                        : ($zego_secret_input !== '' ? $zego_secret_input : (array_key_exists('zego_server_secret', $currentVideoSettings) ? (string) $currentVideoSettings['zego_server_secret'] : (string) ($zegoConfig['server_secret'] ?? '')));

                    if ($livekit_url !== '' && ($livekit_api_key === '' || $livekit_api_secret === '')) {
                        throw new Exception('Server 1 URL, API key, and API secret must all be set.');
                    }
                    if ($livekit_url === '' && ($livekit_api_key !== '' || $livekit_api_secret !== '')) {
                        throw new Exception('Clear all Server 1 fields to disable it, or enter the URL, API key, and API secret.');
                    }
                    if ($zego_app_id !== '' && ($zego_server_secret === '' || strlen($zego_server_secret) !== 32)) {
                        throw new Exception('Server 2 needs an App ID and a 32-character server secret.');
                    }
                    if ($zego_app_id === '' && ($zego_server_secret !== '' || $zego_server_url !== '')) {
                        throw new Exception('Clear the Server 2 URL and secret when leaving App ID blank, or enter all Server 2 settings.');
                    }
                    if (strlen($livekit_api_secret) > 255 || strlen($zego_server_secret) > 255 || strlen($livekit_api_key) > 255) {
                        throw new Exception('One of the provider credentials is too long.');
                    }

                    $stmt = $conn->prepare("INSERT INTO admin_live_video_settings (id, livekit_url, livekit_api_key, livekit_api_secret, zego_app_id, zego_server_url, zego_server_secret, updated_by_user_id) VALUES (1, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE livekit_url = VALUES(livekit_url), livekit_api_key = VALUES(livekit_api_key), livekit_api_secret = VALUES(livekit_api_secret), zego_app_id = VALUES(zego_app_id), zego_server_url = VALUES(zego_server_url), zego_server_secret = VALUES(zego_server_secret), updated_by_user_id = VALUES(updated_by_user_id)");
                    $adminUserId = (int) $_SESSION['user_id'];
                    $stmt->bind_param('ssssssi', $livekit_url, $livekit_api_key, $livekit_api_secret, $zego_app_id, $zego_server_url, $zego_server_secret, $adminUserId);
                    $stmt->execute();

                    $videoSettingsResult = $conn->query('SELECT * FROM admin_live_video_settings WHERE id = 1 LIMIT 1');
                    $video_meeting_settings = $videoSettingsResult ? ($videoSettingsResult->fetch_assoc() ?: []) : [];
                    $video_meeting_settings_ready = true;
                    $video_livekit_url = (string) ($video_meeting_settings['livekit_url'] ?? '');
                    $video_livekit_api_key = (string) ($video_meeting_settings['livekit_api_key'] ?? '');
                    $video_zego_app_id = (string) ($video_meeting_settings['zego_app_id'] ?? '');
                    $video_zego_server_url = (string) ($video_meeting_settings['zego_server_url'] ?? '');
                    $video_livekit_secret_configured = !empty($video_meeting_settings['livekit_api_secret']);
                    $video_zego_secret_configured = !empty($video_meeting_settings['zego_server_secret']);
                    $success = 'Live settings saved. Server 1 and Server 2 now read their credentials from the database.';
                } catch (Throwable $e) {
                    $error = 'Error updating live settings: ' . $e->getMessage();
                }
                break;

            case 'update_site_settings':
                try {
                    // Update site settings in database
                    $site_name = $_POST['site_name'] ?? 'Kenya EduHub';
                    $site_description = $_POST['site_description'] ?? '';
                    $admin_email = $_POST['admin_email'] ?? '';
                    $max_file_size = intval($_POST['max_file_size'] ?? 10);
                    $allowed_extensions = $_POST['allowed_extensions'] ?? 'pdf,doc,docx,ppt,pptx,xls,xlsx,txt';
                    
                    // Validate CSRF token
                    if (!validateCSRFLite($_POST['csrf_token'])) {
                        throw new Exception("Invalid CSRF token");
                    }
                    
                    // Check if settings exist
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM admin_site_settings");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    
                    if ($row['count'] > 0) {
                        // Update existing settings
                        $stmt = $conn->prepare("UPDATE admin_site_settings SET site_name = ?, site_description = ?, admin_email = ?, max_file_size = ?, allowed_extensions = ? WHERE id = 1");
                        $stmt->bind_param("sssis", $site_name, $site_description, $admin_email, $max_file_size, $allowed_extensions);
                        $stmt->execute();
                    } else {
                        // Insert new settings
                        $stmt = $conn->prepare("INSERT INTO admin_site_settings (site_name, site_description, admin_email, max_file_size, allowed_extensions) VALUES (?, ?, ?, ?, ?)");
                        $stmt->bind_param("sssis", $site_name, $site_description, $admin_email, $max_file_size, $allowed_extensions);
                        $stmt->execute();
                    }
                    
                    // Refresh settings
                    $stmt = $conn->prepare("SELECT * FROM admin_site_settings LIMIT 1");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $site_settings = $result->fetch_assoc();
                    
                    $success = "Site settings updated successfully!";
                } catch (Exception $e) {
                    $error = "Error updating site settings: " . $e->getMessage();
                }
                break;
                
            case 'update_system_settings':
                try {
                    $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
                    $debug_mode = isset($_POST['debug_mode']) ? 1 : 0;
                    $session_timeout = intval($_POST['session_timeout'] ?? 30);
                    $max_login_attempts = intval($_POST['max_login_attempts'] ?? 5);
                    
                    // Validate CSRF token
                    if (!validateCSRFLite($_POST['csrf_token'])) {
                        throw new Exception("Invalid CSRF token");
                    }
                    
                    // Check if settings exist
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM admin_system_settings");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    
                    if ($row['count'] > 0) {
                        // Update existing settings
                        $stmt = $conn->prepare("UPDATE admin_system_settings SET maintenance_mode = ?, debug_mode = ?, session_timeout = ?, max_login_attempts = ? WHERE id = 1");
                        $stmt->bind_param("iiii", $maintenance_mode, $debug_mode, $session_timeout, $max_login_attempts);
                        $stmt->execute();
                    } else {
                        // Insert new settings
                        $stmt = $conn->prepare("INSERT INTO admin_system_settings (maintenance_mode, debug_mode, session_timeout, max_login_attempts) VALUES (?, ?, ?, ?)");
                        $stmt->bind_param("iiii", $maintenance_mode, $debug_mode, $session_timeout, $max_login_attempts);
                        $stmt->execute();
                    }
                    
                    // Refresh settings
                    $stmt = $conn->prepare("SELECT * FROM admin_system_settings LIMIT 1");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $system_settings = $result->fetch_assoc();
                    
                    $success = "System settings updated successfully!";
                } catch (Exception $e) {
                    $error = "Error updating system settings: " . $e->getMessage();
                }
                break;
                
            case 'update_backup_settings':
                try {
                    $backup_enabled = isset($_POST['backup_enabled']) ? 1 : 0;
                    $backup_frequency = $_POST['backup_frequency'] ?? 'daily';
                    $backup_path = trim($_POST['backup_path'] ?? '');
                    $backup_retention_days = intval($_POST['backup_retention_days'] ?? 7);
                    $auto_backup = isset($_POST['auto_backup']) ? 1 : 0;
                    
                    // Validate CSRF token
                    if (!validateCSRFLite($_POST['csrf_token'])) {
                        throw new Exception("Invalid CSRF token");
                    }
                    
                    // Check if settings exist
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM admin_backup_settings");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    
                    if ($row['count'] > 0) {
                        // Update existing settings
                        $stmt = $conn->prepare("UPDATE admin_backup_settings SET backup_enabled = ?, backup_frequency = ?, backup_path = ?, backup_retention_days = ?, auto_backup = ? WHERE id = 1");
                        $stmt->bind_param("issii", $backup_enabled, $backup_frequency, $backup_path, $backup_retention_days, $auto_backup);
                        $stmt->execute();
                    } else {
                        // Insert new settings
                        $stmt = $conn->prepare("INSERT INTO admin_backup_settings (backup_enabled, backup_frequency, backup_path, backup_retention_days, auto_backup) VALUES (?, ?, ?, ?, ?)");
                        $stmt->bind_param("issii", $backup_enabled, $backup_frequency, $backup_path, $backup_retention_days, $auto_backup);
                        $stmt->execute();
                    }
                    
                    // Refresh settings
                    $stmt = $conn->prepare("SELECT * FROM admin_backup_settings LIMIT 1");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $backup_settings = $result->fetch_assoc();
                    
                    $success = "Backup settings updated successfully!";
                } catch (Exception $e) {
                    $error = "Error updating backup settings: " . $e->getMessage();
                }
                break;
                
            case 'update_email_settings':
                try {
                    $smtp_host = trim($_POST['smtp_host'] ?? '');
                    $smtp_port = intval($_POST['smtp_port'] ?? 587);
                    $smtp_username = trim($_POST['smtp_username'] ?? '');
                    $smtp_password = trim($_POST['smtp_password'] ?? '');
                    $email_from = trim($_POST['email_from'] ?? '');
                    $encryption = trim($_POST['encryption'] ?? 'tls');
                    
                    // Create table if it doesn't exist
                    $conn->query("CREATE TABLE IF NOT EXISTS admin_smtp_settings (
                        id INT PRIMARY KEY AUTO_INCREMENT,
                        smtp_host VARCHAR(255) NOT NULL,
                        smtp_port INT NOT NULL DEFAULT 587,
                        smtp_username VARCHAR(255) NOT NULL,
                        smtp_password VARCHAR(255) NOT NULL,
                        email_from VARCHAR(255) NOT NULL,
                        encryption VARCHAR(10) DEFAULT 'tls',
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    )");
                    
                    // Check if settings exist
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM admin_smtp_settings");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    
                    if ($row['count'] > 0) {
                        // Update existing settings
                        $stmt = $conn->prepare("UPDATE admin_smtp_settings SET smtp_host = ?, smtp_port = ?, smtp_username = ?, smtp_password = ?, email_from = ?, encryption = ? WHERE id = 1");
                        $stmt->bind_param("sissss", $smtp_host, $smtp_port, $smtp_username, $smtp_password, $email_from, $encryption);
                        $stmt->execute();
                    } else {
                        // Insert new settings
                        $stmt = $conn->prepare("INSERT INTO admin_smtp_settings (smtp_host, smtp_port, smtp_username, smtp_password, email_from, encryption) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("sissss", $smtp_host, $smtp_port, $smtp_username, $smtp_password, $email_from, $encryption);
                        $stmt->execute();
                    }
                    
                    // Refresh settings
                    $stmt = $conn->prepare("SELECT * FROM admin_smtp_settings LIMIT 1");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $smtp_settings = $result->fetch_assoc();
                    
                    $success = "Email settings updated successfully!";
                } catch (Exception $e) {
                    $error = "Error updating email settings: " . $e->getMessage();
                }
                break;
                
            case 'update_sms_settings':
                try {
                    $sms_provider = trim($_POST['sms_provider'] ?? 'mobitech');
                    $mobitech_api_key = trim($_POST['mobitech_api_key'] ?? '');
                    $mobitech_sender_id = trim($_POST['mobitech_sender_id'] ?? '');
                    $textsms_api_key = trim($_POST['textsms_api_key'] ?? '');
                    $textsms_partner_id = trim($_POST['textsms_partner_id'] ?? '');
                    $textsms_sender_id = trim($_POST['textsms_sender_id'] ?? '');
                    $sms_enabled = intval($_POST['sms_enabled'] ?? 0);
                    
                    // Validate provider
                    if (!in_array($sms_provider, ['mobitech', 'textsms'])) {
                        $error = "Invalid SMS provider";
                        break;
                    }
                    
                    // Validate sender ID lengths
                    if (!empty($mobitech_sender_id) && strlen($mobitech_sender_id) > 11) {
                        $error = "Mobitech sender ID must be 11 characters or less";
                        break;
                    }
                    if (!empty($textsms_sender_id) && strlen($textsms_sender_id) > 11) {
                        $error = "Text SMS sender ID must be 11 characters or less";
                        break;
                    }
                    
                    // Create table if it doesn't exist
                    $conn->query("CREATE TABLE IF NOT EXISTS admin_sms_settings (
                        id INT PRIMARY KEY AUTO_INCREMENT,
                        sms_provider VARCHAR(20) DEFAULT 'mobitech',
                        mobitech_api_key VARCHAR(255),
                        mobitech_sender_id VARCHAR(11),
                        textsms_api_key VARCHAR(255),
                        textsms_partner_id VARCHAR(255),
                        textsms_sender_id VARCHAR(11),
                        sms_enabled INT DEFAULT 0,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    )");
                    
                    // Update the existing settings row, or create it if none exists
                    $stmt = $conn->prepare("SELECT id FROM admin_sms_settings ORDER BY id ASC LIMIT 1");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $settings_row = $result->fetch_assoc();
                    
                    if ($settings_row) {
                        $settings_id = (int) $settings_row['id'];
                        $stmt = $conn->prepare("UPDATE admin_sms_settings SET sms_provider = ?, mobitech_api_key = ?, mobitech_sender_id = ?, textsms_api_key = ?, textsms_partner_id = ?, textsms_sender_id = ?, sms_enabled = ? WHERE id = ?");
                        $stmt->bind_param("ssssssii", $sms_provider, $mobitech_api_key, $mobitech_sender_id, $textsms_api_key, $textsms_partner_id, $textsms_sender_id, $sms_enabled, $settings_id);
                        $stmt->execute();
                    } else {
                        // Insert new settings
                        $stmt = $conn->prepare("INSERT INTO admin_sms_settings (sms_provider, mobitech_api_key, mobitech_sender_id, textsms_api_key, textsms_partner_id, textsms_sender_id, sms_enabled) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("ssssssi", $sms_provider, $mobitech_api_key, $mobitech_sender_id, $textsms_api_key, $textsms_partner_id, $textsms_sender_id, $sms_enabled);
                        $stmt->execute();
                    }
                    
                    // Refresh settings
                    $stmt = $conn->prepare("SELECT * FROM admin_sms_settings ORDER BY id ASC LIMIT 1");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $sms_settings = $result->fetch_assoc();
                    
                    $success = "SMS settings updated successfully!";
                } catch (Exception $e) {
                    $error = "Error updating SMS settings: " . $e->getMessage();
                }
                break;
            
            case 'update_mpesa_settings':
                try {
                    // Validate CSRF token
                    if (!validateCSRFLite($_POST['csrf_token'])) {
                        throw new Exception("Invalid CSRF token");
                    }
                    
                    $environment = $_POST['environment'] ?? 'sandbox';
                    $callback_base_url = $_POST['callback_base_url'] ?? '';
                    $consumer_key = $_POST['consumer_key'] ?? '';
                    $consumer_secret = $_POST['consumer_secret'] ?? '';
                    $passkey = $_POST['passkey'] ?? '';
                    $business_shortcode = $_POST['business_shortcode'] ?? '';
                    $stk_push_url = $_POST['stk_push_url'] ?? '';
                    $auth_url = $_POST['auth_url'] ?? '';
                    $b2c_url = $_POST['b2c_url'] ?? '';
                    $b2c_shortcode = $_POST['b2c_shortcode'] ?? '';
                    $b2c_initiator_name = $_POST['b2c_initiator_name'] ?? '';
                    $b2c_initiator_password = $_POST['b2c_initiator_password'] ?? '';
                    $b2c_command_id = $_POST['b2c_command_id'] ?? 'SalaryPayment';
                    $b2b_url = $_POST['b2b_url'] ?? '';
                    $b2b_shortcode = $_POST['b2b_shortcode'] ?? '';
                    $b2b_initiator_name = $_POST['b2b_initiator_name'] ?? '';
                    $b2b_initiator_password = $_POST['b2b_initiator_password'] ?? '';
                    $transaction_type = $_POST['transaction_type'] ?? 'CustomerPayBillOnline';
                    $timeout = intval($_POST['timeout'] ?? 30);
                    
                    // Create table if it doesn't exist (with B2B columns)
                    $conn->query("CREATE TABLE IF NOT EXISTS admin_mpesa_settings (
                        id INT PRIMARY KEY AUTO_INCREMENT,
                        environment VARCHAR(20) DEFAULT 'sandbox',
                        callback_base_url VARCHAR(255),
                        consumer_key VARCHAR(255),
                        consumer_secret VARCHAR(255),
                        passkey VARCHAR(255),
                        business_shortcode VARCHAR(20),
                        stk_push_url VARCHAR(255),
                        auth_url VARCHAR(255),
                        b2c_url VARCHAR(255),
                        b2c_shortcode VARCHAR(20),
                        b2c_initiator_name VARCHAR(100),
                        b2c_initiator_password VARCHAR(255),
                        b2c_command_id VARCHAR(50),
                        b2b_url VARCHAR(255),
                        b2b_shortcode VARCHAR(20),
                        b2b_initiator_name VARCHAR(100),
                        b2b_initiator_password VARCHAR(255),
                        transaction_type VARCHAR(50),
                        timeout INT DEFAULT 30,
                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    )");
                    // Add B2B columns if upgrading an older table
                    foreach (['b2b_url VARCHAR(255)', 'b2b_shortcode VARCHAR(20)', 'b2b_initiator_name VARCHAR(100)', 'b2b_initiator_password VARCHAR(255)'] as $colDef) {
                        $colName = explode(' ', $colDef)[0];
                        $conn->query("ALTER TABLE admin_mpesa_settings ADD COLUMN IF NOT EXISTS $colName " . substr($colDef, strlen($colName)+1));
                    }
                    // Blank password fields mean keep the currently saved secrets.
                    $existingSecrets = $conn->query("SELECT b2c_initiator_password, b2b_initiator_password FROM admin_mpesa_settings ORDER BY id LIMIT 1");
                    if ($existingSecrets && ($savedSecrets = $existingSecrets->fetch_assoc())) {
                        if ($b2c_initiator_password === '') $b2c_initiator_password = $savedSecrets['b2c_initiator_password'] ?? '';
                        if ($b2b_initiator_password === '') $b2b_initiator_password = $savedSecrets['b2b_initiator_password'] ?? '';
                    }
                    
                    // Check if settings exist
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM admin_mpesa_settings");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    
                    if ($row['count'] > 0) {
                        // Update existing settings
                        $stmt = $conn->prepare("UPDATE admin_mpesa_settings SET environment = ?, callback_base_url = ?, consumer_key = ?, consumer_secret = ?, passkey = ?, business_shortcode = ?, stk_push_url = ?, auth_url = ?, b2c_url = ?, b2c_shortcode = ?, b2c_initiator_name = ?, b2c_initiator_password = ?, b2c_command_id = ?, b2b_url = ?, b2b_shortcode = ?, b2b_initiator_name = ?, b2b_initiator_password = ?, transaction_type = ?, timeout = ? WHERE id = 1");
                        $stmt->bind_param("ssssssssssssssssssi", $environment, $callback_base_url, $consumer_key, $consumer_secret, $passkey, $business_shortcode, $stk_push_url, $auth_url, $b2c_url, $b2c_shortcode, $b2c_initiator_name, $b2c_initiator_password, $b2c_command_id, $b2b_url, $b2b_shortcode, $b2b_initiator_name, $b2b_initiator_password, $transaction_type, $timeout);
                        $stmt->execute();
                    } else {
                        // Insert new settings
                        $stmt = $conn->prepare("INSERT INTO admin_mpesa_settings (environment, callback_base_url, consumer_key, consumer_secret, passkey, business_shortcode, stk_push_url, auth_url, b2c_url, b2c_shortcode, b2c_initiator_name, b2c_initiator_password, b2c_command_id, b2b_url, b2b_shortcode, b2b_initiator_name, b2b_initiator_password, transaction_type, timeout) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("ssssssssssssssssssi", $environment, $callback_base_url, $consumer_key, $consumer_secret, $passkey, $business_shortcode, $stk_push_url, $auth_url, $b2c_url, $b2c_shortcode, $b2c_initiator_name, $b2c_initiator_password, $b2c_command_id, $b2b_url, $b2b_shortcode, $b2b_initiator_name, $b2b_initiator_password, $transaction_type, $timeout);
                        $stmt->execute();
                    }
                    
                    // Refresh settings
                    $stmt = $conn->prepare("SELECT * FROM admin_mpesa_settings LIMIT 1");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $mpesa_settings = $result->fetch_assoc();
                    
                    $success = "M-Pesa settings updated successfully!";
                } catch (Exception $e) {
                    $error = "Error updating M-Pesa settings: " . $e->getMessage();
                }
                break;

            case 'add_bank':
                try {
                    if (!validateCSRFLite($_POST['csrf_token'] ?? '')) {
                        throw new Exception("Invalid CSRF token");
                    }
                    $bank_name = trim($_POST['bank_name'] ?? '');
                    $paybill_number = trim($_POST['paybill_number'] ?? '');
                    $bank_code = trim($_POST['bank_code'] ?? '');
                    $account_hint = trim($_POST['account_hint'] ?? '');
                    $status = in_array($_POST['status'] ?? 'active', ['active', 'inactive']) ? $_POST['status'] : 'active';

                    if (empty($bank_name) || empty($paybill_number)) {
                        throw new Exception("Bank name and Paybill number are required");
                    }

                    $stmt = $conn->prepare("INSERT INTO banks (bank_name, bank_code, paybill_number, account_hint, status) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("sssss", $bank_name, $bank_code, $paybill_number, $account_hint, $status);
                    $stmt->execute();
                    $success = "Bank '{$bank_name}' (Paybill: {$paybill_number}) added successfully!";

                    $banks_res = $conn->query("SELECT * FROM banks ORDER BY bank_name ASC");
                    if ($banks_res) $banks = $banks_res->fetch_all(MYSQLI_ASSOC);
                } catch (Exception $e) {
                    $error = "Error adding bank: " . $e->getMessage();
                }
                break;

            case 'edit_bank':
                try {
                    if (!validateCSRFLite($_POST['csrf_token'] ?? '')) {
                        throw new Exception("Invalid CSRF token");
                    }
                    $bank_id = intval($_POST['bank_id'] ?? 0);
                    $bank_name = trim($_POST['bank_name'] ?? '');
                    $paybill_number = trim($_POST['paybill_number'] ?? '');
                    $bank_code = trim($_POST['bank_code'] ?? '');
                    $account_hint = trim($_POST['account_hint'] ?? '');
                    $status = in_array($_POST['status'] ?? 'active', ['active', 'inactive']) ? $_POST['status'] : 'active';

                    if ($bank_id <= 0 || empty($bank_name) || empty($paybill_number)) {
                        throw new Exception("Valid bank ID, bank name, and Paybill number are required");
                    }

                    $stmt = $conn->prepare("UPDATE banks SET bank_name = ?, bank_code = ?, paybill_number = ?, account_hint = ?, status = ? WHERE id = ?");
                    $stmt->bind_param("sssssi", $bank_name, $bank_code, $paybill_number, $account_hint, $status, $bank_id);
                    $stmt->execute();
                    $success = "Bank '{$bank_name}' updated successfully!";

                    $banks_res = $conn->query("SELECT * FROM banks ORDER BY bank_name ASC");
                    if ($banks_res) $banks = $banks_res->fetch_all(MYSQLI_ASSOC);
                } catch (Exception $e) {
                    $error = "Error updating bank: " . $e->getMessage();
                }
                break;

            case 'toggle_bank_status':
                try {
                    if (!validateCSRFLite($_POST['csrf_token'] ?? '')) {
                        throw new Exception("Invalid CSRF token");
                    }
                    $bank_id = intval($_POST['bank_id'] ?? 0);
                    $stmt = $conn->prepare("UPDATE banks SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
                    $stmt->bind_param("i", $bank_id);
                    $stmt->execute();
                    $success = "Bank status updated!";

                    $banks_res = $conn->query("SELECT * FROM banks ORDER BY bank_name ASC");
                    if ($banks_res) $banks = $banks_res->fetch_all(MYSQLI_ASSOC);
                } catch (Exception $e) {
                    $error = "Error toggling bank status: " . $e->getMessage();
                }
                break;

            case 'delete_bank':
                try {
                    if (!validateCSRFLite($_POST['csrf_token'] ?? '')) {
                        throw new Exception("Invalid CSRF token");
                    }
                    $bank_id = intval($_POST['bank_id'] ?? 0);
                    $stmt = $conn->prepare("DELETE FROM banks WHERE id = ?");
                    $stmt->bind_param("i", $bank_id);
                    $stmt->execute();
                    $success = "Bank deleted successfully!";

                    $banks_res = $conn->query("SELECT * FROM banks ORDER BY bank_name ASC");
                    if ($banks_res) $banks = $banks_res->fetch_all(MYSQLI_ASSOC);
                } catch (Exception $e) {
                    $error = "Error deleting bank: " . $e->getMessage();
                }
                break;
        }
    }
}

// Handle AJAX request for SMTP testing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'test_smtp') {
    header('Content-Type: application/json');
    
    $smtp_host = trim($_POST['smtp_host'] ?? '');
    $smtp_port = intval($_POST['smtp_port'] ?? 587);
    $smtp_username = trim($_POST['smtp_username'] ?? '');
    $smtp_password = trim($_POST['smtp_password'] ?? '');
    $email_from = trim($_POST['email_from'] ?? '');
    $encryption = trim($_POST['encryption'] ?? 'tls');
    
    if (empty($smtp_host) || empty($smtp_port) || empty($smtp_username) || empty($smtp_password) || empty($email_from)) {
        echo json_encode(['success' => false, 'error' => 'All SMTP fields are required']);
        exit();
    }
    
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $smtp_host;
        $mail->Port = $smtp_port;
        $mail->Username = $smtp_username;
        $mail->Password = $smtp_password;
        $mail->SMTPSecure = $encryption;
        
        // Use SMTP username as From address to match withdrawal system
        $mail->setFrom($smtp_username, 'Kenya EduHub');
        
        // Try to connect
        $mail->SMTPAuth = true;
        $mail->SMTPDebug = 0; // Disable debug output
        
        // Test connection by attempting to authenticate
        if ($mail->smtpConnect()) {
            $mail->smtpClose();
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to connect to SMTP server']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Settings - Kenya EduHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">
    <style>
        @font-face {
            font-family: 'Material Symbols Outlined';
            font-style: normal;
            font-weight: 100 700;
            font-display: swap;
            src: url('/assets/fonts/MaterialSymbolsOutlined.woff2') format('woff2');
        }

        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            font-size: 24px;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            white-space: nowrap;
            word-wrap: normal;
            direction: ltr;
            font-feature-settings: 'liga';
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            -webkit-font-smoothing: antialiased;
        }

        :root {
            --primary-color: #1a73e8;
            --secondary-color: #5f6368;
            --bg-color: #F0F4F9;
            --card-bg: #F0F4F9;
            --sidebar-width: 256px;
            --header-height: 64px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: var(--bg-color);
            font-family: 'Google Sans', 'Roboto', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 14px;
            color: #202124;
        }
        
        .sidebar {
            position: fixed;
            top: var(--header-height);
            left: 0;
            width: var(--sidebar-width);
            height: calc(100vh - var(--header-height));
            background: var(--bg-color);
            overflow-y: auto;
            transition: transform 0.3s ease;
            z-index: 999;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        
        .sidebar::-webkit-scrollbar {
            display: none;
        }
        
        .sidebar.collapsed {
            transform: translateX(-256px);
        }
        
        .sidebar-section {
            padding: 12px 0;
        }
        
        .sidebar-title {
            padding: 8px 24px;
            font-size: 12px;
            font-weight: 500;
            color: #5f6368;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            user-select: none;
        }
        
        .sidebar-title:hover {
            background: #f1f3f4;
        }
        
        .sidebar-title .chevron {
            transition: transform 0.3s ease;
        }
        
        .sidebar-title.collapsed .chevron {
            transform: rotate(-90deg);
        }
        
        .sidebar-links {
            max-height: 1000px;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        
        .sidebar-links.collapsed {
            max-height: 0;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 10px 24px;
            color: #5f6368;
            text-decoration: none;
            transition: background 0.2s;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
            font-size: 14px;
        }
        
        .nav-link:hover {
            background: #f1f3f4;
        }
        
        .nav-link.active {
            background: #e8f0fe;
            color: var(--primary-color);
        }
        
        .nav-link i {
            margin-right: 12px;
            font-size: 18px;
            width: 24px;
            text-align: center;
            color: #FF6B35;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--header-height);
            padding: 16px;
            transition: margin-left 0.3s ease;
        }

        .main-content.expanded {
            margin-left: 0;
        }
        
        .page-title {
            font-size: 22px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 24px;
        }
        
        .header {
            position: fixed !important;
            top: 0;
            left: 0;
            right: 0;
            height: var(--header-height);
            background: var(--card-bg);
            border-bottom: 1px solid #e8eaed;
            display: flex;
            align-items: center;
            padding: 0 24px;
            z-index: 1000;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        .menu-btn {
            background: none;
            border: none;
            cursor: pointer;
            padding: 12px;
            border-radius: 50%;
            color: #5f6368;
            transition: background 0.2s;
        }
        
        .menu-btn:hover {
            background: #f1f3f4;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 18px;
            font-weight: 400;
            color: #202124;
        }
        
        .logo i {
            color: var(--primary-color);
        }
        
        .header-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-256px);
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 16px;
                padding-top: calc(var(--header-height) + 16px);
            }

            /* Force oval inputs on mobile - override Bootstrap */
            input[type="text"],
            input[type="email"],
            input[type="number"],
            input[type="password"],
            select,
            textarea,
            .form-control,
            .form-select {
                border-radius: 25px !important;
                background: var(--bg-color) !important;
                color: var(--text-color) !important;
                border: 1px solid #dadce0 !important;
            }

            /* Force full width buttons on mobile */
            .btn,
            button[type="submit"],
            button[type="button"] {
                width: 100% !important;
                display: block !important;
            }

            /* Center card headers on mobile */
            .card-header {
                justify-content: center !important;
                text-align: center !important;
            }

            .card-header h2 {
                text-align: center !important;
            }

            /* Single column layout on mobile */
            .settings-grid {
                grid-template-columns: 1fr !important;
            }

            .row {
                display: flex !important;
                flex-direction: column !important;
                gap: 16px !important;
            }

            .col-md-6 {
                width: 100% !important;
                flex: 1 !important;
            }

            /* Override Bootstrap row */
            .row > div {
                width: 100% !important;
                margin-bottom: 16px !important;
            }
        }
        
        .settings-grid {
            display: flex;
            flex-direction: column;
            gap: 30px;
            margin-bottom: 32px;
        }
        
        .card {
            background: transparent;
            border-radius: 8px;
            border: 1px solid #e8eaed;
            overflow: hidden;
        }
        
        .card-header {
            background: transparent;
            padding: 20px 25px;
            border-bottom: 1px solid #e8eaed;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .card-header h2 {
            font-size: 20px;
            font-weight: 500;
            color: #202124;
            text-align: center;
        }
        
        .card-body {
            padding: 24px;
        }
        
        .btn {
            padding: 10px 24px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: background 0.2s;
            width: 100%;
        }

        .btn-primary {
            background: #FF6B35;
            color: white;
        }

        .btn-primary:hover {
            background: #e55a2b;
        }

        .btn-secondary {
            background: #f1f3f4;
            color: #202124;
        }

        .btn-secondary:hover {
            background: #e8eaed;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 500;
            color: #202124;
        }

        /* PDF-style table */
        .pdf-table {
            border: 2px solid #000 !important;
            border-collapse: collapse !important;
            background: #ffffff !important;
            font-family: 'Times New Roman', Times, serif !important;
        }

        .pdf-table thead {
            background: #f0f0f0 !important;
            border-bottom: 2px solid #000 !important;
        }

        .pdf-table th {
            border: 1px solid #000 !important;
            padding: 12px 15px !important;
            text-align: left !important;
            font-weight: bold !important;
            font-size: 14px !important;
            color: #000 !important;
            background: #f0f0f0 !important;
        }

        .pdf-table td {
            border: 1px solid #000 !important;
            padding: 12px 15px !important;
            font-size: 12px !important;
            color: #000 !important;
            font-family: 'Times New Roman', Times, serif !important;
        }

        .pdf-table tbody tr:nth-child(even) {
            background: #fafafa !important;
        }

        .pdf-table tbody tr:hover {
            background: #e8e8e8 !important;
        }

        /* Make backup section full width */
        #backupSection {
            width: 100%;
        }

        /* Make email section full width */
        #emailSection {
            width: 100%;
        }

        /* Mobile: Make backup form buttons full width */
        @media (max-width: 768px) {
            #backupSection .btn {
                width: 100% !important;
            }
        }

        /* Center all card headers */
        .card-header {
            justify-content: center !important;
            text-align: center !important;
        }

        .card-header h2,
        .card-header h3,
        .card-header h4,
        .card-header h5,
        .card-header h6 {
            text-align: center !important;
        }


        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #dadce0;
            border-radius: 25px;
            font-size: 14px;
            font-family: inherit;
            background: var(--bg-color);
            color: var(--text-color);
            transition: border-color 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        /* Bootstrap form-control override */
        .form-control,
        .form-select {
            border-radius: 25px !important;
            background: var(--bg-color) !important;
            color: var(--text-color) !important;
        }

        /* Mobile-specific high-priority overrides */
        @media (max-width: 768px) {
            input.form-control,
            select.form-control,
            select.form-select,
            textarea.form-control,
            input[type="text"].form-control,
            input[type="email"].form-control,
            input[type="number"].form-control,
            input[type="password"].form-control {
                border-radius: 25px !important;
                background: #f8f9fa !important;
                color: #202124 !important;
                -webkit-appearance: none !important;
                appearance: none !important;
            }

            button.btn,
            button.btn-primary,
            button.btn-secondary,
            button.btn-outline-primary {
                width: 100% !important;
                display: block !important;
                margin: 0 !important;
            }

            .card-header {
                justify-content: center !important;
                text-align: center !important;
            }

            .card-header h2 {
                text-align: center !important;
            }
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        
        .alert {
            padding: 16px 20px;
            border-radius: 4px;
            margin-bottom: 24px;
            border-left: 4px solid;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-success {
            background: #e6f4ea;
            border-color: #137333;
            color: #137333;
        }
        
        .alert-error {
            background: #fce8e6;
            border-color: #c5221f;
            color: #c5221f;
        }
        
        .alert i {
            font-size: 20px;
        }
        
        .toggle-switch {
            position: relative;
            width: 48px;
            height: 24px;
            background: #dadce0;
            border-radius: 12px;
            cursor: pointer;
            transition: background 0.267s ease;
        }
        
        .toggle-switch.active {
            background: var(--primary-color);
        }
        
        .toggle-switch::after {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 20px;
            height: 20px;
            background: white;
            border-radius: 50%;
            transition: transform 0.267s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
        }
        
        .toggle-switch.active::after {
            transform: translateX(24px);
        }
        
        .toggle-group {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        /* Terminal-like section */
        .terminal {
            background: #1e1e1e;
            color: #00ff00;
            font-family: 'Courier New', monospace;
            padding: 15px;
            border-radius: 5px;
            height: 300px;
            overflow-y: auto;
            border: 1px solid #333;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.4;
        }
        
        .terminal-line {
            margin: 2px 0;
            word-wrap: break-word;
        }
        
        .terminal-line.success {
            color: #00ff00;
        }
        
        .terminal-line.error {
            color: #ff0000;
        }
        
        .terminal-line.info {
            color: #00ffff;
        }
        
        .terminal-line.warning {
            color: #ffff00;
        }
        
        @media (max-width: 768px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        /* Keep the bank directory clean and report-like, with clear column rules. */
        #banksSection .banks-table-wrap {
            background: #fff;
            border: 1px solid #d8dee8;
            border-radius: 8px;
            overflow-x: auto;
        }

        #banksSection .banks-table {
            min-width: 760px;
            border-collapse: collapse;
            color: #263445;
            font-size: 13px;
        }

        #banksSection .banks-table thead th {
            padding: 13px 15px;
            background: #eaf0f7;
            color: #263445;
            border: 1px solid #d8dee8;
            border-bottom: 2px solid #bac7d8;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .045em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        #banksSection .banks-table tbody td {
            padding: 12px 15px;
            border: 1px solid #e1e6ed;
            vertical-align: middle;
        }

        #banksSection .banks-table tbody tr:nth-child(even) { background: #f8fafc; }
        #banksSection .banks-table tbody tr:hover { background: #eef5fc; }
        #banksSection .banks-table .bank-name { font-weight: 600; white-space: nowrap; }
        #banksSection .banks-table .bank-hint { min-width: 190px; color: #5f6b7a; }
        #banksSection .banks-table .bank-actions { min-width: 230px; white-space: nowrap; }

        @media (max-width: 768px) {
            #banksSection .banks-table-wrap { border-radius: 6px; }
        }

        /* Group M-Pesa fields into a compact grid while retaining the current theme colors. */
        .mpesa-settings-form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }
        .mpesa-settings-form > .card.mb-4 {
            min-width: 0;
            margin: 0 !important;
        }
        .mpesa-settings-form > .card.mb-4:has(#sandboxCard),
        .mpesa-settings-form > .card.mb-4:has(.alert-info),
        .mpesa-settings-form > .card.mb-4:last-of-type {
            grid-column: 1 / -1;
        }
        .mpesa-settings-form > .card.mb-4 .card-header { padding: 12px 16px; }
        .mpesa-settings-form > .card.mb-4 .card-body { padding: 16px !important; }

        #banksSection > .card-header { gap: 12px; flex-wrap: wrap; }
        #banksSection .bank-actions > div {
            display: flex !important;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 6px;
        }
        #banksSection .bank-actions form { display: inline-flex !important; }

        @media (max-width: 768px) {
            .mpesa-settings-form { grid-template-columns: 1fr; gap: 12px; }
            .mpesa-settings-form > .card.mb-4:has(#sandboxCard),
            .mpesa-settings-form > .card.mb-4:has(.alert-info),
            .mpesa-settings-form > .card.mb-4:last-of-type { grid-column: 1; }
            #banksSection > .card-header { align-items: flex-start !important; }
            #banksSection .banks-table .bank-actions { min-width: 170px; }
        }

        #currentSmsSettings .sms-settings-table,
        #currentSmtpSettings .smtp-settings-table,
        #currentMpesaSettings .mpesa-settings-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            color: #263445;
            font-size: 13px;
        }

        #currentSmsSettings .sms-settings-table td,
        #currentSmtpSettings .smtp-settings-table td,
        #currentMpesaSettings .mpesa-settings-table td {
            padding: 12px 16px;
            border: 1px solid #d8dee8;
            vertical-align: middle;
        }

        #currentSmsSettings .sms-settings-table tr:nth-child(even),
        #currentSmtpSettings .smtp-settings-table tr:nth-child(even),
        #currentMpesaSettings .mpesa-settings-table tr:nth-child(even) { background: #f8fafc; }
        #currentSmsSettings .sms-settings-table tr:hover,
        #currentSmtpSettings .smtp-settings-table tr:hover,
        #currentMpesaSettings .mpesa-settings-table tr:hover { background: #eef5fc; }
        #currentSmsSettings .sms-settings-table td:first-child,
        #currentSmtpSettings .smtp-settings-table td:first-child,
        #currentMpesaSettings .mpesa-settings-table td:first-child {
            width: 32%;
            background: #eaf0f7;
            color: #263445;
            white-space: nowrap;
        }
        #currentSmsSettings .sms-settings-table td:last-child,
        #currentSmtpSettings .smtp-settings-table td:last-child,
        #currentMpesaSettings .mpesa-settings-table td:last-child { overflow-wrap: anywhere; }
        #currentSmsSettings .sms-secret, #currentSmtpSettings .smtp-secret, #currentMpesaSettings .mpesa-secret { display: inline-block; min-width: 8rem; font-family: monospace; letter-spacing: .08em; }
        #currentSmsSettings .sms-toggle-icon, #currentSmtpSettings .smtp-toggle-icon, #currentMpesaSettings .mpesa-toggle-icon { font-size: 20px; line-height: 1; vertical-align: middle; }
        #currentSmsSettings .btn, #currentSmtpSettings .btn, #currentMpesaSettings .btn { width: auto !important; margin-bottom: 0 !important; }

        @media (max-width: 576px) {
            #currentSmsSettings .sms-settings-table td,
            #currentSmtpSettings .smtp-settings-table td,
            #currentMpesaSettings .mpesa-settings-table td { padding: 10px; }
            #currentSmsSettings .sms-settings-table td:first-child,
            #currentSmtpSettings .smtp-settings-table td:first-child,
            #currentMpesaSettings .mpesa-settings-table td:first-child { width: 42%; white-space: normal; }
        }
    </style>
    <style>
        /* COMPLETE OVERRIDE - Disable Bootstrap form styles */
        .form-control, .form-select, .form-check-input {
            border-radius: 25px !important;
            background: #f8f9fa !important;
            color: #202124 !important;
            border: 1px solid #dadce0 !important;
        }

        .btn {
            width: 100% !important;
            border-radius: 25px !important;
        }

        .card-header {
            justify-content: center !important;
            text-align: center !important;
        }

        .card-header h2 {
            text-align: center !important;
        }

        @media (max-width: 768px) {
            .form-control, .form-select, .form-check-input {
                border-radius: 25px !important;
                background: #f8f9fa !important;
                color: #202124 !important;
                border: 1px solid #dadce0 !important;
            }

            .btn {
                width: 100% !important;
                margin-bottom: 12px !important;
            }

            .card-header {
                justify-content: center !important;
                text-align: center !important;
            }

            .row {
                display: flex !important;
                flex-direction: column !important;
            }

            .col-md-6 {
                width: 100% !important;
            }

            /* Ensure backup button spacing on mobile */
            .btn-success {
                margin-top: 12px !important;
            }

            /* Fix toggle switch visibility on mobile - iOS-style toggle */
            .form-switch .form-check-input[type="checkbox"] {
                appearance: none !important;
                -webkit-appearance: none !important;
                -moz-appearance: none !important;
                width: 50px !important;
                height: 28px !important;
                background: #ccc !important;
                border-radius: 50px !important;
                position: relative !important;
                cursor: pointer !important;
                outline: none !important;
                border: none !important;
                transition: background 0.3s ease !important;
                box-shadow: inset 0 2px 4px rgba(0,0,0,0.1) !important;
            }

            .form-switch .form-check-input[type="checkbox"]::before {
                content: "" !important;
                position: absolute !important;
                width: 24px !important;
                height: 24px !important;
                border-radius: 50% !important;
                background: white !important;
                top: 2px !important;
                left: 2px !important;
                transition: transform 0.3s ease !important;
                box-shadow: 0 2px 4px rgba(0,0,0,0.2) !important;
            }

            .form-switch .form-check-input[type="checkbox"]:checked {
                background: #34C759 !important;
            }

            .form-switch .form-check-input[type="checkbox"]:checked::before {
                transform: translateX(22px) !important;
            }

            .form-check {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                gap: 16px !important;
                margin-bottom: 16px !important;
            }

            .form-check-label {
                font-size: 16px !important;
                font-weight: 500 !important;
                color: #333333 !important;
                cursor: pointer !important;
            }

            /* Make backup section full width on mobile */
            #backupSection {
                width: 100% !important;
                margin-left: 0 !important;
                margin-right: 0 !important;
            }

            /* PDF-style table */
            .pdf-table {
                border: 2px solid #000 !important;
                border-collapse: collapse !important;
                background: #ffffff !important;
                font-family: 'Times New Roman', Times, serif !important;
            }

            .pdf-table thead {
                background: #f0f0f0 !important;
                border-bottom: 2px solid #000 !important;
            }

            .pdf-table th {
                border: 1px solid #000 !important;
                padding: 12px 15px !important;
                text-align: left !important;
                font-weight: bold !important;
                font-size: 14px !important;
                color: #000 !important;
                background: #f0f0f0 !important;
            }

            .pdf-table td {
                border: 1px solid #000 !important;
                padding: 12px 15px !important;
                font-size: 12px !important;
                color: #000 !important;
                font-family: 'Times New Roman', Times, serif !important;
            }

            .pdf-table tbody tr:nth-child(even) {
                background: #fafafa !important;
            }

            .pdf-table tbody tr:hover {
                background: #e8e8e8 !important;
            }
        }
    </style>
    <style id="gsc-admin-settings-theme">
        :root {
            --gsc-blue: #1a73e8;
            --gsc-blue-hover: #1765cc;
            --gsc-text: #202124;
            --gsc-muted: #5f6368;
            --gsc-line: #dadce0;
            --gsc-panel: #fff;
        }

        body.dashboard-page {
            background: #F0F4F9 !important;
            color: var(--gsc-text) !important;
            font-family: Roboto, "Google Sans", Arial, sans-serif !important;
        }

        .main-content {
            padding: 24px 32px 48px !important;
        }

        .page-title {
            margin: 0 0 22px !important;
            font-size: 24px !important;
            font-weight: 400 !important;
            color: var(--gsc-text) !important;
        }

        .settings-container,
        .settings-grid {
            display: grid !important;
            grid-template-columns: minmax(0, 1fr) !important;
            gap: 16px !important;
        }

        .main-content .card {
            background: var(--gsc-panel) !important;
            border: 1px solid var(--gsc-line) !important;
            border-radius: 12px !important;
            box-shadow: 0 1px 2px rgba(60, 64, 67, .08) !important;
            overflow: hidden;
        }

        .main-content .card-header {
            min-height: 56px;
            justify-content: flex-start !important;
            gap: 8px;
            padding: 14px 20px !important;
            background: #fff !important;
            border-bottom: 1px solid #e8eaed !important;
            text-align: left !important;
            color: var(--gsc-text) !important;
            font-size: 16px;
            font-weight: 500;
        }

        .main-content .card-header h2,
        .main-content .card-header h3,
        .main-content .card-header h4,
        .main-content .card-header h5,
        .main-content .card-header h6 {
            margin: 0 !important;
            color: var(--gsc-text) !important;
            text-align: left !important;
            font-size: 16px !important;
            font-weight: 500 !important;
        }

        .main-content .card-header > .material-symbols-outlined {
            color: var(--gsc-muted);
        }

        .main-content .card-body {
            padding: 20px !important;
        }

        .main-content label,
        .main-content .form-label {
            color: #3c4043 !important;
            font-weight: 500;
        }

        .main-content .form-control,
        .main-content .form-select,
        .main-content input[type="text"],
        .main-content input[type="email"],
        .main-content input[type="number"],
        .main-content input[type="password"],
        .main-content textarea,
        .main-content select {
            min-height: 40px;
            padding: 9px 12px !important;
            border: 1px solid var(--gsc-line) !important;
            border-radius: 8px !important;
            background-color: #fff !important;
            color: var(--gsc-text) !important;
            box-shadow: none !important;
            font-size: 14px;
        }

        .main-content textarea { min-height: 96px; }

        .main-content .form-control:focus,
        .main-content .form-select:focus,
        .main-content input:focus,
        .main-content textarea:focus,
        .main-content select:focus {
            border-color: var(--gsc-blue) !important;
            box-shadow: 0 0 0 2px rgba(26, 115, 232, .14) !important;
            outline: 0;
        }

        .main-content .btn,
        .main-content button[type="submit"],
        .main-content button[type="button"],
        .main-content a.btn {
            display: inline-flex !important;
            width: auto !important;
            min-height: 38px;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 18px !important;
            border: 1px solid transparent !important;
            border-radius: 20px !important;
            box-shadow: none !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            line-height: 1.3;
            text-decoration: none;
            transition: background-color .16s ease, box-shadow .16s ease;
        }

        .main-content .btn-primary,
        .main-content button[type="submit"]:not(.btn),
        .main-content .btn-success {
            background: var(--gsc-blue) !important;
            border-color: var(--gsc-blue) !important;
            color: #fff !important;
        }

        .main-content .btn-primary:hover,
        .main-content button[type="submit"]:not(.btn):hover,
        .main-content .btn-success:hover {
            background: var(--gsc-blue-hover) !important;
            border-color: var(--gsc-blue-hover) !important;
            box-shadow: 0 1px 3px rgba(60, 64, 67, .25) !important;
        }

        .main-content .btn-secondary,
        .main-content .btn-outline-secondary {
            background: #fff !important;
            border-color: var(--gsc-line) !important;
            color: #3c4043 !important;
        }

        .main-content .btn-secondary:hover,
        .main-content .btn-outline-secondary:hover {
            background: #f1f3f4 !important;
        }

        .main-content .btn-outline-primary {
            background: #fff !important;
            border-color: var(--gsc-line) !important;
            color: var(--gsc-blue) !important;
        }

        .main-content .btn-outline-primary:hover {
            background: #f6fafe !important;
            border-color: #aecbfa !important;
        }

        .main-content .btn-danger,
        .main-content .btn-outline-danger {
            background: #fff !important;
            border-color: #dadce0 !important;
            color: #b3261e !important;
        }

        .main-content .btn-danger:hover,
        .main-content .btn-outline-danger:hover {
            background: #fce8e6 !important;
        }

        .main-content .btn-link {
            border: 0 !important;
            background: transparent !important;
            color: var(--gsc-blue) !important;
        }

        .main-content .btn-sm {
            min-height: 32px;
            padding: 5px 12px !important;
            border-radius: 16px !important;
            font-size: 13px !important;
        }

        .main-content .form-check-label { color: #3c4043 !important; }
        #sandboxCard, #productionCard { min-height: 92px; display: flex; align-items: center; border-radius: 12px !important; transition: border-color .18s ease, background-color .18s ease, box-shadow .18s ease; }
        #sandboxCard.active-environment, #productionCard.active-environment { border-color: #1a73e8 !important; background: #e8f0fe !important; box-shadow: inset 0 0 0 1px #1a73e8; }
        .environment-active-indicator { display: none; align-items: center; gap: 4px; margin-left: auto; color: #174ea6; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .active-environment .environment-active-indicator { display: inline-flex; }
        .environment-active-indicator .material-symbols-outlined { font-size: 16px; }
        .main-content .form-check-input[type="checkbox"] {
            width: 18px !important;
            height: 18px !important;
            min-height: 18px !important;
            padding: 0 !important;
            border: 1px solid #5f6368 !important;
            border-radius: 3px !important;
            background: #fff !important;
            box-shadow: none !important;
        }

        .main-content .form-switch .form-check-input[type="checkbox"] {
            appearance: none !important;
            -webkit-appearance: none !important;
            position: relative !important;
            width: 36px !important;
            height: 20px !important;
            min-height: 20px !important;
            margin: 0 10px 0 0 !important;
            padding: 0 !important;
            border: 0 !important;
            border-radius: 999px !important;
            background-color: #c4c7c5 !important;
            background-image: none !important;
            box-shadow: none !important;
            cursor: pointer;
            transition: background-color .18s ease !important;
        }

        .main-content .form-switch .form-check-input[type="checkbox"]::before {
            content: "" !important;
            position: absolute !important;
            top: 2px !important;
            left: 2px !important;
            width: 16px !important;
            height: 16px !important;
            border-radius: 50% !important;
            background: #fff !important;
            box-shadow: 0 1px 2px rgba(60, 64, 67, .3) !important;
            transform: translateX(0) !important;
            transition: transform .18s ease !important;
        }

        .main-content .form-switch .form-check-input[type="checkbox"]:checked {
            border-color: var(--gsc-blue) !important;
            background-color: var(--gsc-blue) !important;
        }

        .main-content .form-switch .form-check-input[type="checkbox"]:checked::before {
            transform: translateX(16px) !important;
        }

        .main-content .form-switch .form-check-input[type="checkbox"]:focus-visible {
            outline: 3px solid rgba(26, 115, 232, .22) !important;
            outline-offset: 2px;
        }

        @media (max-width: 768px) {
            .main-content .form-switch { min-height: 44px; align-items: center; }
            .main-content .form-switch .form-check-input[type="checkbox"] { flex: 0 0 36px; }
            .main-content .form-switch .form-check-label { font-size: 14px !important; }
        }

        .main-content table:not(.pdf-table) {
            color: var(--gsc-text);
            border-color: #e8eaed;
        }

        .main-content .pdf-table {
            width: 100%;
            border: 1px solid var(--gsc-line) !important;
            border-collapse: separate !important;
            border-spacing: 0;
            border-radius: 8px;
            overflow: hidden;
            background: #fff !important;
            font-family: Roboto, Arial, sans-serif !important;
        }

        .main-content .pdf-table thead,
        .main-content .pdf-table th {
            background: #f8fafd !important;
            border-color: #e8eaed !important;
        }

        .main-content .pdf-table th {
            color: #5f6368 !important;
            font-size: 12px !important;
            font-weight: 500 !important;
        }

        .main-content .pdf-table td {
            color: #3c4043 !important;
            font-size: 13px !important;
            border-color: #e8eaed !important;
            font-family: Roboto, Arial, sans-serif !important;
        }

        .main-content .pdf-table tbody tr:nth-child(even) { background: #f8fafd !important; }
        .main-content .pdf-table tbody tr:hover { background: #f0f4f9 !important; }
        .main-content .card,
        .main-content .card-header,
        .main-content .card-body,
        .main-content .pdf-table,
        .main-content .pdf-table td,
        .main-content table:not(.pdf-table) td,
        .main-content .sms-settings-table,
        .main-content .smtp-settings-table,
        .main-content .mpesa-settings-table { background-color: #F0F4F9 !important; }
        .main-content .pdf-table th,
        .main-content table:not(.pdf-table) th { background-color: #eef2f7 !important; }
        body.dashboard-page,
        body.dashboard-page .main-content,
        body.dashboard-page .settings-container,
        body.dashboard-page .settings-grid,
        body.dashboard-page .main-content .card,
        body.dashboard-page .main-content .card-header,
        body.dashboard-page .main-content .card-body,
        body.dashboard-page .main-content .table-responsive,
        body.dashboard-page .main-content table,
        body.dashboard-page .main-content table td { background-color: #F0F4F9 !important; }
        body.dashboard-page .main-content table th { background-color: #e7edf5 !important; }
        body.dashboard-page .main-content { padding-bottom: 0 !important; }
        body.dashboard-page ~ .kenya-eduhub-footer-unique-2026 { margin-top: 0 !important; }
        /* Keep one clear card per settings section; flatten nested Bootstrap cards. */
        .settings-container > .card .card:not(#sandboxCard):not(#productionCard),
        .settings-container > .card .card:not(#sandboxCard):not(#productionCard) .card-body,
        .settings-container > .card .card:not(#sandboxCard):not(#productionCard) .card-header {
            border-color: transparent !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }
        .settings-container > .card .card:not(#sandboxCard):not(#productionCard) {
            margin: 0 0 16px !important;
            border-bottom: 1px solid #d8e0ea !important;
            overflow: visible;
        }
        .settings-container > .card .card:not(#sandboxCard):not(#productionCard) .card-header {
            min-height: auto;
            padding: 12px 0 !important;
            background: transparent !important;
        }
        .settings-container > .card .card:not(#sandboxCard):not(#productionCard) .card-body { padding: 12px 0 !important; }
        .main-content .alert { border-radius: 8px; }

        @media (max-width: 768px) {
            .main-content { padding: 16px !important; }
            .main-content .btn,
            .main-content button[type="submit"],
            .main-content button[type="button"] {
                width: auto !important;
                display: inline-flex !important;
            }
            .main-content .card-body { padding: 16px !important; }
        }
    </style>
</head>
<body class="dashboard-page">
    <!-- Header -->
    <?php require_once 'includes/header.php'; ?>
    
    <!-- Sidebar -->
    <?php 
    $active_page = 'settings';
    require_once 'includes/sidebar.php'; 
    ?>
    
    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <h1 class="page-title">Settings</h1>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Settings Grid -->
        <div class="settings-container">
            <!-- Site Settings -->
            <div class="card mb-4">
                <div class="card-header">
                    <span class="material-symbols-outlined me-2">public</span> Site Settings
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_site_settings">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Site Name</label>
                            <input type="text" id="site_name" name="site_name" value="<?php echo htmlspecialchars($site_settings['site_name'] ?? 'Kenya EduHub'); ?>" placeholder="Enter site name" required style="width: 100%; padding: 10px 14px; border: 1px solid #dadce0; border-radius: 25px; font-size: 14px; background: #f8f9fa; color: #202124;">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Site Description</label>
                            <textarea id="site_description" name="site_description" placeholder="Enter site description..." style="width: 100%; padding: 10px 14px; border: 1px solid #dadce0; border-radius: 25px; font-size: 14px; background: #f8f9fa; color: #202124; resize: vertical;"><?php echo htmlspecialchars($site_settings['site_description'] ?? 'Educational resource management system for Kenyan schools'); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Admin Email</label>
                            <input type="email" id="admin_email" name="admin_email" value="<?php echo htmlspecialchars($site_settings['admin_email'] ?? 'admin@kenyaeduhub.com'); ?>" placeholder="Enter admin email" required style="width: 100%; padding: 10px 14px; border: 1px solid #dadce0; border-radius: 25px; font-size: 14px; background: #f8f9fa; color: #202124;">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Max File Size (MB)</label>
                                <input type="number" id="max_file_size" name="max_file_size" value="<?php echo htmlspecialchars($site_settings['max_file_size'] ?? 10); ?>" min="1" max="100" placeholder="Enter max file size" style="width: 100%; padding: 10px 14px; border: 1px solid #dadce0; border-radius: 25px; font-size: 14px; background: #f8f9fa; color: #202124;">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Allowed Extensions</label>
                                <input type="text" id="allowed_extensions" name="allowed_extensions" value="<?php echo htmlspecialchars($site_settings['allowed_extensions'] ?? 'pdf,doc,docx,ppt,pptx,xls,xlsx,txt'); ?>" placeholder="e.g., pdf,doc,docx" style="width: 100%; padding: 10px 14px; border: 1px solid #dadce0; border-radius: 25px; font-size: 14px; background: #f8f9fa; color: #202124;">
                            </div>
                        </div>

                        <button type="submit" style="width: 100%; padding: 10px 24px; border: none; border-radius: 25px; cursor: pointer; font-size: 14px; font-weight: 500; background: #FF6B35; color: white; margin-bottom: 30px;">
                            <span class="material-symbols-outlined me-2">save</span> Save Changes
                        </button>
                    </form>
                </div>
            </div>

            <!-- System Settings -->
            <div class="card mb-4">
                <div class="card-header">
                    <span class="material-symbols-outlined me-2">settings</span> System Settings
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_system_settings">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="maintenance_mode" name="maintenance_mode" <?php echo ($system_settings['maintenance_mode'] ?? 0) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="maintenance_mode">Maintenance Mode</label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="debug_mode" name="debug_mode" <?php echo ($system_settings['debug_mode'] ?? 0) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="debug_mode">Debug Mode</label>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Session Timeout (minutes)</label>
                                <input type="number" class="form-control" id="session_timeout" name="session_timeout" value="<?php echo htmlspecialchars($system_settings['session_timeout'] ?? 30); ?>" min="5" max="120" placeholder="Enter session timeout">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Max Login Attempts</label>
                                <input type="number" class="form-control" id="max_login_attempts" name="max_login_attempts" value="<?php echo htmlspecialchars($system_settings['max_login_attempts'] ?? 5); ?>" min="3" max="10" placeholder="Enter max attempts">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" style="margin-bottom: 30px;">
                            <span class="material-symbols-outlined me-2">save</span> Save Changes
                        </button>
                    </form>
                </div>
            </div>

            <!-- Backup Settings -->
            <div class="card mb-4" id="backupSection">
                <div class="card-header">
                    <span class="material-symbols-outlined me-2">backup</span> Backup Settings
                </div>
                <div class="card-body" style="padding: 0;">
                    <div class="card mb-3" style="background: var(--bg-color); padding: 20px; border-radius: 8px;">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_backup_settings">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="backup_enabled" name="backup_enabled" <?php echo ($backup_settings['backup_enabled'] ?? 0) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="backup_enabled">Enable Backups</label>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Backup Frequency</label>
                                <select class="form-select" id="backup_frequency" name="backup_frequency">
                                    <option value="hourly" <?php echo ($backup_settings['backup_frequency'] ?? 'daily') === 'hourly' ? 'selected' : ''; ?>>Hourly</option>
                                    <option value="daily" <?php echo ($backup_settings['backup_frequency'] ?? 'daily') === 'daily' ? 'selected' : ''; ?>>Daily</option>
                                    <option value="weekly" <?php echo ($backup_settings['backup_frequency'] ?? 'daily') === 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                                    <option value="monthly" <?php echo ($backup_settings['backup_frequency'] ?? 'daily') === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Backup Path</label>
                                <input type="text" class="form-control" id="backup_path" name="backup_path" value="<?php echo htmlspecialchars($backup_settings['backup_path'] ?? '../backups'); ?>" placeholder="Enter backup directory path">
                                <small class="text-muted">Relative or absolute path to store backup files</small>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Retention Period (days)</label>
                                    <input type="number" class="form-control" id="backup_retention_days" name="backup_retention_days" value="<?php echo htmlspecialchars($backup_settings['backup_retention_days'] ?? 7); ?>" min="1" max="365" placeholder="Enter retention days">
                                    <small class="text-muted">How long to keep backup files</small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" id="auto_backup" name="auto_backup" <?php echo ($backup_settings['auto_backup'] ?? 0) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="auto_backup">Auto Backup</label>
                                    </div>
                                    <small class="text-muted">Automatically create backups on schedule</small>
                                </div>
                            </div>

                            <div style="margin-bottom: 20px;">
                                <button type="submit" class="btn btn-primary" style="width: 100%;">
                                    <span class="material-symbols-outlined me-2">save</span> Save Changes
                                </button>
                            </div>
                            <div style="margin-bottom: 20px;">
                                <button type="button" class="btn btn-success" onclick="triggerBackup()" style="width: 100%;">
                                    <span class="material-symbols-outlined me-2">download</span> Backup Now
                                </button>
                            </div>
                            <div>
                                <button type="button" class="btn btn-danger" onclick="clearBackups()" style="width: 100%;">
                                    <span class="material-symbols-outlined me-2">delete</span> Clear Backups
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Recent Backups -->
                    <?php if (!empty($backup_files)): ?>
                    <div class="mt-4">
                        <h6 class="mb-3">Recent Backups</h6>
                        <div class="table-responsive">
                            <table class="pdf-table">
                                <thead>
                                    <tr>
                                        <th>File Name</th>
                                        <th>Size</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($backup_files as $file): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($file['name']); ?></td>
                                        <td><?php echo formatBytes($file['size']); ?></td>
                                        <td><?php echo date('Y-m-d H:i:s', $file['date']); ?></td>
                                        <td>
                                            <a href="<?php echo htmlspecialchars($backup_path . '/' . $file['name']); ?>" class="btn btn-sm btn-outline-primary" download>
                                                <span class="material-symbols-outlined me-2">download</span> Download
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="mt-4">
                        <p class="text-muted">No backups found. Click "Backup Now" to create your first backup.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Email Settings -->
            <div class="card mb-4" id="emailSection">
                <div class="card-header">
                    <span class="material-symbols-outlined me-2">email</span> Email SMTP Settings
                </div>
                <div class="card-body" style="padding: 0;">
                    <!-- Current Settings Display -->
                    <div class="card mb-3" id="currentSmtpSettings" style="display: <?php echo !empty($smtp_settings) ? 'block' : 'none'; ?>; background: var(--bg-color); padding: 0; border-radius: 8px;">
                        <h5 class="mb-3" style="padding: 20px 20px 10px 20px;">Current SMTP Settings</h5>
                        <div class="table-responsive" style="width: 100%;">
                            <table class="smtp-settings-table">
                                <tr>
                                    <td><strong>SMTP Host:</strong></td>
                                    <td><?php echo htmlspecialchars($smtp_settings['smtp_host'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>SMTP Port:</strong></td>
                                    <td><?php echo htmlspecialchars($smtp_settings['smtp_port'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>SMTP Username:</strong></td>
                                    <td><?php echo htmlspecialchars($smtp_settings['smtp_username'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>SMTP Password:</strong></td>
                                    <td>
                                        <span id="displayPassword" class="smtp-secret" data-masked="true">••••••••••••••••</span>
                                        <button type="button" class="btn btn-sm btn-link" aria-label="Show SMTP password" onclick="toggleDisplayPassword()" style="padding: 0; margin-left: 10px;">
                                            <span id="displayPasswordIcon" class="material-symbols-outlined smtp-toggle-icon">visibility</span>
                                        </button>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>From Email:</strong></td>
                                    <td><?php echo htmlspecialchars($smtp_settings['email_from'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Encryption:</strong></td>
                                    <td><?php echo htmlspecialchars($smtp_settings['encryption'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Last Updated:</strong></td>
                                    <td><?php echo !empty($smtp_settings['updated_at']) ? date('Y-m-d H:i:s', strtotime($smtp_settings['updated_at'])) : '-'; ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="card mb-3" style="background: var(--bg-color); padding: 20px; border-radius: 8px;">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_email_settings">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">SMTP Host</label>
                            <input type="text" class="form-control" id="smtp_host" name="smtp_host" placeholder="smtp.gmail.com" value="<?php echo htmlspecialchars($smtp_settings['smtp_host'] ?? 'smtp.gmail.com'); ?>">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">SMTP Port</label>
                                <input type="number" class="form-control" id="smtp_port" name="smtp_port" value="<?php echo htmlspecialchars($smtp_settings['smtp_port'] ?? 587); ?>" placeholder="Enter SMTP port">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Encryption</label>
                                <select class="form-control" id="encryption" name="encryption">
                                    <option value="">Select encryption</option>
                                    <option value="tls" <?php echo ($smtp_settings['encryption'] ?? 'tls') === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                    <option value="ssl" <?php echo ($smtp_settings['encryption'] ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">From Email</label>
                                <input type="email" class="form-control" id="email_from" name="email_from" placeholder="noreply@kenyaeduhub.com" value="<?php echo htmlspecialchars($smtp_settings['email_from'] ?? 'noreply@kenyaeduhub.com'); ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">SMTP Username</label>
                                <input type="text" class="form-control" id="smtp_username" name="smtp_username" placeholder="your-email@gmail.com" value="<?php echo htmlspecialchars($smtp_settings['smtp_username'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">SMTP Password</label>
                            <input type="password" class="form-control" id="smtp_password" name="smtp_password" placeholder="Enter SMTP password" value="<?php echo htmlspecialchars($smtp_settings['smtp_password'] ?? ''); ?>">
                        </div>

                        <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid #e8eaed;">
                            <div style="margin-bottom: 12px;">
                                <button type="button" class="btn btn-secondary" style="width: 100%;">Cancel</button>
                            </div>
                            <div style="margin-bottom: 12px;">
                                <button type="button" class="btn btn-success" onclick="testSmtpConnection()" style="width: 100%;">
                                    <span class="material-symbols-outlined me-2">science</span> Test Connection
                                </button>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary" style="width: 100%;">
                                    <span class="material-symbols-outlined" aria-hidden="true">save</span> Save Changes
                                </button>
                            </div>
                        </div>
                    </form>
                    </div>

                    <!-- Terminal Output Section -->
                    <div class="mt-4">
                        <h5 class="mb-2">SMTP Connection Test Output</h5>
                        <div id="terminal" class="terminal">
                            <div class="terminal-line info" id="terminalPath">Ready to test SMTP connection...</div>
                            <div class="terminal-line info">Enter SMTP settings above, then click "Test Connection"</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Live Settings -->
            <div class="card mb-4" id="liveVideoSettings">
                <div class="card-header">
                    <span class="material-symbols-outlined me-2" aria-hidden="true">video_settings</span> Live
                </div>
                <div class="card-body">
                    <p class="text-muted">Manage the two video servers used by school and parent live rooms. Server secrets stay on the server and are not shown after saving.</p>
                    <?php if (!$video_meeting_settings_ready): ?>
                        <div class="alert alert-warning" role="status">Apply <code>database/migrate_admin_live_video_credentials.sql</code> to <code>users_db</code> to enable database-managed video credentials. This page does not run SQL automatically.</div>
                    <?php endif; ?>
                    <div class="mb-3 p-3 rounded" style="border:1px solid #dfe4eb;background:var(--bg-color);">
                        <h3 class="h6 mb-2">Current configuration</h3>
                        <div>Server 1: <strong><?php echo $video_livekit_url !== '' && $video_livekit_api_key !== '' && $video_livekit_secret_configured ? 'Configured' : 'Not configured'; ?></strong><?php if ($video_livekit_url !== ''): ?> · <?php echo htmlspecialchars($video_livekit_url, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></div>
                        <div class="mt-1">Server 2: <strong><?php echo $video_zego_app_id !== '' && $video_zego_app_id !== '0' && $video_zego_secret_configured ? 'Configured' : 'Not configured'; ?></strong><?php if ($video_zego_app_id !== '' && $video_zego_app_id !== '0'): ?> · App ID <?php echo htmlspecialchars($video_zego_app_id, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?><?php if ($video_zego_server_url !== ''): ?> · <?php echo htmlspecialchars($video_zego_server_url, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></div>
                        <?php if (!empty($video_meeting_settings['updated_at'])): ?><small class="text-muted d-block mt-2">Database settings last saved <?php echo htmlspecialchars((string) $video_meeting_settings['updated_at'], ENT_QUOTES, 'UTF-8'); ?>.</small><?php elseif (!$video_meeting_settings_ready || empty($video_meeting_settings)): ?><small class="text-muted d-block mt-2">The displayed values are coming from the existing server configuration until they are saved here.</small><?php endif; ?>
                    </div>
                    <form method="POST" autocomplete="off">
                        <input type="hidden" name="action" value="update_live_video_settings">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                        <fieldset <?php echo !$video_meeting_settings_ready ? 'disabled' : ''; ?>>
                            <div class="row g-3">
                                <div class="col-12"><h3 class="h5 mb-0">Server 1</h3><p class="text-muted mb-0">Used by scheduled school meetings.</p></div>
                                <div class="col-12 col-md-6"><label class="form-label" for="livekitUrl">Server URL</label><input class="form-control" type="url" id="livekitUrl" name="livekit_url" value="<?php echo htmlspecialchars($video_livekit_url, ENT_QUOTES, 'UTF-8'); ?>" placeholder="wss://your-project.example"></div>
                                <div class="col-12 col-md-6"><label class="form-label" for="livekitApiKey">API key</label><input class="form-control" type="text" id="livekitApiKey" name="livekit_api_key" value="<?php echo htmlspecialchars($video_livekit_api_key, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter Server 1 API key"></div>
                                <div class="col-12"><label class="form-label" for="livekitApiSecret">API secret</label><input class="form-control" type="password" id="livekitApiSecret" name="livekit_api_secret" value="" autocomplete="new-password" placeholder="<?php echo $video_livekit_secret_configured ? 'Leave blank to keep the current secret' : 'Enter Server 1 API secret'; ?>"><div class="form-text">The current secret is never sent back to this form.</div></div>
                                <div class="col-12"><label class="form-check-label"><input class="form-check-input me-2" type="checkbox" name="clear_livekit_credentials" value="1">Clear all Server 1 credentials</label></div>

                                <div class="col-12 mt-4"><h3 class="h5 mb-0">Server 2</h3><p class="text-muted mb-0">Used by the Live Room. The server URL is optional for this web setup but is saved with the server details.</p></div>
                                <div class="col-12 col-md-4"><label class="form-label" for="zegoAppId">App ID</label><input class="form-control" type="text" inputmode="numeric" pattern="[0-9]*" id="zegoAppId" name="zego_app_id" value="<?php echo htmlspecialchars($video_zego_app_id, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter Server 2 App ID"></div>
                                <div class="col-12 col-md-8"><label class="form-label" for="zegoServerUrl">Server URL (optional)</label><input class="form-control" type="url" id="zegoServerUrl" name="zego_server_url" value="<?php echo htmlspecialchars($video_zego_server_url, ENT_QUOTES, 'UTF-8'); ?>" placeholder="wss://your-project-api.example/ws"></div>
                                <div class="col-12"><label class="form-label" for="zegoServerSecret">Server secret</label><input class="form-control" type="password" id="zegoServerSecret" name="zego_server_secret" value="" autocomplete="new-password" placeholder="<?php echo $video_zego_secret_configured ? 'Leave blank to keep the current secret' : 'Enter the 32-character Server 2 secret'; ?>"><div class="form-text">PHP uses this secret to generate short-lived room tokens.</div></div>
                                <div class="col-12"><label class="form-check-label"><input class="form-check-input me-2" type="checkbox" name="clear_zego_credentials" value="1">Clear all Server 2 credentials</label></div>
                                <div class="col-12"><button class="btn btn-primary" type="submit"><span class="material-symbols-outlined align-middle me-1" aria-hidden="true">save</span>Save video settings</button></div>
                            </div>
                        </fieldset>
                    </form>
                </div>
            </div>

            <!-- Backup Settings -->
            <div class="card mb-4">
                <div class="card-header">
                    <span class="material-symbols-outlined me-2">backup</span> Backup Settings
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="auto_backup" name="auto_backup">
                                <label class="form-check-label" for="auto_backup">Auto Backup</label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Backup Frequency</label>
                            <select class="form-control" id="backup_frequency" name="backup_frequency">
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Retention Period (days)</label>
                            <input type="number" class="form-control" id="backup_retention" name="backup_retention" value="30" min="7" max="365">
                        </div>

                        <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid #e8eaed;">
                            <div style="margin-bottom: 12px;">
                                <button type="button" class="btn btn-secondary" style="width: 100%;">
                                    <span class="material-symbols-outlined" aria-hidden="true">delete</span> Clear Backups
                                </button>
                            </div>
                            <div>
                                <button type="button" class="btn btn-primary" style="width: 100%;">
                                    <span class="material-symbols-outlined me-2">download</span> Download Backup
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Current SMS Settings -->
            <div class="card mb-4" id="currentSmsSettings" style="display: <?php echo !empty($sms_settings) ? 'block' : 'none'; ?>;">
                <div class="card-header">
                    <span class="material-symbols-outlined me-2" aria-hidden="true">sms</span> Current SMS Settings
                </div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive" style="width: 100%;">
                        <table class="sms-settings-table">
                            <tr>
                                <td><strong>SMS Provider:</strong></td>
                                <td><?php echo htmlspecialchars($sms_settings['sms_provider'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Mobitech API Key:</strong></td>
                                <td>
                                    <span id="displayMobitechKey" class="sms-secret" data-masked="true">••••••••••••••••</span>
                                    <button type="button" class="btn btn-sm btn-link" aria-label="Show Mobitech API key" onclick="toggleMobitechKey()" style="padding: 0; margin-left: 10px;">
                                        <span id="displayMobitechKeyIcon" class="material-symbols-outlined sms-toggle-icon">visibility</span>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Mobitech Sender ID:</strong></td>
                                <td><?php echo htmlspecialchars($sms_settings['mobitech_sender_id'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Text SMS API Key:</strong></td>
                                <td>
                                    <span id="displayTextsmsKey" class="sms-secret" data-masked="true">••••••••••••••••</span>
                                    <button type="button" class="btn btn-sm btn-link" aria-label="Show Text SMS API key" onclick="toggleTextsmsKey()" style="padding: 0; margin-left: 10px;">
                                        <span id="displayTextsmsKeyIcon" class="material-symbols-outlined sms-toggle-icon">visibility</span>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Text SMS Partner ID:</strong></td>
                                <td><?php echo htmlspecialchars($sms_settings['textsms_partner_id'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Text SMS Sender ID:</strong></td>
                                <td><?php echo htmlspecialchars($sms_settings['textsms_sender_id'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>SMS Enabled:</strong></td>
                                <td><?php echo ($sms_settings['sms_enabled'] ?? 0) ? 'Yes' : 'No'; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Last Updated:</strong></td>
                                <td><?php echo !empty($sms_settings['updated_at']) ? date('Y-m-d H:i:s', strtotime($sms_settings['updated_at'])) : '-'; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- SMS Settings Form -->
            <form method="POST">
                <input type="hidden" name="action" value="update_sms_settings">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

            <!-- SMS Provider Selection -->
            <div class="card mb-4">
                <div class="card-header">
                    <span class="material-symbols-outlined me-2">sms</span> SMS Provider
                </div>
                <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card p-3" style="border: 2px solid <?php echo ($sms_settings['sms_provider'] ?? 'mobitech') === 'mobitech' ? '#007bff' : '#e0e0e0'; ?>; cursor: pointer;" id="mobitechCard" onclick="selectSmsProvider('mobitech')">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="sms_provider" value="mobitech" id="mobitechProvider" <?php echo ($sms_settings['sms_provider'] ?? 'mobitech') === 'mobitech' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="mobitechProvider">
                                        <strong>Mobitech</strong>
                                        <br><small class="text-muted">Reliable SMS gateway for Kenya</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card p-3" style="border: 2px solid <?php echo ($sms_settings['sms_provider'] ?? 'mobitech') === 'textsms' ? '#007bff' : '#e0e0e0'; ?>; cursor: pointer;" id="textsmsCard" onclick="selectSmsProvider('textsms')">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="sms_provider" value="textsms" id="textsmsProvider" <?php echo ($sms_settings['sms_provider'] ?? 'mobitech') === 'textsms' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="textsmsProvider">
                                        <strong>Text SMS</strong>
                                        <br><small class="text-muted">Alternative SMS provider</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

                <!-- Mobitech API Key -->
                <div class="card mb-4" id="mobitechFields">
                    <div class="card-header">
                        <span class="material-symbols-outlined me-2">vpn_key</span> Mobitech API Key
                    </div>
                    <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                        <label class="form-label">Mobitech API Key</label>
                        <input type="password" class="form-control" id="mobitech_api_key" name="mobitech_api_key" placeholder="Enter your Mobitech API key" value="<?php echo htmlspecialchars($sms_settings['mobitech_api_key'] ?? ''); ?>">
                        <small class="text-muted">Get your API key from <a href="https://mobitech.co.ke" target="_blank">Mobitech</a></small>
                    </div>
                </div>

                <!-- Mobitech Sender ID -->
                <div class="card mb-4" id="mobitechSenderIdField">
                    <div class="card-header">
                        <span class="material-symbols-outlined me-2">badge</span> Mobitech Sender ID
                    </div>
                    <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                        <label class="form-label">Mobitech Sender ID</label>
                        <input type="text" class="form-control" id="mobitech_sender_id" name="mobitech_sender_id" placeholder="Enter your Mobitech sender ID" maxlength="11" value="<?php echo htmlspecialchars($sms_settings['mobitech_sender_id'] ?? ''); ?>">
                        <small class="text-muted">Your unique sender ID for Mobitech (max 11 characters)</small>
                    </div>
                </div>

                <!-- Text SMS API Key -->
                <div class="card mb-4" id="textsmsFields" style="display: none;">
                    <div class="card-header">
                        <span class="material-symbols-outlined me-2">vpn_key</span> Text SMS API Key
                    </div>
                    <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                        <label class="form-label">Text SMS API Key</label>
                        <input type="password" class="form-control" id="textsms_api_key" name="textsms_api_key" placeholder="Enter your Text SMS API key" value="<?php echo htmlspecialchars($sms_settings['textsms_api_key'] ?? ''); ?>">
                        <small class="text-muted">Get your API key from <a href="https://textsms.co.ke" target="_blank">Text SMS</a></small>
                    </div>
                </div>

                <!-- Text SMS Partner ID -->
                <div class="card mb-4" id="textsmsPartnerIdField" style="display: none;">
                    <div class="card-header">
                        <span class="material-symbols-outlined me-2">badge</span> Text SMS Partner ID
                    </div>
                    <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                        <label class="form-label">Text SMS Partner ID</label>
                        <input type="text" class="form-control" id="textsms_partner_id" name="textsms_partner_id" placeholder="Enter your Partner ID" value="<?php echo htmlspecialchars($sms_settings['textsms_partner_id'] ?? ''); ?>">
                        <small class="text-muted">Your Partner ID from Text SMS account</small>
                    </div>
                </div>

                <!-- Text SMS Sender ID -->
                <div class="card mb-4" id="textsmsSenderIdField" style="display: none;">
                    <div class="card-header">
                        <span class="material-symbols-outlined me-2">badge</span> Text SMS Sender ID
                    </div>
                    <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                        <label class="form-label">Text SMS Sender ID</label>
                        <input type="text" class="form-control" id="textsms_sender_id" name="textsms_sender_id" placeholder="Enter your Text SMS sender ID" maxlength="11" value="<?php echo htmlspecialchars($sms_settings['textsms_sender_id'] ?? ''); ?>">
                        <small class="text-muted">Your unique sender ID for Text SMS (max 11 characters)</small>
                    </div>
                </div>

                <!-- SMS Enabled Toggle -->
                <div class="card mb-4">
                    <div class="card-header">
                        <span class="material-symbols-outlined me-2">toggle_on</span> SMS Notifications
                    </div>
                    <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="sms_enabled" name="sms_enabled" value="1" <?php echo ($sms_settings['sms_enabled'] ?? 0) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="sms_enabled">
                                <strong>Enable SMS Notifications</strong>
                            </label>
                        </div>
                        <small class="text-muted">Turn on to send SMS notifications from admin panel</small>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="card mb-4">
                    <div class="card-header">
                        <span class="material-symbols-outlined me-2">settings</span> Actions
                    </div>
                    <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                        <div style="margin-bottom: 12px;">
                            <button type="button" class="btn btn-secondary" style="width: 100%;">Cancel</button>
                        </div>
                        <div style="margin-bottom: 12px;">
                            <button type="button" class="btn btn-outline-primary" onclick="checkSmsBalance()" style="width: 100%;">
                                <span class="material-symbols-outlined">account_balance_wallet</span> Check Balance
                            </button>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-primary" style="width: 100%;">
                                <span class="material-symbols-outlined" aria-hidden="true">save</span> Save Changes
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- SMS Balance Display -->
            <div class="card mb-4" id="smsBalanceDisplay" style="display: none;">
                <div class="card-header">
                    <span class="material-symbols-outlined me-2">account_balance_wallet</span> SMS Balance
                </div>
                <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                    <div class="table-responsive">
                        <table class="pdf-table">
                            <tr>
                                <td><strong>Mobitech Balance:</strong></td>
                                <td id="mobitechBalance">-</td>
                            </tr>
                            <tr>
                                <td><strong>Text SMS Balance:</strong></td>
                                <td id="textsmsBalance">-</td>
                            </tr>
                            <tr>
                                <td><strong>Last Checked:</strong></td>
                                <td id="balanceLastChecked">-</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Current M-Pesa Settings -->
            <div class="card mb-4" id="currentMpesaSettings" style="display: <?php echo !empty($mpesa_settings) ? 'block' : 'none'; ?>;">
                <div class="card-header">
                    <span class="material-symbols-outlined me-2">phonelink</span> Current M-Pesa Settings
                </div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive" style="width: 100%;">
                        <table class="mpesa-settings-table">
                            <tr>
                                <td><strong>Environment:</strong></td>
                                <td><?php echo htmlspecialchars($mpesa_settings['environment'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Callback Base URL:</strong></td>
                                <td><?php echo htmlspecialchars($mpesa_settings['callback_base_url'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Consumer Key:</strong></td>
                                <td>
                                    <span id="displayConsumerKey" class="mpesa-secret" data-masked="true">••••••••••••••••</span>
                                    <button type="button" class="btn btn-sm btn-link" aria-label="Show M-Pesa consumer key" onclick="toggleConsumerKey()" style="padding: 0; margin-left: 10px;">
                                        <span id="displayConsumerKeyIcon" class="material-symbols-outlined mpesa-toggle-icon">visibility</span>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Consumer Secret:</strong></td>
                                <td>
                                    <span id="displayConsumerSecret" class="mpesa-secret" data-masked="true">••••••••••••••••</span>
                                    <button type="button" class="btn btn-sm btn-link" aria-label="Show M-Pesa consumer secret" onclick="toggleConsumerSecret()" style="padding: 0; margin-left: 10px;">
                                        <span id="displayConsumerSecretIcon" class="material-symbols-outlined mpesa-toggle-icon">visibility</span>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Passkey:</strong></td>
                                <td>
                                    <span id="displayPasskey" class="mpesa-secret" data-masked="true">••••••••••••••••</span>
                                    <button type="button" class="btn btn-sm btn-link" aria-label="Show M-Pesa passkey" onclick="togglePasskey()" style="padding: 0; margin-left: 10px;">
                                        <span id="displayPasskeyIcon" class="material-symbols-outlined mpesa-toggle-icon">visibility</span>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Business Shortcode:</strong></td>
                                <td><?php echo htmlspecialchars($mpesa_settings['business_shortcode'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>B2C Shortcode:</strong></td>
                                <td><?php echo htmlspecialchars($mpesa_settings['b2c_shortcode'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>B2C Initiator Name:</strong></td>
                                <td><?php echo htmlspecialchars($mpesa_settings['b2c_initiator_name'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>B2B URL:</strong></td>
                                <td><?php echo htmlspecialchars($mpesa_settings['b2b_url'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>B2B Shortcode (PartyA):</strong></td>
                                <td><?php echo htmlspecialchars($mpesa_settings['b2b_shortcode'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>B2B Initiator Name:</strong></td>
                                <td><?php echo htmlspecialchars($mpesa_settings['b2b_initiator_name'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Last Updated:</strong></td>
                                <td><?php echo !empty($mpesa_settings['updated_at']) ? date('Y-m-d H:i:s', strtotime($mpesa_settings['updated_at'])) : '-'; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- M-Pesa Settings Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <span class="material-symbols-outlined me-2">phonelink</span> M-Pesa Configuration
                </div>
                <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                    <form method="POST" class="mpesa-settings-form">
                        <input type="hidden" name="action" value="update_mpesa_settings">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                        <!-- Environment Selection -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2" aria-hidden="true">settings</span> Environment
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="card p-3 <?php echo ($mpesa_settings['environment'] ?? 'sandbox') === 'sandbox' ? 'active-environment' : ''; ?>" style="border: 2px solid <?php echo ($mpesa_settings['environment'] ?? 'sandbox') === 'sandbox' ? '#007bff' : '#e0e0e0'; ?>; cursor: pointer;" id="sandboxCard" onclick="selectMpesaEnvironment('sandbox')">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="environment" value="sandbox" id="sandboxEnv" <?php echo ($mpesa_settings['environment'] ?? 'sandbox') === 'sandbox' ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="sandboxEnv">
                                                    <strong>Sandbox</strong>
                                                    <br><small class="text-muted">For testing and development</small>
                                                </label>
                                                <span class="environment-active-indicator"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Active</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card p-3 <?php echo ($mpesa_settings['environment'] ?? 'sandbox') === 'production' ? 'active-environment' : ''; ?>" style="border: 2px solid <?php echo ($mpesa_settings['environment'] ?? 'sandbox') === 'production' ? '#007bff' : '#e0e0e0'; ?>; cursor: pointer;" id="productionCard" onclick="selectMpesaEnvironment('production')">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="environment" value="production" id="productionEnv" <?php echo ($mpesa_settings['environment'] ?? 'sandbox') === 'production' ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="productionEnv">
                                                    <strong>Production</strong>
                                                    <br><small class="text-muted">For live payments</small>
                                                </label>
                                                <span class="environment-active-indicator"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Callback Base URL -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">link</span> Callback Base URL
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">Callback Base URL</label>
                                <input type="text" class="form-control" id="callback_base_url" name="callback_base_url" placeholder="https://yourdomain.com" value="<?php echo htmlspecialchars($mpesa_settings['callback_base_url'] ?? ''); ?>">
                                <small class="text-muted">Base URL for M-Pesa callbacks (use ngrok for local testing)</small>
                            </div>
                        </div>

                        <!-- Consumer Key -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">vpn_key</span> Consumer Key
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">Consumer Key</label>
                                <input type="password" class="form-control" id="consumer_key" name="consumer_key" placeholder="Enter your Consumer Key" value="<?php echo htmlspecialchars($mpesa_settings['consumer_key'] ?? ''); ?>">
                                <small class="text-muted">Get your Consumer Key from Safaricom Developer Portal</small>
                            </div>
                        </div>

                        <!-- Consumer Secret -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">vpn_key</span> Consumer Secret
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">Consumer Secret</label>
                                <input type="password" class="form-control" id="consumer_secret" name="consumer_secret" placeholder="Enter your Consumer Secret" value="<?php echo htmlspecialchars($mpesa_settings['consumer_secret'] ?? ''); ?>">
                                <small class="text-muted">Get your Consumer Secret from Safaricom Developer Portal</small>
                            </div>
                        </div>

                        <!-- Passkey -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">vpn_key</span> Passkey
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">Passkey</label>
                                <input type="password" class="form-control" id="passkey" name="passkey" placeholder="Enter your Passkey" value="<?php echo htmlspecialchars($mpesa_settings['passkey'] ?? ''); ?>">
                                <small class="text-muted">Get your Passkey from Safaricom Developer Portal</small>
                            </div>
                        </div>

                        <!-- Business Shortcode -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">hashtag</span> Business Shortcode
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">Business Shortcode</label>
                                <input type="text" class="form-control" id="business_shortcode" name="business_shortcode" placeholder="174379" value="<?php echo htmlspecialchars($mpesa_settings['business_shortcode'] ?? ''); ?>">
                                <small class="text-muted">Your M-Pesa Paybill/Till Number (STK Push)</small>
                            </div>
                        </div>

                        <!-- STK Push URL -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">link</span> STK Push URL
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">STK Push URL</label>
                                <input type="text" class="form-control" id="stk_push_url" name="stk_push_url" placeholder="https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest" value="<?php echo htmlspecialchars($mpesa_settings['stk_push_url'] ?? ''); ?>">
                                <small class="text-muted">M-Pesa STK Push API endpoint</small>
                            </div>
                        </div>

                        <!-- Auth URL -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">link</span> Auth URL
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">Auth URL</label>
                                <input type="text" class="form-control" id="auth_url" name="auth_url" placeholder="https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials" value="<?php echo htmlspecialchars($mpesa_settings['auth_url'] ?? ''); ?>">
                                <small class="text-muted">M-Pesa OAuth authentication endpoint</small>
                            </div>
                        </div>

                        <!-- B2C URL -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">link</span> B2C URL
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">B2C URL</label>
                                <input type="text" class="form-control" id="b2c_url" name="b2c_url" placeholder="https://sandbox.safaricom.co.ke/mpesa/b2c/v1/paymentrequest" value="<?php echo htmlspecialchars($mpesa_settings['b2c_url'] ?? ''); ?>">
                                <small class="text-muted">M-Pesa B2C payment endpoint</small>
                            </div>
                        </div>

                        <!-- B2C Shortcode -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">hashtag</span> B2C Shortcode
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">B2C Shortcode</label>
                                <input type="text" class="form-control" id="b2c_shortcode" name="b2c_shortcode" placeholder="600997" value="<?php echo htmlspecialchars($mpesa_settings['b2c_shortcode'] ?? ''); ?>">
                                <small class="text-muted">Your M-Pesa B2C shortcode (for withdrawals)</small>
                            </div>
                        </div>

                        <!-- B2C Initiator Name -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">person</span> B2C Initiator Name
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">B2C Initiator Name</label>
                                <input type="text" class="form-control" id="b2c_initiator_name" name="b2c_initiator_name" placeholder="testapi" value="<?php echo htmlspecialchars($mpesa_settings['b2c_initiator_name'] ?? ''); ?>">
                                <small class="text-muted">Your B2C initiator name from Safaricom</small>
                            </div>
                        </div>

                        <!-- B2C Initiator Password -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">vpn_key</span> B2C Initiator Password
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">B2C Initiator Password</label>
                                <input type="password" class="form-control" id="b2c_initiator_password" name="b2c_initiator_password" placeholder="Leave blank to keep the saved password">
                                <small class="text-muted">Your B2C initiator password from Safaricom</small>
                            </div>
                        </div>

                        <!-- B2C Command ID -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">label</span> B2C Command ID
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">B2C Command ID</label>
                                <input type="text" class="form-control" id="b2c_command_id" name="b2c_command_id" placeholder="SalaryPayment" value="<?php echo htmlspecialchars($mpesa_settings['b2c_command_id'] ?? 'SalaryPayment'); ?>">
                                <small class="text-muted">B2C transaction type (e.g., SalaryPayment, BusinessPayment)</small>
                            </div>
                        </div>

                        <!-- B2B Settings Section -->
                        <div class="card mb-4" style="border-left: 4px solid #34A853;">
                            <div class="card-header" style="background: linear-gradient(135deg, #e8f5e9 0%, var(--bg-color) 100%);">
                                <span class="material-symbols-outlined me-2" style="color:#34A853;">account_balance</span>
                                <strong>M-Pesa B2B Settings (School Disbursements)</strong>
                                <small class="text-muted d-block mt-1">Used for sending funds to school bank accounts, Paybills, or Buy Goods Tills via Daraja B2B API.</small>
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label class="form-label fw-semibold">B2B API URL</label>
                                        <input type="text" class="form-control" name="b2b_url" placeholder="https://sandbox.safaricom.co.ke/mpesa/b2b/v1/paymentrequest" value="<?php echo htmlspecialchars($mpesa_settings['b2b_url'] ?? ''); ?>">
                                        <small class="text-muted">Daraja B2B payment endpoint (sandbox or production)</small>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">B2B Shortcode (PartyA) <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="b2b_shortcode" placeholder="600991" value="<?php echo htmlspecialchars($mpesa_settings['b2b_shortcode'] ?? ''); ?>">
                                        <small class="text-muted">Your organization's B2B shortcode — this is <strong>PartyA</strong> in the B2B request (different from B2C shortcode)</small>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">B2B Initiator Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="b2b_initiator_name" placeholder="testapi" value="<?php echo htmlspecialchars($mpesa_settings['b2b_initiator_name'] ?? ''); ?>">
                                        <small class="text-muted">API operator username for B2B transactions</small>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">B2B Initiator Password <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="b2b_initiator_password" name="b2b_initiator_password" placeholder="Enter B2B initiator password" value="<?php echo htmlspecialchars($mpesa_settings['b2b_initiator_password'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                            <button class="btn btn-outline-secondary" type="button" onclick="const field=document.getElementById('b2b_initiator_password'); field.type=field.type==='password'?'text':'password'; this.textContent=field.type==='password'?'Show':'Hide';">Show</button>
                                        </div>
                                        <small class="text-muted">Saved password is masked; use Show to reveal it. Leave unchanged to keep it.</small>
                                    </div>
                                </div>
                                <div class="alert alert-info mt-3 mb-0" style="font-size:13px;">
                                    <span class="material-symbols-outlined" style="font-size:16px; vertical-align:middle;">info</span>
                                    <strong>Sandbox defaults:</strong> B2B Shortcode = <code>600991</code>, Initiator = <code>testapi</code>, Password = <code>Safaricom999!*!</code>.
                                    B2B uses a <strong>different shortcode</strong> from B2C (B2C = 600997, B2B = 600991 in sandbox).
                                </div>
                            </div>
                        </div>

                        <!-- Transaction Type -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">label</span> Transaction Type
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">Transaction Type</label>
                                <input type="text" class="form-control" id="transaction_type" name="transaction_type" placeholder="CustomerPayBillOnline" value="<?php echo htmlspecialchars($mpesa_settings['transaction_type'] ?? 'CustomerPayBillOnline'); ?>">
                                <small class="text-muted">STK Push transaction type</small>
                            </div>
                        </div>

                        <!-- Timeout -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">schedule</span> Timeout
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <label class="form-label">Timeout (seconds)</label>
                                <input type="number" class="form-control" id="timeout" name="timeout" placeholder="30" value="<?php echo htmlspecialchars($mpesa_settings['timeout'] ?? 30); ?>" min="10" max="120">
                                <small class="text-muted">M-Pesa API request timeout in seconds</small>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <span class="material-symbols-outlined me-2">settings</span> Actions
                            </div>
                            <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                                <div style="margin-bottom: 12px;">
                                    <button type="button" class="btn btn-secondary" style="width: 100%;">Cancel</button>
                                </div>
                                <div>
                                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                                        <span class="material-symbols-outlined" aria-hidden="true">save</span> Save Changes
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Commercial Banks & M-Pesa B2B Paybills -->
            <div class="card mb-4" id="banksSection">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; padding: 16px 20px;">
                    <div>
                        <span class="material-symbols-outlined me-2" style="vertical-align: middle;">account_balance</span>
                        <strong>Commercial Banks &amp; M-Pesa B2B Paybills</strong>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary" onclick="toggleAddBankForm()" style="border-radius: 20px; padding: 6px 16px;">
                        <span class="material-symbols-outlined" style="font-size: 18px; vertical-align: middle;">add</span> Add New Bank
                    </button>
                </div>
                <div class="card-body" style="background: var(--bg-color); padding: 20px;">
                    <p class="text-muted mb-3" style="font-size: 13px;">
                        These commercial banks and official Paybill numbers enable automated <strong>M-Pesa B2B</strong> disbursements to school bank accounts. Schools select from these active banks in <strong>School Settings</strong>.
                    </p>

                    <!-- Add Bank Form -->
                    <div id="addBankFormContainer" style="display: none; background: #ffffff; border: 1px solid #dadce0; border-radius: 16px; padding: 20px; margin-bottom: 20px;">
                        <h5 style="margin-bottom: 16px; font-size: 16px; color: #202124;">
                            <span class="material-symbols-outlined" style="vertical-align: middle; color: #1a73e8;">add_circle</span> Add Commercial Bank
                        </h5>
                        <form method="POST">
                            <input type="hidden" name="action" value="add_bank">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" style="font-weight: 500;">Bank Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="bank_name" placeholder="e.g. Equity Bank" required style="border-radius: 20px;">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" style="font-weight: 500;">M-Pesa Paybill Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="paybill_number" placeholder="e.g. 247247" required pattern="[0-9]+" style="border-radius: 20px;">
                                    <small class="text-muted">PartyB for B2B transfers</small>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label" style="font-weight: 500;">Bank Code</label>
                                    <input type="text" class="form-control" name="bank_code" placeholder="e.g. 68" style="border-radius: 20px;">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" style="font-weight: 500;">Status</label>
                                    <select class="form-select" name="status" style="border-radius: 20px;">
                                        <option value="active" selected>Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" style="font-weight: 500;">Account Number Hint / Format</label>
                                <input type="text" class="form-control" name="account_hint" placeholder="e.g. 13-digit Account Number (e.g. 0123456789012)" style="border-radius: 20px;">
                                <small class="text-muted">Guidance shown to school accountants when configuring bank details</small>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary" style="border-radius: 20px; padding: 8px 20px;">
                                    <span class="material-symbols-outlined" style="font-size: 18px; vertical-align: middle;">save</span> Save Bank
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="toggleAddBankForm()" style="border-radius: 20px; padding: 8px 20px;">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Edit Bank Form -->
                    <div id="editBankFormContainer" style="display: none; background: #ffffff; border: 2px solid #1a73e8; border-radius: 16px; padding: 20px; margin-bottom: 20px;">
                        <h5 style="margin-bottom: 16px; font-size: 16px; color: #1a73e8;">
                            <span class="material-symbols-outlined" style="vertical-align: middle;">edit</span> Edit Bank Details
                        </h5>
                        <form method="POST">
                            <input type="hidden" name="action" value="edit_bank">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <input type="hidden" name="bank_id" id="edit_bank_id" value="">

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" style="font-weight: 500;">Bank Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="bank_name" id="edit_bank_name" required style="border-radius: 20px;">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" style="font-weight: 500;">M-Pesa Paybill Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="paybill_number" id="edit_paybill_number" required pattern="[0-9]+" style="border-radius: 20px;">
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label" style="font-weight: 500;">Bank Code</label>
                                    <input type="text" class="form-control" name="bank_code" id="edit_bank_code" style="border-radius: 20px;">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" style="font-weight: 500;">Status</label>
                                    <select class="form-select" name="status" id="edit_status" style="border-radius: 20px;">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" style="font-weight: 500;">Account Number Hint / Format</label>
                                <input type="text" class="form-control" name="account_hint" id="edit_account_hint" style="border-radius: 20px;">
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary" style="border-radius: 20px; padding: 8px 20px;">
                                    <span class="material-symbols-outlined" style="font-size: 18px; vertical-align: middle;">check</span> Update Bank
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="closeEditBankForm()" style="border-radius: 20px; padding: 8px 20px;">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Banks Table -->
                    <div class="table-responsive banks-table-wrap">
                        <table class="table mb-0 banks-table" style="margin: 0; font-family: inherit;">
                            <thead>
                                <tr>
                                    <th>Bank Name</th>
                                    <th>M-Pesa Paybill</th>
                                    <th>Code</th>
                                    <th>Account Hint</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($banks)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">No banks registered yet. Click "Add New Bank" above.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($banks as $b): ?>
                                        <tr>
                                            <td class="bank-name">
                                                <span class="material-symbols-outlined me-1" style="font-size: 18px; vertical-align: middle; color: #5f6368;">account_balance</span>
                                                <?php echo htmlspecialchars($b['bank_name']); ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-success" style="font-size: 13px; font-weight: 500; padding: 6px 10px; border-radius: 8px;">
                                                    <?php echo htmlspecialchars($b['paybill_number']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($b['bank_code'] ?: '-'); ?>
                                            </td>
                                            <td class="bank-hint">
                                                <?php echo htmlspecialchars($b['account_hint'] ?: '-'); ?>
                                            </td>
                                            <td>
                                                <?php if ($b['status'] === 'active'): ?>
                                                    <span class="badge bg-primary" style="border-radius: 6px; font-weight: 500;">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary" style="border-radius: 6px; font-weight: 500;">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="bank-actions text-end">
                                                <div style="display: inline-flex; gap: 6px;">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" style="padding: 4px 10px; border-radius: 12px; font-size: 12px;" onclick='openEditBank(<?php echo json_encode($b); ?>)'>
                                                        Edit
                                                    </button>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Toggle status for <?php echo htmlspecialchars($b['bank_name'], ENT_QUOTES); ?>?');">
                                                        <input type="hidden" name="action" value="toggle_bank_status">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                        <input type="hidden" name="bank_id" value="<?php echo $b['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary" style="padding: 4px 10px; border-radius: 12px; font-size: 12px;">
                                                            <?php echo $b['status'] === 'active' ? 'Disable' : 'Enable'; ?>
                                                        </button>
                                                    </form>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($b['bank_name'], ENT_QUOTES); ?>?');">
                                                        <input type="hidden" name="action" value="delete_bank">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                        <input type="hidden" name="bank_id" value="<?php echo $b['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" style="padding: 4px 10px; border-radius: 12px; font-size: 12px;">
                                                            Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function toggleAddBankForm() {
            const el = document.getElementById('addBankFormContainer');
            el.style.display = el.style.display === 'none' ? 'block' : 'none';
            if (el.style.display === 'block') {
                document.getElementById('editBankFormContainer').style.display = 'none';
            }
        }

        function openEditBank(bank) {
            document.getElementById('addBankFormContainer').style.display = 'none';
            const editEl = document.getElementById('editBankFormContainer');
            document.getElementById('edit_bank_id').value = bank.id;
            document.getElementById('edit_bank_name').value = bank.bank_name;
            document.getElementById('edit_paybill_number').value = bank.paybill_number;
            document.getElementById('edit_bank_code').value = bank.bank_code || '';
            document.getElementById('edit_account_hint').value = bank.account_hint || '';
            document.getElementById('edit_status').value = bank.status || 'active';
            editEl.style.display = 'block';
            editEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        function closeEditBankForm() {
            document.getElementById('editBankFormContainer').style.display = 'none';
        }
        function toggleSidebarSection(element) {
            element.classList.toggle('collapsed');
            const links = element.nextElementSibling;
            links.classList.toggle('collapsed');
        }
        
        function testSmtpConnection() {
            const terminal = document.getElementById('terminal');
            const smtpHost = document.getElementById('smtp_host').value;
            const smtpPort = document.getElementById('smtp_port').value;
            const smtpUsername = document.getElementById('smtp_username').value;
            const smtpPassword = document.getElementById('smtp_password').value;
            const emailFrom = document.getElementById('email_from').value;
            const encryption = document.getElementById('encryption').value;
            
            // Clear terminal
            terminal.innerHTML = '';
            
            // Add test output lines
            addTerminalLine('info', 'Starting SMTP connection test...');
            addTerminalLine('info', 'Host: ' + smtpHost);
            addTerminalLine('info', 'Port: ' + smtpPort);
            addTerminalLine('info', 'Username: ' + smtpUsername);
            addTerminalLine('info', 'From: ' + emailFrom);
            addTerminalLine('info', 'Encryption: ' + encryption);
            
            // Validate inputs
            if (!smtpHost || !smtpPort || !smtpUsername || !smtpPassword || !emailFrom) {
                addTerminalLine('error', 'Error: All SMTP fields are required');
                return;
            }
            
            addTerminalLine('warning', 'Testing connection...');
            
            // Send AJAX request to test SMTP
            fetch('settings.php?action=test_smtp', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    smtp_host: smtpHost,
                    smtp_port: smtpPort,
                    smtp_username: smtpUsername,
                    smtp_password: smtpPassword,
                    email_from: emailFrom,
                    encryption: encryption
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addTerminalLine('success', '✓ SMTP connection successful!');
                    addTerminalLine('success', '✓ Authentication verified');
                    addTerminalLine('success', '✓ Email sending capability confirmed');
                } else {
                    addTerminalLine('error', '✗ SMTP connection failed: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                addTerminalLine('error', '✗ Test failed: ' + error.message);
            });
        }
        
        function addTerminalLine(type, message) {
            const terminal = document.getElementById('terminal');
            const line = document.createElement('div');
            line.className = 'terminal-line ' + type;
            line.textContent = message;
            terminal.appendChild(line);
            terminal.scrollTop = terminal.scrollHeight;
        }
        
        function toggleDisplayPassword() {
            const passwordElement = document.getElementById('displayPassword');
            const iconElement = document.getElementById('displayPasswordIcon');
            const actualPassword = '<?php echo htmlspecialchars($smtp_settings['smtp_password'] ?? ''); ?>';
            const isMasked = passwordElement.dataset.masked === 'true';
            passwordElement.textContent = isMasked ? actualPassword : '\u2022'.repeat(16);
            passwordElement.dataset.masked = isMasked ? 'false' : 'true';
            iconElement.textContent = isMasked ? 'visibility_off' : 'visibility';
        }
        
        function toggleMobitechKey() {
            const keyElement = document.getElementById('displayMobitechKey');
            const iconElement = document.getElementById('displayMobitechKeyIcon');
            const actualKey = '<?php echo htmlspecialchars($sms_settings['mobitech_api_key'] ?? ''); ?>';
            const isMasked = keyElement.dataset.masked === 'true';
            keyElement.textContent = isMasked ? actualKey : '\u2022'.repeat(16);
            keyElement.dataset.masked = isMasked ? 'false' : 'true';
            iconElement.textContent = isMasked ? 'visibility_off' : 'visibility';
        }

        function toggleConsumerKey() {
            const keyElement = document.getElementById('displayConsumerKey');
            const iconElement = document.getElementById('displayConsumerKeyIcon');
            const actualKey = '<?php echo htmlspecialchars($mpesa_settings['consumer_key'] ?? ''); ?>';
            const isMasked = keyElement.dataset.masked === 'true';
            keyElement.textContent = isMasked ? actualKey : '\u2022'.repeat(16);
            keyElement.dataset.masked = isMasked ? 'false' : 'true';
            iconElement.textContent = isMasked ? 'visibility_off' : 'visibility';
        }

        function toggleConsumerSecret() {
            const keyElement = document.getElementById('displayConsumerSecret');
            const iconElement = document.getElementById('displayConsumerSecretIcon');
            const actualKey = '<?php echo htmlspecialchars($mpesa_settings['consumer_secret'] ?? ''); ?>';
            const isMasked = keyElement.dataset.masked === 'true';
            keyElement.textContent = isMasked ? actualKey : '\u2022'.repeat(16);
            keyElement.dataset.masked = isMasked ? 'false' : 'true';
            iconElement.textContent = isMasked ? 'visibility_off' : 'visibility';
        }

        function togglePasskey() {
            const keyElement = document.getElementById('displayPasskey');
            const iconElement = document.getElementById('displayPasskeyIcon');
            const actualKey = '<?php echo htmlspecialchars($mpesa_settings['passkey'] ?? ''); ?>';
            const isMasked = keyElement.dataset.masked === 'true';
            keyElement.textContent = isMasked ? actualKey : '\u2022'.repeat(16);
            keyElement.dataset.masked = isMasked ? 'false' : 'true';
            iconElement.textContent = isMasked ? 'visibility_off' : 'visibility';
        }

        function selectMpesaEnvironment(env) {
            document.getElementById('sandboxEnv').checked = (env === 'sandbox');
            document.getElementById('productionEnv').checked = (env === 'production');
            document.getElementById('sandboxCard').classList.toggle('active-environment', env === 'sandbox');
            document.getElementById('productionCard').classList.toggle('active-environment', env === 'production');

            if (env === 'sandbox') {
                document.getElementById('sandboxCard').style.borderColor = '#007bff';
                document.getElementById('productionCard').style.borderColor = '#e0e0e0';
            } else {
                document.getElementById('sandboxCard').style.borderColor = '#e0e0e0';
                document.getElementById('productionCard').style.borderColor = '#007bff';
            }
        }

        function toggleTextsmsKey() {
            const keyElement = document.getElementById('displayTextsmsKey');
            const iconElement = document.getElementById('displayTextsmsKeyIcon');
            const actualKey = '<?php echo htmlspecialchars($sms_settings['textsms_api_key'] ?? ''); ?>';
            const isMasked = keyElement.dataset.masked === 'true';
            keyElement.textContent = isMasked ? actualKey : '\u2022'.repeat(16);
            keyElement.dataset.masked = isMasked ? 'false' : 'true';
            iconElement.textContent = isMasked ? 'visibility_off' : 'visibility';
        }
        
        function triggerBackup() {
            if (!confirm('Are you sure you want to create a database backup now?')) {
                return;
            }
            
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="material-symbols-outlined me-2 rotating-icon" aria-hidden="true">progress_activity</span> Creating Backup...';
            btn.disabled = true;
            
            fetch('backup.php?ajax=1', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Backup created successfully!\n\nFile: ' + data.backup_file + '\nSize: ' + formatBytes(data.size) + '\nOld backups deleted: ' + data.deleted_count);
                } else {
                    alert('Backup failed: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Backup failed: ' + error.message);
            })
            .finally(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }

        function clearBackups() {
            if (!confirm('Are you sure you want to delete all backup files? This action cannot be undone.')) {
                return;
            }

            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="material-symbols-outlined me-2 rotating-icon" aria-hidden="true">progress_activity</span> Clearing Backups...';
            btn.disabled = true;

            fetch('backup.php?ajax=1&action=clear', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Backups cleared successfully!\n\nDeleted: ' + data.deleted_count + ' files');
                    location.reload();
                } else {
                    alert('Failed to clear backups: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Failed to clear backups: ' + error.message);
            })
            .finally(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }

        function formatBytes(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }
        
        function selectSmsProvider(provider) {
            const mobitechCard = document.getElementById('mobitechCard');
            const textsmsCard = document.getElementById('textsmsCard');
            const mobitechProvider = document.getElementById('mobitechProvider');
            const textsmsProvider = document.getElementById('textsmsProvider');
            const mobitechFields = document.getElementById('mobitechFields');
            const mobitechSenderIdField = document.getElementById('mobitechSenderIdField');
            const textsmsFields = document.getElementById('textsmsFields');
            const textsmsPartnerIdField = document.getElementById('textsmsPartnerIdField');
            const textsmsSenderIdField = document.getElementById('textsmsSenderIdField');
            
            if (provider === 'mobitech') {
                mobitechCard.style.borderColor = '#FF6B35';
                textsmsCard.style.borderColor = '#e0e0e0';
                mobitechProvider.checked = true;
                mobitechFields.style.display = 'block';
                mobitechSenderIdField.style.display = 'block';
                textsmsFields.style.display = 'none';
                textsmsPartnerIdField.style.display = 'none';
                textsmsSenderIdField.style.display = 'none';
            } else {
                textsmsCard.style.borderColor = '#FF6B35';
                mobitechCard.style.borderColor = '#e0e0e0';
                textsmsProvider.checked = true;
                mobitechFields.style.display = 'none';
                mobitechSenderIdField.style.display = 'none';
                textsmsFields.style.display = 'block';
                textsmsPartnerIdField.style.display = 'block';
                textsmsSenderIdField.style.display = 'block';
            }
        }
        
        // Initialize SMS provider selection on page load
        document.addEventListener('DOMContentLoaded', function() {
            const currentProvider = document.querySelector('input[name="sms_provider"]:checked')?.value || 'mobitech';
            selectSmsProvider(currentProvider);
        });
        
        function checkSmsBalance() {
            const balanceDisplay = document.getElementById('smsBalanceDisplay');
            const mobitechBalance = document.getElementById('mobitechBalance');
            const textsmsBalance = document.getElementById('textsmsBalance');
            const balanceLastChecked = document.getElementById('balanceLastChecked');
            
            // Show loading state
            mobitechBalance.textContent = 'Checking...';
            textsmsBalance.textContent = 'Checking...';
            balanceDisplay.style.display = 'block';
            
            try {
                // Check Mobitech balance
                fetch('../sms/api/check_balance.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ provider: 'mobitech' })
                })
                .then(response => response.json())
                .then(data => {
                    mobitechBalance.textContent = data.success ? data.balance + ' SMS' : 'Error: ' + (data.error || 'Unknown');
                    if (!data.success) {
                        console.error('Mobitech balance check failed:', data);
                    }
                })
                .catch(error => {
                    mobitechBalance.textContent = 'Error';
                    console.error('Mobitech balance request failed:', error);
                });
                
                // Check Text SMS balance
                fetch('../sms/api/check_balance.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ provider: 'textsms' })
                })
                .then(response => response.json())
                .then(data => {
                    textsmsBalance.textContent = data.success ? data.balance + ' SMS' : 'Error: ' + (data.error || 'Unknown');
                })
                .catch(error => {
                    textsmsBalance.textContent = 'Error';
                });
                
                // Update last checked time
                balanceLastChecked.textContent = new Date().toLocaleString();
            } catch (error) {
                mobitechBalance.textContent = 'Error';
                textsmsBalance.textContent = 'Error';
            }
        }
    </script>

    <!-- Footer -->
    <?php require_once '../includes/copywrite.php'; ?>
</body>
</html>
