<?php
ob_start();
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
set_error_handler(static function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});
register_shutdown_function(static function () {
    $error = error_get_last();
    if (!$error || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) return;
    while (ob_get_level() > 0) ob_end_clean();
    error_log('Payroll B2C endpoint fatal: ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Payroll B2C request failed because of a server error. Check the PHP error log.']);
});

if (session_status() === PHP_SESSION_NONE) session_start();
try {
    require_once __DIR__ . '/../mpesa_helpers.php';
    require_once __DIR__ . '/../../api/auth.php';
    require_school_auth();
    payrollMpesaInitiate('mpesa_b2c');
} catch (Throwable $e) {
    while (ob_get_level() > 0) ob_end_clean();
    error_log('Payroll B2C endpoint error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
