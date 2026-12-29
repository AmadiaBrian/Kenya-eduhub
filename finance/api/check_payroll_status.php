<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['finance_manager_id']) || empty($_SESSION['school_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Finance manager authentication is required.']);
    exit;
}

$id = filter_input(INPUT_GET, 'disbursement_id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'A valid payroll payment ID is required.']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT d.amount, d.status, d.result_desc, d.mpesa_receipt_number, e.full_name FROM employee_payroll_disbursements d JOIN employees e ON e.id = d.employee_id AND e.school_id = d.school_id WHERE d.id = ? AND d.school_id = ? LIMIT 1');
    $stmt->execute([$id, (int)$_SESSION['school_id']]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$payment) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Payroll payment was not found.']);
        exit;
    }
    echo json_encode(['success' => true, 'status' => $payment['status'], 'amount' => (float)$payment['amount'], 'employee_name' => $payment['full_name'], 'receipt' => $payment['mpesa_receipt_number'] ?: '', 'message' => $payment['result_desc'] ?: '']);
} catch (Throwable $e) {
    error_log('Finance payroll status lookup failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not check payroll payment status.']);
}
