<?php
/**
 * M-Pesa B2B Result Callback Handler for Schools
 * Handles confirmation from Safaricom, updates transaction status,
 * and atomically deducts the school balance upon confirmed success.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../config/mpesa_config.php';

function getB2CParam(array $result, string $key): ?string
{
    $params = $result['ResultParameters']['ResultParameter'] ?? $result['UtilityCallbackData']['ResultParameter'] ?? [];
    foreach ($params as $param) {
        if (($param['Key'] ?? '') === $key) {
            return isset($param['Value']) ? (string) $param['Value'] : null;
        }
    }
    return null;
}

$jsonData = file_get_contents('php://input');
$data = json_decode($jsonData, true);

file_put_contents(__DIR__ . '/b2b_callback.log', date('Y-m-d H:i:s') . " - B2B Result: " . $jsonData . "\n", FILE_APPEND);

try {
    $resultCode = $data['Result']['ResultCode'] ?? '';
    $resultDesc = $data['Result']['ResultDesc'] ?? '';
    $origConvId = $data['Result']['OriginatorConversationID'] ?? '';
    $convId = $data['Result']['ConversationID'] ?? '';
    $transactionId = $data['Result']['TransactionID'] ?? getB2CParam($data['Result'] ?? [], 'TransactionReceipt');
    $amount = getB2CParam($data['Result'] ?? [], 'TransactionAmount');
    $receiverParty = getB2CParam($data['Result'] ?? [], 'ReceiverPartyPublicName');

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT * FROM school_withdrawals WHERE conversation_id = ? OR originator_conversation_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE");
    $stmt->execute([$convId, $origConvId]);
    $withdrawal = $stmt->fetch();

    if (!$withdrawal) {
        $pdo->commit();
        file_put_contents(__DIR__ . '/b2b_callback.log', date('Y-m-d H:i:s') . " - Withdrawal not found for ConvID: $convId\n", FILE_APPEND);
        echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        exit;
    }

    if ((string) $resultCode === '0') {
        // Successful B2B transfer: Deduct balance if not already deducted
        if ($withdrawal['status'] !== 'completed' && empty($withdrawal['balance_deducted_at'])) {
            $stmt = $pdo->prepare("UPDATE school_balances SET balance = balance - ?, updated_at = CURRENT_TIMESTAMP WHERE school_id = ?");
            $stmt->execute([(float) $withdrawal['amount'], $withdrawal['school_id']]);
        }

        $stmt = $pdo->prepare("UPDATE school_withdrawals SET 
            status = 'completed', 
            result_code = ?, 
            result_desc = ?, 
            mpesa_receipt_number = ?, 
            success_at = COALESCE(success_at, NOW()), 
            balance_deducted_at = COALESCE(balance_deducted_at, NOW()), 
            callback_payload = ? 
            WHERE id = ?");
        $stmt->execute([
            (string) $resultCode,
            $resultDesc ?: 'B2B payment completed successfully.',
            $transactionId ?: ($data['Result']['TransactionID'] ?? 'B2B-OK'),
            $jsonData,
            $withdrawal['id']
        ]);

        $pdo->commit();
        file_put_contents(__DIR__ . '/b2b_callback.log', date('Y-m-d H:i:s') . " - B2B Success: Ksh {$withdrawal['amount']} sent to $receiverParty, Receipt: $transactionId\n", FILE_APPEND);

        // Notify the school after Safaricom confirms the B2B withdrawal.
        try {
            require_once __DIR__ . '/../../../sms/sms_config.php';
            require_once __DIR__ . '/../../../sms/MobitechSMS.php';
            require_once __DIR__ . '/../../../sms/TextSMS.php';

            $stmt = $pdo->prepare("SELECT phone FROM schools WHERE id = ?");
            $stmt->execute([$withdrawal['school_id']]);
            $school = $stmt->fetch();

            if ($school && !empty($school['phone'])) {
                $stmt = $pdo->query("SELECT * FROM admin_sms_settings LIMIT 1");
                $adminSms = $stmt->fetch();

                if ($adminSms && !empty($adminSms['sms_enabled'])) {
                    $stmt = $pdo->prepare("SELECT balance FROM school_balances WHERE school_id = ?");
                    $stmt->execute([$withdrawal['school_id']]);
                    $newBalance = $stmt->fetchColumn();

                    $smsMessage = (!empty($transactionId) ? $transactionId . ' ' : '') . "Confirmed. KES "
                        . number_format((float) $withdrawal['amount'], 2)
                        . " withdrawn from Kenya EduHub on " . date('d/m/y') . " at " . date('h:i A')
                        . ". New balance is KES " . number_format((float) $newBalance, 2) . ".";

                    if ($adminSms['sms_provider'] === 'mobitech') {
                        $sms = new MobitechSMS($adminSms['mobitech_api_key'], $adminSms['mobitech_sender_id']);
                        $smsResult = $sms->sendSMS($school['phone'], $smsMessage);
                        file_put_contents(__DIR__ . '/b2b_callback.log', date('Y-m-d H:i:s') . " - SMS sent via Mobitech: " . print_r($smsResult, true) . "\n", FILE_APPEND);
                    } elseif ($adminSms['sms_provider'] === 'textsms') {
                        $sms = new TextSMS($adminSms['textsms_api_key'], $adminSms['textsms_partner_id'], $adminSms['textsms_sender_id']);
                        $smsResult = $sms->sendSMS($school['phone'], $smsMessage);
                        file_put_contents(__DIR__ . '/b2b_callback.log', date('Y-m-d H:i:s') . " - SMS sent via Text SMS: " . print_r($smsResult, true) . "\n", FILE_APPEND);
                    }
                }
            }
        } catch (Throwable $smsError) {
            file_put_contents(__DIR__ . '/b2b_callback.log', date('Y-m-d H:i:s') . " - Failed to send withdrawal SMS: " . $smsError->getMessage() . "\n", FILE_APPEND);
            // SMS delivery errors must not affect the completed B2B transaction.
        }

    } else {
        // Failed B2B transfer
        $stmt = $pdo->prepare("UPDATE school_withdrawals SET 
            status = 'failed', 
            result_code = ?, 
            result_desc = ?, 
            callback_payload = ? 
            WHERE id = ?");
        $stmt->execute([
            (string) $resultCode,
            $resultDesc ?: 'B2B payment failed at Safaricom.',
            $jsonData,
            $withdrawal['id']
        ]);

        $pdo->commit();
        file_put_contents(__DIR__ . '/b2b_callback.log', date('Y-m-d H:i:s') . " - B2B Failed: $resultDesc\n", FILE_APPEND);
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("B2B Callback error: " . $e->getMessage());
    file_put_contents(__DIR__ . '/b2b_callback.log', date('Y-m-d H:i:s') . " - Callback exception: " . $e->getMessage() . "\n", FILE_APPEND);
}

echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
