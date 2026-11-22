<?php
/**
 * Check B2B/B2C Withdrawal Status for Schools
 * 
 * Strategy:
 * 1. Always check DB first (fast path — callback may have already arrived)
 * 2. If still pending AND attempt >= 5 AND it's a B2B transaction with a ConversationID,
 *    actively query Safaricom Transaction Status API as a fallback.
 * 3. If Safaricom confirms success/failure, update DB and return result.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../config/mpesa_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['school_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// ─── Helper: Generate SecurityCredential ──────────────────────────────────────
function buildSecurityCredential(string $password, string $apiUrl): ?string
{
    $isSandbox = strpos($apiUrl, 'sandbox') !== false;
    $certPath = __DIR__ . '/../../schools/payments/b2b/' . ($isSandbox ? 'SandboxCertificate.cer' : 'ProductionCertificate.cer');
    if (!file_exists($certPath)) {
        $certPath = __DIR__ . '/../../schools/payments/b2c/' . ($isSandbox ? 'SandboxCertificate.cer' : 'ProductionCertificate.cer');
    }
    if (!file_exists($certPath)) return null;

    $publicKey = file_get_contents($certPath);
    $encrypted = '';
    if (!openssl_public_encrypt($password, $encrypted, $publicKey, OPENSSL_PKCS1_PADDING)) return null;
    return base64_encode($encrypted);
}

// ─── Helper: Get OAuth Token ──────────────────────────────────────────────────
function getMpesaToken(): ?string
{
    $authCurl = curl_init(MPESA_AUTH_URL);
    curl_setopt($authCurl, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($authCurl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($authCurl, CURLOPT_USERPWD, MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET);
    curl_setopt($authCurl, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($authCurl, CURLOPT_TIMEOUT, 10);
    $result = curl_exec($authCurl);
    curl_close($authCurl);
    $data = json_decode($result);
    return $data->access_token ?? null;
}

// ─── Helper: Query Safaricom Transaction Status ───────────────────────────────
function queryTransactionStatus(array $withdrawal): ?array
{
    $origConvId = $withdrawal['originator_conversation_id'] ?? '';
    $convId     = $withdrawal['conversation_id'] ?? '';

    if (empty($origConvId) && empty($convId)) return null;

    $token = getMpesaToken();
    if (!$token) return null;

    $b2bUrl    = trim((string) MPESA_B2B_URL);
    $isSandbox = strpos($b2bUrl, 'sandbox') !== false;
    $queryUrl  = $isSandbox
        ? 'https://sandbox.safaricom.co.ke/mpesa/transactionstatus/v1/query'
        : 'https://api.safaricom.co.ke/mpesa/transactionstatus/v1/query';

    $initiatorName = trim((string) MPESA_B2B_INITIATOR_NAME);
    $initiatorPass = (string) MPESA_B2B_INITIATOR_PASSWORD;
    $shortcode     = trim((string) MPESA_B2B_SHORTCODE);
    if ($b2bUrl === '' || $initiatorName === '' || $initiatorPass === '' || $shortcode === '') return null;

    $secCred = buildSecurityCredential($initiatorPass, $b2bUrl);
    if (!$secCred) return null;

    $baseUrl      = rtrim(MPESA_CALLBACK_BASE_URL, '/');
    $resultUrl    = $baseUrl . '/kenyaeduhub/schools/payments/b2b/b2b_result.php';
    $timeoutUrl   = $baseUrl . '/kenyaeduhub/schools/payments/b2b/b2b_timeout.php';

    $payload = [
        'Initiator'              => $initiatorName,
        'SecurityCredential'     => $secCred,
        'CommandID'              => 'TransactionStatusQuery',
        'TransactionID'          => $withdrawal['mpesa_receipt_number'] ?? '',
        'OriginatorConversationID' => $origConvId,
        'PartyA'                 => $shortcode,
        'IdentifierType'         => '4',
        'ResultURL'              => $resultUrl,
        'QueueTimeOutURL'        => $timeoutUrl,
        'Remarks'                => 'Status check for withdrawal #' . $withdrawal['id'],
        'Occasion'               => 'StatusQuery',
    ];

    $ch = curl_init($queryUrl);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    error_log("TransactionStatus query for withdrawal #{$withdrawal['id']}: HTTP $httpCode — $response");
    file_put_contents(
        __DIR__ . '/../../schools/payments/b2b/b2b_callback.log',
        date('Y-m-d H:i:s') . " - TransactionStatus query #{$withdrawal['id']} HTTP $httpCode: $response\n",
        FILE_APPEND
    );

    $data = json_decode($response, true);
    return $data;
}

// ─── Main ─────────────────────────────────────────────────────────────────────
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $withdrawal_id = intval($_POST['withdrawal_id'] ?? 0);
    $attempt       = intval($_POST['attempt'] ?? 1);

    if ($withdrawal_id <= 0) {
        throw new Exception('Missing or invalid withdrawal ID');
    }

    $stmt = $pdo->prepare("SELECT * FROM school_withdrawals WHERE id = ? AND school_id = ? LIMIT 1");
    $stmt->execute([$withdrawal_id, $_SESSION['school_id']]);
    $withdrawal = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$withdrawal) {
        echo json_encode([
            'success' => true,
            'found'   => false,
            'status'  => 'not_found',
            'message' => 'Withdrawal not found — it may have expired.'
        ]);
        exit;
    }

    $status      = $withdrawal['status'];
    $receipt     = $withdrawal['mpesa_receipt_number'] ?? '';
    $amount      = $withdrawal['amount'];
    $resultDesc  = $withdrawal['result_desc'] ?? '';
    $destType    = $withdrawal['destination_type'] ?? '';

    // ── Fast path: already resolved by callback ───────────────────────────────
    if ($status === 'completed') {
        echo json_encode([
            'success'          => true,
            'found'            => true,
            'status'           => 'success',
            'mpesa_receipt'    => $receipt,
            'amount'           => $amount,
            'reference_number' => $withdrawal['reference_number'] ?? '',
            'source'           => 'callback'
        ]);
        exit;
    }

    if ($status === 'failed') {
        echo json_encode([
            'success'       => true,
            'found'         => true,
            'status'        => 'failed',
            'error_message' => $resultDesc ?: 'Withdrawal failed.',
            'amount'        => $amount,
            'source'        => 'callback'
        ]);
        exit;
    }

    // ── Still pending ─────────────────────────────────────────────────────────
    // For B2B transactions: fire Transaction Status Query ONCE at attempt 10 only
    // (not every attempt — Safaricom's WAF/Incapsula will rate-limit and block the IP)
    $isB2B = in_array($destType, ['bank', 'paybill', 'till']);
    $hasConversationId = !empty($withdrawal['originator_conversation_id']);

    $queryResult = null;
    $querySent = false;
    if ($isB2B && $hasConversationId && $attempt == 10) {
        // Fire exactly once at attempt 10 (~3.3 minutes into polling for B2B)
        $queryResult = queryTransactionStatus($withdrawal);
        $querySent = true;
    }

    // Check if the query itself returned a synchronous result (rare but possible)
    // Usually the result comes via ResultURL callback — but log it either way
    $queryMessage = null;
    if ($queryResult) {
        $respCode = $queryResult['ResponseCode'] ?? $queryResult['errorCode'] ?? null;
        $respDesc = $queryResult['ResponseDescription'] ?? $queryResult['errorMessage'] ?? null;

        if ($respCode === '0') {
            $queryMessage = 'Status query submitted to Safaricom. Awaiting result via callback.';
        } elseif ($respCode !== null) {
            $queryMessage = "Status query response: $respDesc";
        }
    }

    echo json_encode([
        'success'          => true,
        'found'            => true,
        'status'           => 'pending',
        'amount'           => $amount,
        'reference_number' => $withdrawal['reference_number'] ?? '',
        'query_sent'       => $querySent,
        'query_message'    => $queryMessage,
        'source'           => 'polling'
    ]);

} catch (Exception $e) {
    error_log("check_b2c_status error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
