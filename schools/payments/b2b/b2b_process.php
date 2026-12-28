<?php
/**
 * School M-Pesa B2B Withdrawal Processor
 * Handles automated B2B disbursements for:
 * 1. Bank Accounts (via Bank M-Pesa Paybill using BusinessPayBill)
 * 2. School Paybills (via BusinessPayBill)
 * 3. Buy Goods Tills (via BusinessBuyGoods)
 */

session_start();
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../config/mpesa_config.php';

// Set response helper
function respondOrRedirect(array $payload, string $redirectUrl = '../../account.php'): void
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $isJson = stripos($accept, 'application/json') !== false || strtolower($requestedWith) === 'xmlhttprequest';

    if ($isJson) {
        header('Content-Type: application/json');
        echo json_encode($payload);
        exit;
    }

    $key = !empty($payload['success']) ? 'success' : 'error';
    $message = $payload['message'] ?? (!empty($payload['success']) ? 'Withdrawal request sent.' : 'Withdrawal request failed.');
    header('Location: ' . $redirectUrl . '?' . http_build_query([$key => $message]));
    exit;
}

// Authentication Check
if (!isset($_SESSION['school_id'])) {
    respondOrRedirect(['success' => false, 'message' => 'Unauthorized. Please log in again.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondOrRedirect(['success' => false, 'message' => 'Invalid request method.']);
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    respondOrRedirect(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
}

// Verify PIN has been confirmed within last 10 minutes
if (empty($_SESSION['withdrawal_pin_verified_at']) || (time() - $_SESSION['withdrawal_pin_verified_at']) > 600) {
    respondOrRedirect(['success' => false, 'message' => 'Withdrawal PIN verification expired. Please re-enter your PIN.']);
}

// Helper: Generate Security Credential for Daraja
function generateSecurityCredential(string $initiatorPassword, string $mpesaApiUrl): string
{
    $isSandbox = strpos($mpesaApiUrl, 'sandbox') !== false;
    $certUrl = $isSandbox 
        ? 'https://developer.safaricom.co.ke/certificates/SandboxCertificate.cer'
        : 'https://developer.safaricom.co.ke/certificates/ProductionCertificate.cer';
    $certPath = __DIR__ . ($isSandbox ? '/SandboxCertificate.cer' : '/ProductionCertificate.cer');

    if (!file_exists($certPath)) {
        $certContent = @file_get_contents($certUrl);
        if ($certContent !== false) {
            file_put_contents($certPath, $certContent);
        } elseif (file_exists(__DIR__ . '/../b2c/SandboxCertificate.cer')) {
            copy(__DIR__ . '/../b2c/SandboxCertificate.cer', $certPath);
        }
    }

    $publicKey = file_get_contents($certPath);
    if ($publicKey === false || openssl_pkey_get_public($publicKey) === false) {
        throw new RuntimeException("Failed to load Daraja certificate from $certPath");
    }

    $encrypted = '';
    if (!openssl_public_encrypt($initiatorPassword, $encrypted, $publicKey, OPENSSL_PKCS1_PADDING)) {
        throw new RuntimeException("Failed to encrypt initiator password: " . openssl_error_string());
    }

    return base64_encode($encrypted);
}

$withdrawalId = null;
$referenceNumber = null;

try {
    $schoolId = (int) $_SESSION['school_id'];
    $schoolName = $_SESSION['school_name'] ?? 'School';

    // Get school info
    $stmt = $pdo->prepare("SELECT phone, school_name FROM schools WHERE id = ?");
    $stmt->execute([$schoolId]);
    $schoolData = $stmt->fetch();
    $schoolPhone = $schoolData['phone'] ?? '';
    if (!empty($schoolData['school_name'])) {
        $schoolName = $schoolData['school_name'];
    }

    // Rate Limiting: Max 5 requests per 5 minutes per school
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM school_withdrawals 
                          WHERE school_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    $stmt->execute([$schoolId]);
    if ((int) $stmt->fetchColumn() >= 5) {
        respondOrRedirect(['success' => false, 'message' => 'Too many withdrawal requests. Please wait a few minutes before trying again.']);
    }

    // Read form inputs
    $amount = (int) round((float) ($_POST['amount'] ?? 0));
    $destinationType = strtolower(trim($_POST['destination_type'] ?? 'bank'));
    $payoutAccountId = !empty($_POST['payout_account_id']) ? (int) $_POST['payout_account_id'] : null;
    $notes = trim($_POST['notes'] ?? '');

    if ($amount < 1) {
        throw new InvalidArgumentException('Please enter a valid withdrawal amount.');
    }

    // Determine B2B parameters
    $b2bCommandId = 'BusinessPayBill';
    $senderIdentifierType = '4';    // Business Shortcode
    $receiverIdentifierType = '4';  // Business Shortcode / Paybill
    $partyB = '';
    $accountReference = '';
    $destinationName = '';
    $destinationAccount = '';
    $destinationExtra = '';

    // Check if school used a saved payout account
    if ($payoutAccountId > 0) {
        $stmt = $pdo->prepare("SELECT spa.*, b.bank_name as live_bank_name, b.paybill_number as live_paybill 
                              FROM school_payout_accounts spa 
                              LEFT JOIN banks b ON spa.bank_id = b.id 
                              WHERE spa.id = ? AND spa.school_id = ? AND spa.status = 'active'");
        $stmt->execute([$payoutAccountId, $schoolId]);
        $savedAccount = $stmt->fetch();

        if (!$savedAccount) {
            throw new InvalidArgumentException('Selected payout destination was not found.');
        }

        $destinationType = $savedAccount['account_type'];
        if ($destinationType === 'bank') {
            $partyB = $savedAccount['bank_paybill'] ?: $savedAccount['live_paybill'];
            $accountReference = $savedAccount['account_number'];
            $destinationName = $savedAccount['bank_name'] ?: $savedAccount['live_bank_name'];
            $destinationAccount = $savedAccount['account_number'];
            $destinationExtra = 'Bank Paybill: ' . $partyB;
            $b2bCommandId = 'BusinessPayBill';
            $receiverIdentifierType = '4';
        } elseif ($destinationType === 'paybill') {
            $partyB = $savedAccount['business_shortcode'];
            $accountReference = $savedAccount['account_number'];
            $destinationName = $savedAccount['account_name'];
            $destinationAccount = $savedAccount['business_shortcode'];
            $destinationExtra = 'Ref: ' . $accountReference;
            $b2bCommandId = 'BusinessPayBill';
            $receiverIdentifierType = '4';
        } elseif ($destinationType === 'till') {
            $partyB = $savedAccount['business_shortcode'];
            $accountReference = $savedAccount['business_shortcode'];
            $destinationName = $savedAccount['account_name'];
            $destinationAccount = $savedAccount['business_shortcode'];
            $destinationExtra = 'Till: ' . $partyB;
            $b2bCommandId = 'BusinessBuyGoods';
            $receiverIdentifierType = '2';
        } else {
            throw new InvalidArgumentException('The saved payout destination must be a bank, paybill, or till.');
        }
    } else {
        // Direct custom destination selection
        if ($destinationType === 'bank') {
            $bankId = intval($_POST['bank_id'] ?? 0);
            $accountNumber = preg_replace('/\s+/', '', trim($_POST['destination_account'] ?? ''));
            $accountName = trim($_POST['destination_name'] ?? $schoolName);

            if ($bankId <= 0) {
                throw new InvalidArgumentException('Please select your commercial bank from the list.');
            }
            if (empty($accountNumber)) {
                throw new InvalidArgumentException('Enter the school bank account number.');
            }

            $bStmt = $pdo->prepare("SELECT * FROM banks WHERE id = ? AND status = 'active'");
            $bStmt->execute([$bankId]);
            $bank = $bStmt->fetch();

            if (!$bank) {
                throw new InvalidArgumentException('The selected bank is inactive or does not exist.');
            }

            $partyB = $bank['paybill_number'];
            $accountReference = $accountNumber;
            $destinationName = $bank['bank_name'];
            $destinationAccount = $accountNumber;
            $destinationExtra = 'Bank Paybill: ' . $partyB . (!empty($_POST['destination_extra']) ? ' | ' . trim($_POST['destination_extra']) : '');
            $b2bCommandId = 'BusinessPayBill';
            $receiverIdentifierType = '4';

        } elseif ($destinationType === 'paybill') {
            $paybillNumber = preg_replace('/\D/', '', trim($_POST['destination_account'] ?? ''));
            $accountRef = trim($_POST['destination_extra'] ?? 'FEES');
            $businessName = trim($_POST['destination_name'] ?? $schoolName);

            if (empty($paybillNumber)) {
                throw new InvalidArgumentException('Enter a valid Paybill number.');
            }

            $partyB = $paybillNumber;
            $accountReference = $accountRef ?: 'FEES';
            $destinationName = $businessName;
            $destinationAccount = $paybillNumber;
            $destinationExtra = 'Ref: ' . $accountReference;
            $b2bCommandId = 'BusinessPayBill';
            $receiverIdentifierType = '4';

        } elseif ($destinationType === 'till') {
            $tillNumber = preg_replace('/\D/', '', trim($_POST['destination_account'] ?? ''));
            $storeName = trim($_POST['destination_name'] ?? $schoolName);

            if (empty($tillNumber)) {
                throw new InvalidArgumentException('Enter a valid Buy Goods Till number.');
            }

            $partyB = $tillNumber;
            $accountReference = $tillNumber;
            $destinationName = $storeName;
            $destinationAccount = $tillNumber;
            $destinationExtra = 'Till: ' . $partyB;
            $b2bCommandId = 'BusinessBuyGoods';
            $receiverIdentifierType = '2';

        } else {
            throw new InvalidArgumentException('Invalid destination method selected.');
        }
    }

    // Atomic Balance Check and Locking
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT balance FROM school_balances WHERE school_id = ? FOR UPDATE");
    $stmt->execute([$schoolId]);
    $currentBalance = $stmt->fetchColumn();

    if ($currentBalance === false) {
        throw new RuntimeException('School account balance record not found.');
    }

    // Calculate pending withdrawals
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_withdrawals WHERE school_id = ? AND status = 'pending'");
    $stmt->execute([$schoolId]);
    $pendingTotal = (float) $stmt->fetchColumn();
    if ($pdo->query("SHOW TABLES LIKE 'employee_payroll_disbursements'")->fetchColumn()) {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM employee_payroll_disbursements WHERE school_id = ? AND status IN ('initiating','pending')");
        $stmt->execute([$schoolId]);
        $pendingTotal += (float)$stmt->fetchColumn();
    }
    $availableToWithdraw = (float) $currentBalance - $pendingTotal;

    if ($amount > $availableToWithdraw) {
        throw new RuntimeException("Insufficient available balance. Available: KES " . number_format($availableToWithdraw, 2) . ", Requested: KES " . number_format($amount, 2));
    }

    $referenceNumber = 'WDR-' . date('YmdHis') . '-' . $schoolId . '-' . random_int(100, 999);
    $remarks = !empty($notes) ? $notes : 'School withdrawal ' . $referenceNumber;
    $initialDesc = "M-Pesa B2B request created. Waiting for Safaricom confirmation.";

    // Insert pending withdrawal
    $stmt = $pdo->prepare("INSERT INTO school_withdrawals 
        (school_id, payout_account_id, amount, destination_type, b2b_command_id, destination_name, destination_account, destination_extra, notes, status, reference_number, result_desc) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)");
    $stmt->execute([
        $schoolId,
        $payoutAccountId,
        $amount,
        $destinationType,
        $b2bCommandId,
        $destinationName,
        $destinationAccount,
        $destinationExtra,
        $notes,
        $referenceNumber,
        $initialDesc
    ]);
    $withdrawalId = (int) $pdo->lastInsertId();

    $pdo->commit();

    // Consume the PIN verification token once used
    unset($_SESSION['withdrawal_pin_verified_at']);

    // Obtain M-Pesa OAuth Access Token using B2B/shared consumer credentials from config
    $authUrl = defined('MPESA_AUTH_URL') ? MPESA_AUTH_URL : 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
    $ck = defined('MPESA_CONSUMER_KEY') ? MPESA_CONSUMER_KEY : '';
    $cs = defined('MPESA_CONSUMER_SECRET') ? MPESA_CONSUMER_SECRET : '';
    $authCurl = curl_init($authUrl);
    curl_setopt($authCurl, CURLOPT_HTTPHEADER, ['Content-Type: application/json; charset=utf8']);
    curl_setopt($authCurl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($authCurl, CURLOPT_HEADER, false);
    curl_setopt($authCurl, CURLOPT_USERPWD, $ck . ':' . $cs);
    curl_setopt($authCurl, CURLOPT_SSL_VERIFYPEER, false);
    $authResult = curl_exec($authCurl);
    curl_close($authCurl);
    $authData = json_decode($authResult);
    $access_token = $authData->access_token ?? null;

    if (empty($access_token)) {
        $msg = 'Failed to obtain Safaricom M-Pesa access token.';
        $pdo->prepare("UPDATE school_withdrawals SET status = 'failed', result_desc = ? WHERE id = ?")->execute([$msg, $withdrawalId]);
        throw new RuntimeException($msg);
    }

    // M-Pesa B2B Configuration — uses dedicated B2B credentials (NOT B2C or STK shortcode)
    $b2bUrl = trim((string) MPESA_B2B_URL);
    $initiatorName = trim((string) MPESA_B2B_INITIATOR_NAME);
    $initiatorPass = (string) MPESA_B2B_INITIATOR_PASSWORD;
    $businessShortCode = trim((string) MPESA_B2B_SHORTCODE); // PartyA
    if ($b2bUrl === '' || $initiatorName === '' || $initiatorPass === '' || $businessShortCode === '') {
        throw new RuntimeException('B2B settings are incomplete. Configure the B2B URL, shortcode, initiator name, and initiator password in admin M-Pesa settings.');
    }
    $urlIsSandbox = strpos($b2bUrl, 'sandbox.safaricom.co.ke') !== false;
    $authIsSandbox = strpos(MPESA_AUTH_URL, 'sandbox.safaricom.co.ke') !== false;
    if ($urlIsSandbox !== $authIsSandbox) {
        throw new RuntimeException('B2B and OAuth URLs use different Safaricom environments. Set both to sandbox or both to production.');
    }

    $securityCredential = generateSecurityCredential($initiatorPass, $b2bUrl);

    $baseUrl = rtrim(MPESA_CALLBACK_BASE_URL, '/');
    $queueTimeoutUrl = $baseUrl . (defined('MPESA_SCHOOLS_B2B_TIMEOUT_PATH') ? MPESA_SCHOOLS_B2B_TIMEOUT_PATH : '/kenyaeduhub/schools/payments/b2b/b2b_timeout.php');
    $resultUrl = $baseUrl . (defined('MPESA_SCHOOLS_B2B_RESULT_PATH') ? MPESA_SCHOOLS_B2B_RESULT_PATH : '/kenyaeduhub/schools/payments/b2b/b2b_result.php');

    // Build B2B Payload
    $b2bPayload = [
        'Initiator' => $initiatorName,
        'SecurityCredential' => $securityCredential,
        'CommandID' => $b2bCommandId,
        'SenderIdentifierType' => $senderIdentifierType,
        'RecieverIdentifierType' => $receiverIdentifierType,
        'Amount' => (string) $amount,
        'PartyA' => $businessShortCode,
        'PartyB' => $partyB,
        'AccountReference' => $accountReference,
        'Requester' => $schoolPhone ?: '254700000000',
        'Remarks' => substr($remarks, 0, 100),
        'QueueTimeOutURL' => $queueTimeoutUrl,
        'ResultURL' => $resultUrl,
    ];

    error_log("B2B request for withdrawal #$withdrawalId: endpoint=$b2bUrl command=$b2bCommandId partyA=$businessShortCode partyB=$partyB amount=$amount (security credential omitted)");

    // Send cURL Request to Daraja
    $ch = curl_init($b2bUrl);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $access_token,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($b2bPayload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlError) {
        $msg = "M-Pesa B2B connection error: " . $curlError;
        $pdo->prepare("UPDATE school_withdrawals SET status = 'failed', result_desc = ? WHERE id = ?")->execute([$msg, $withdrawalId]);
        throw new RuntimeException($msg);
    }

    $responseData = json_decode($response, true);
    error_log("B2B Daraja Response (HTTP $httpCode): " . $response);

    if (isset($responseData['ResponseCode']) && $responseData['ResponseCode'] === '0') {
        $convId = $responseData['ConversationID'] ?? null;
        $origConvId = $responseData['OriginatorConversationID'] ?? null;
        $resDesc = $responseData['ResponseDescription'] ?? 'B2B payment request accepted by Safaricom.';

        $stmt = $pdo->prepare("UPDATE school_withdrawals SET originator_conversation_id = ?, conversation_id = ?, result_desc = ? WHERE id = ?");
        $stmt->execute([$origConvId, $convId, $resDesc, $withdrawalId]);

        respondOrRedirect([
            'success' => true,
            'message' => 'Withdrawal initiated successfully via M-Pesa B2B. Awaiting Safaricom confirmation.',
            'reference_number' => $referenceNumber,
            'withdrawal_id' => $withdrawalId
        ]);
    } else {
        $errorMessage = $responseData['errorMessage'] ?? ($responseData['ResponseDescription'] ?? 'Failed to initiate B2B transaction with Safaricom.');
        $errorCode = $responseData['errorCode'] ?? ($responseData['ResponseCode'] ?? 'UNKNOWN');

        $stmt = $pdo->prepare("UPDATE school_withdrawals SET status = 'failed', result_code = ?, result_desc = ?, callback_payload = ? WHERE id = ?");
        $stmt->execute([$errorCode, $errorMessage, $response, $withdrawalId]);

        respondOrRedirect([
            'success' => false,
            'message' => 'M-Pesa B2B request was rejected by Safaricom: ' . $errorMessage,
            'reference_number' => $referenceNumber,
            'withdrawal_id' => $withdrawalId
        ]);
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($withdrawalId !== null) {
        try {
            $pdo->prepare("UPDATE school_withdrawals SET status = 'failed', result_desc = ? WHERE id = ? AND status = 'pending'")
                ->execute([$e->getMessage(), $withdrawalId]);
        } catch (Throwable $updateError) {
            error_log('Could not mark B2B withdrawal failed: ' . $updateError->getMessage());
        }
    }
    error_log("B2B Processing Error: " . $e->getMessage());
    respondOrRedirect([
        'success' => false,
        'message' => $e->getMessage(),
        'reference_number' => $referenceNumber,
        'withdrawal_id' => $withdrawalId
    ]);
}
