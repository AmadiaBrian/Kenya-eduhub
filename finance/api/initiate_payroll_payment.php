<?php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['finance_manager_id']) || empty($_SESSION['school_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Finance manager authentication is required.']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id FROM finance_managers WHERE id = ? AND school_id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['finance_manager_id'], (int)$_SESSION['school_id']]);
    if (!$stmt->fetchColumn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'This Finance Manager is not assigned to the selected school.']);
        exit;
    }
    $method = (string)($_POST['payment_method'] ?? '');
    if (!in_array($method, ['mpesa_b2b', 'mpesa_b2c'], true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Select M-Pesa B2B or B2C.']);
        exit;
    }
    require_once __DIR__ . '/../../schools/payroll/mpesa_helpers.php';
    payrollMpesaInitiate($method);
} catch (Throwable $e) {
    error_log('Finance payroll initiation endpoint failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not start the payroll payment. Please try again.']);
}
