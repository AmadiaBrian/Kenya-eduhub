<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_school_auth();

header('Content-Type: application/json; charset=utf-8');
$disbursementId = filter_input(INPUT_GET, 'disbursement_id', FILTER_VALIDATE_INT);
if (!$disbursementId || $disbursementId < 1) {
    error_response('A valid payroll payment ID is required.', 422);
}

try {
    $stmt = $pdo->prepare(
        "SELECT d.id, d.amount, d.status, d.result_desc, d.mpesa_receipt_number,
                d.completed_at, e.full_name
         FROM employee_payroll_disbursements d
         JOIN employees e ON e.id = d.employee_id AND e.school_id = d.school_id
         WHERE d.id = ? AND d.school_id = ? LIMIT 1"
    );
    $stmt->execute([(int)$disbursementId, (int)$_SESSION['school_id']]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$payment) {
        error_response('Payroll payment was not found for this school.', 404);
    }

    json_response([
        'success' => true,
        'status' => $payment['status'],
        'amount' => (float)$payment['amount'],
        'employee_name' => $payment['full_name'],
        'receipt' => $payment['mpesa_receipt_number'] ?: '',
        'message' => $payment['result_desc'] ?: ''
    ]);
} catch (Throwable $e) {
    error_log('Could not check payroll payment status: ' . $e->getMessage());
    error_response('Could not check payroll payment status. Please refresh and check the payroll records.', 500);
}
?>
