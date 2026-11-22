<?php
/**
 * M-Pesa B2B Timeout Callback Handler for Schools
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';

$jsonData = file_get_contents('php://input');
$data = json_decode($jsonData, true);

file_put_contents(__DIR__ . '/b2b_callback.log', date('Y-m-d H:i:s') . " - B2B Timeout: " . $jsonData . "\n", FILE_APPEND);

try {
    $origConvId = $data['Result']['OriginatorConversationID'] ?? '';
    $convId = $data['Result']['ConversationID'] ?? '';
    $resultDesc = $data['Result']['ResultDesc'] ?? 'M-Pesa request timed out in queue.';

    $stmt = $pdo->prepare("SELECT * FROM school_withdrawals WHERE conversation_id = ? OR originator_conversation_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE");
    $stmt->execute([$convId, $origConvId]);
    $withdrawal = $stmt->fetch();

    if ($withdrawal && $withdrawal['status'] === 'pending') {
        $stmt = $pdo->prepare("UPDATE school_withdrawals SET status = 'failed', result_desc = ?, callback_payload = ? WHERE id = ?");
        $stmt->execute([$resultDesc, $jsonData, $withdrawal['id']]);
    }
} catch (Exception $e) {
    error_log("B2B Timeout handling error: " . $e->getMessage());
}

echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Timeout accepted']);
