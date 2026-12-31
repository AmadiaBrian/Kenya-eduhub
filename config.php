<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'users_db');

// Configure session to work across all directories
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400, // 24 hours
        'path' => '/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Create MySQLi connection (for existing code)
try {
    // Suppress raw driver warnings; display the friendly connection page below instead.
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // Check MySQLi connection
    if ($conn->connect_errno) {
        throw new RuntimeException('MySQLi connection failed (' . $conn->connect_errno . '): ' . $conn->connect_error);
    }

    // Set charset to UTF-8
    if (!$conn->set_charset('utf8mb4')) {
        throw new RuntimeException('Could not configure the MySQL connection charset.');
    }
} catch (Throwable $e) {
    error_log("MySQLi connection failed: " . $e->getMessage());
    http_response_code(503);
    require_once __DIR__ . '/error.php';
    exit;
}

// Create PDO connection (for existing code)
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("PDO connection failed: " . $e->getMessage());
    http_response_code(503);
    require_once __DIR__ . '/error.php';
    exit;
}

// Cleanup function for pending withdrawals older than 3 minutes
function cleanupPendingWithdrawals(PDO $pdo): int {
    try {
        $stmt = $pdo->prepare("DELETE FROM school_withdrawals 
                              WHERE status = 'pending' 
                              AND created_at < DATE_SUB(NOW(), INTERVAL 3 MINUTE)");
        $stmt->execute();
        $deleted_count = $stmt->rowCount();
        
        if ($deleted_count > 0) {
            error_log("Cleanup: Deleted $deleted_count pending withdrawals older than 3 minutes at " . date('Y-m-d H:i:s'));
        }
        
        return $deleted_count;
    } catch(PDOException $e) {
        error_log("Cleanup failed: " . $e->getMessage());
        return 0;
    }
}

// Run cleanup on every page load to ensure pending transactions are deleted within 3 minutes
cleanupPendingWithdrawals($pdo);

// Note: To update active term based on current date, call updateActiveTerm($pdo, $school_id) where needed
// This function is available in includes/calendar_helpers.php
?>
