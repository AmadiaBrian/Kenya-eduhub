<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../config/mpesa_config.php';

function payrollMpesaRespond(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

function payrollMpesaDateAmount($value): string
{
    if ((!is_string($value) && !is_numeric($value)) || !preg_match('/^\d{1,10}(\.\d{1,2})?$/', (string)$value)) {
        throw new InvalidArgumentException('Enter a valid whole-shilling M-Pesa amount.');
    }
    if ((float)$value < 1 || (float)$value !== (float)(int)$value) {
        throw new InvalidArgumentException('M-Pesa payments must be at least KES 1 and have no cents.');
    }
    return (string)(int)$value;
}

function payrollMpesaNormalizePhone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if (strlen($digits) === 10 && str_starts_with($digits, '0')) $digits = '254' . substr($digits, 1);
    if (strlen($digits) === 9 && preg_match('/^[17]/', $digits)) $digits = '254' . $digits;
    if (strlen($digits) !== 12 || !preg_match('/^254[17]/', $digits)) {
        throw new InvalidArgumentException('Employee phone must be a Kenyan M-Pesa number.');
    }
    return $digits;
}

function payrollMpesaGetToken(): string
{
    $curl = curl_init(MPESA_AUTH_URL);
    curl_setopt_array($curl, [
        CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30
    ]);
    $body = curl_exec($curl);
    $error = curl_error($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    $data = json_decode((string)$body, true);
    if ($error || $status < 200 || $status >= 300 || empty($data['access_token'])) {
        throw new RuntimeException('Could not obtain an M-Pesa access token. Check admin M-Pesa settings.');
    }
    return $data['access_token'];
}

function payrollMpesaSecurityCredential(string $password, string $endpoint): string
{
    $sandbox = strpos($endpoint, 'sandbox') !== false;
    $certificatePath = dirname(__DIR__) . '/payments/' . ($sandbox ? 'b2b/SandboxCertificate.cer' : 'b2b/ProductionCertificate.cer');
    if (!is_file($certificatePath)) {
        $certificateUrl = $sandbox
            ? 'https://developer.safaricom.co.ke/certificates/SandboxCertificate.cer'
            : 'https://developer.safaricom.co.ke/certificates/ProductionCertificate.cer';
        $certificate = @file_get_contents($certificateUrl);
        if ($certificate === false) throw new RuntimeException('Could not load the Safaricom certificate.');
        if (@file_put_contents($certificatePath, $certificate) === false) throw new RuntimeException('Could not save the Safaricom certificate.');
    }
    $key = openssl_pkey_get_public((string)file_get_contents($certificatePath));
    if ($key === false || !openssl_public_encrypt($password, $encrypted, $key, OPENSSL_PKCS1_PADDING)) {
        throw new RuntimeException('Could not create the M-Pesa security credential.');
    }
    return base64_encode($encrypted);
}

function payrollMpesaRequest(string $url, string $token, array $payload): array
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30
    ]);
    $body = curl_exec($curl);
    $error = curl_error($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    $data = json_decode((string)$body, true);
    if ($error || $status < 200 || $status >= 300 || !is_array($data)) {
        throw new RuntimeException($error ? 'M-Pesa request connection failed.' : 'M-Pesa returned an invalid response.');
    }
    return $data;
}

function payrollMpesaInitiate(string $method): void
{
    global $pdo;
    $hasSchoolLogin = isset($_SESSION['school_id'], $_SESSION['school_token']);
    $hasFinanceLogin = isset($_SESSION['school_id'], $_SESSION['finance_manager_id']);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || (!$hasSchoolLogin && !$hasFinanceLogin)) {
        payrollMpesaRespond(['success' => false, 'message' => 'Unauthorized payroll payment request.'], 403);
    }
    $csrf = $_POST['csrf_token'] ?? '';
    if (!is_string($csrf) || empty($_SESSION['payroll_csrf_token']) || !hash_equals($_SESSION['payroll_csrf_token'], $csrf)) {
        payrollMpesaRespond(['success' => false, 'message' => 'Your session expired. Refresh and try again.'], 403);
    }
    $schoolId = (int)$_SESSION['school_id'];
    $requiredDestinationColumns = ['destination_phone', 'destination_bank_name', 'destination_bank_branch', 'destination_account_name', 'destination_account_number'];
    $stmt = $pdo->query(
        "SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_payroll_payments'
           AND COLUMN_NAME IN ('destination_phone','destination_bank_name','destination_bank_branch','destination_account_name','destination_account_number')"
    );
    $presentDestinationColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $missingDestinationColumns = array_values(array_diff($requiredDestinationColumns, $presentDestinationColumns));
    if ($missingDestinationColumns) {
        $activeDatabase = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
        payrollMpesaRespond([
            'success' => false,
            'message' => 'Payroll payment columns are missing from database ' . $activeDatabase . ': '
                . implode(', ', $missingDestinationColumns)
                . '. Run database/new/setup_employee_payroll.sql in users_db before sending payroll payments.'
        ], 409);
    }
    $periodId = filter_var($_POST['period_id'] ?? null, FILTER_VALIDATE_INT);
    if ($periodId === false || $periodId < 1) payrollMpesaRespond(['success' => false, 'message' => 'Select a payroll period.'], 422);

    try {
        $amount = payrollMpesaDateAmount($_POST['amount'] ?? '');
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "SELECT pp.id, pp.employee_id, pp.amount_due, pp.status, e.full_name, e.phone,
                    e.bank_account_name, e.bank_account_number, e.bank_branch,
                    b.bank_name, b.paybill_number, s.phone AS school_phone
             FROM employee_payroll_periods pp
             JOIN employees e ON e.id = pp.employee_id AND e.school_id = ?
             JOIN schools s ON s.id = e.school_id
             LEFT JOIN banks b ON b.id = e.bank_id
             WHERE pp.id = ? FOR UPDATE"
        );
        $stmt->execute([$schoolId, $periodId]);
        $period = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$period || in_array($period['status'], ['paid','cancelled'], true)) throw new InvalidArgumentException('This payroll period is not open.');

        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM employee_payroll_payments WHERE payroll_period_id = ?");
        $stmt->execute([$periodId]);
        $paid = (float)$stmt->fetchColumn();
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM employee_payroll_disbursements WHERE payroll_period_id = ? AND status IN ('initiating','pending')");
        $stmt->execute([$periodId]);
        $reservedForPeriod = (float)$stmt->fetchColumn();
        if ((float)$amount + $paid + $reservedForPeriod > (float)$period['amount_due'] + 0.001) {
            throw new InvalidArgumentException('This payment exceeds the remaining payroll balance.');
        }
        if ($method === 'mpesa_b2b') {
            if (empty($period['bank_account_number']) || empty($period['paybill_number'])) {
                throw new InvalidArgumentException('Add the employee bank account and its M-Pesa bank Paybill in Employees/Bank settings first.');
            }
        } elseif ($method === 'mpesa_b2c') {
            $period['phone'] = payrollMpesaNormalizePhone((string)($period['phone'] ?? ''));
            if ((int)$amount < 10) throw new InvalidArgumentException('M-Pesa B2C payments must be at least KES 10.');
        } else {
            throw new InvalidArgumentException('Unsupported M-Pesa payroll method.');
        }

        $stmt = $pdo->prepare("SELECT balance FROM school_balances WHERE school_id = ? FOR UPDATE");
        $stmt->execute([$schoolId]);
        $balance = $stmt->fetchColumn();
        if ($balance === false) throw new RuntimeException('School balance account was not found.');
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM school_withdrawals WHERE school_id = ? AND status = 'pending'");
        $stmt->execute([$schoolId]);
        $pendingWithdrawals = (float)$stmt->fetchColumn();
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM employee_payroll_disbursements WHERE school_id = ? AND status IN ('initiating','pending')");
        $stmt->execute([$schoolId]);
        $pendingPayroll = (float)$stmt->fetchColumn();
        if ((float)$balance - $pendingWithdrawals - $pendingPayroll < (float)$amount) {
            throw new InvalidArgumentException('Insufficient school balance for this payroll payment.');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO employee_payroll_disbursements
                (school_id, payroll_period_id, employee_id, payment_method, amount, destination_phone,
                 destination_bank_name, destination_bank_branch, destination_account_name,
                 destination_account_number, destination_paybill, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'initiating')"
        );
        $stmt->execute([
            $schoolId, $periodId, (int)$period['employee_id'], $method, $amount,
            $method === 'mpesa_b2c' ? $period['phone'] : null,
            $method === 'mpesa_b2b' ? $period['bank_name'] : null,
            $method === 'mpesa_b2b' ? $period['bank_branch'] : null,
            $method === 'mpesa_b2b' ? $period['bank_account_name'] : null,
            $method === 'mpesa_b2b' ? $period['bank_account_number'] : null,
            $method === 'mpesa_b2b' ? $period['paybill_number'] : null
        ]);
        $disbursementId = (int)$pdo->lastInsertId();
        $pdo->commit();

        $baseUrl = rtrim(MPESA_CALLBACK_BASE_URL, '/');
        if ($method === 'mpesa_b2b') {
            if (empty(MPESA_B2B_URL) || empty(MPESA_B2B_SHORTCODE) || empty(MPESA_B2B_INITIATOR_NAME) || empty(MPESA_B2B_INITIATOR_PASSWORD)) {
                throw new RuntimeException('M-Pesa B2B settings are incomplete in Admin Settings.');
            }
            $payload = [
                'Initiator' => MPESA_B2B_INITIATOR_NAME,
                'SecurityCredential' => payrollMpesaSecurityCredential(MPESA_B2B_INITIATOR_PASSWORD, MPESA_B2B_URL),
                'CommandID' => 'BusinessPayBill',
                'SenderIdentifierType' => '4',
                'RecieverIdentifierType' => '4',
                'Amount' => (int)$amount,
                'PartyA' => MPESA_B2B_SHORTCODE,
                'PartyB' => $period['paybill_number'],
                'AccountReference' => $period['bank_account_number'],
                'Requester' => $period['school_phone'] ?: '254700000000',
                'Remarks' => 'Payroll ' . $periodId . ' ' . $period['full_name'],
                'QueueTimeOutURL' => $baseUrl . MPESA_SCHOOLS_PAYROLL_B2B_TIMEOUT_PATH,
                'ResultURL' => $baseUrl . MPESA_SCHOOLS_PAYROLL_B2B_RESULT_PATH
            ];
            $endpoint = MPESA_B2B_URL;
        } else {
            if (empty(MPESA_B2C_URL) || empty(MPESA_B2C_SHORTCODE) || empty(MPESA_B2C_INITIATOR_NAME) || empty(MPESA_B2C_INITIATOR_PASSWORD)) {
                throw new RuntimeException('M-Pesa B2C settings are incomplete in Admin Settings.');
            }
            $payload = [
                'InitiatorName' => MPESA_B2C_INITIATOR_NAME,
                'SecurityCredential' => payrollMpesaSecurityCredential(MPESA_B2C_INITIATOR_PASSWORD, MPESA_B2C_URL),
                'CommandID' => MPESA_B2C_COMMAND_ID ?: 'SalaryPayment',
                'Amount' => (int)$amount,
                'PartyA' => MPESA_B2C_SHORTCODE,
                'PartyB' => $period['phone'],
                'Remarks' => 'Payroll ' . $periodId . ' ' . $period['full_name'],
                'QueueTimeOutURL' => $baseUrl . MPESA_SCHOOLS_PAYROLL_B2C_TIMEOUT_PATH,
                'ResultURL' => $baseUrl . MPESA_SCHOOLS_PAYROLL_B2C_RESULT_PATH,
                'Occasion' => 'PAY-' . $disbursementId
            ];
            $endpoint = MPESA_B2C_URL;
        }

        $token = payrollMpesaGetToken();
        $response = payrollMpesaRequest($endpoint, $token, $payload);
        $responseCode = (string)($response['ResponseCode'] ?? '');
        if ($responseCode !== '0') {
            $message = $response['errorMessage'] ?? $response['ResponseDescription'] ?? 'Safaricom rejected the payroll payment request.';
            $stmt = $pdo->prepare("UPDATE employee_payroll_disbursements SET status='failed', result_code=?, result_desc=? WHERE id=? AND school_id=?");
            $stmt->execute([$responseCode ?: null, $message, $disbursementId, $schoolId]);
            throw new RuntimeException($message);
        }
        $safePayload = $payload;
        unset($safePayload['SecurityCredential']);
        $stmt = $pdo->prepare(
            "UPDATE employee_payroll_disbursements
             SET status='pending', originator_conversation_id=?, conversation_id=?, result_desc=?, request_payload=?
             WHERE id=? AND school_id=?"
        );
        $stmt->execute([
            $response['OriginatorConversationID'] ?? null,
            $response['ConversationID'] ?? null,
            $response['ResponseDescription'] ?? 'Safaricom accepted the payment request; awaiting callback.',
            json_encode($safePayload),
            $disbursementId,
            $schoolId
        ]);
        payrollMpesaRespond([
            'success' => true,
            'disbursement_id' => $disbursementId,
            'message' => 'M-Pesa accepted the payroll payment request. Waiting for Safaricom confirmation.'
        ]);
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        if (!empty($disbursementId)) {
            try {
                $stmt = $pdo->prepare("UPDATE employee_payroll_disbursements SET status='failed', result_desc=? WHERE id=? AND school_id=? AND status='initiating'");
                $stmt->execute([substr($e->getMessage(), 0, 1000), $disbursementId, $schoolId]);
            } catch (Throwable $ignored) {}
        }
        error_log('Payroll M-Pesa initiation failed: ' . $e->getMessage());
        payrollMpesaRespond(['success' => false, 'message' => $e instanceof InvalidArgumentException ? $e->getMessage() : 'Could not initiate M-Pesa payroll payment. Check payment settings and try again.'], 422);
    }
}

function payrollMpesaNotifySuccess(array $payment): void
{
    global $pdo;
    try {
        $smsDirectory = dirname(__DIR__, 2) . '/sms/';
        require_once $smsDirectory . 'sms_config.php';
        require_once $smsDirectory . 'MobitechSMS.php';
        require_once $smsDirectory . 'TextSMS.php';

        $stmt = $pdo->query('SELECT * FROM admin_sms_settings LIMIT 1');
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$settings || empty($settings['sms_enabled'])) return;

        $amount = number_format((float)$payment['amount'], 2);
        $receipt = trim((string)($payment['receipt'] ?? ''));
        $reference = $receipt !== '' ? $receipt : 'Payroll-' . (int)$payment['disbursement_id'];
        $date = date('d/m/y') . ' at ' . date('h:i A');
        $schoolMessage = $reference . ' Confirmed. KES ' . $amount . ' payroll payment to '
            . $payment['employee_name'] . ' sent on ' . $date . '. New school balance is KES '
            . number_format((float)$payment['new_balance'], 2) . '.';
        $employeeMessage = 'Payroll payment confirmed: KES ' . $amount . ' from '
            . $payment['school_name'] . ' on ' . $date . '. M-Pesa reference: ' . $reference . '.';

        $send = static function (string $phone, string $message) use ($settings): void {
            if ($phone === '') return;
            if (($settings['sms_provider'] ?? '') === 'mobitech') {
                $client = new MobitechSMS($settings['mobitech_api_key'], $settings['mobitech_sender_id']);
                $client->sendSMS($phone, $message);
            } elseif (($settings['sms_provider'] ?? '') === 'textsms') {
                $client = new TextSMS($settings['textsms_api_key'], $settings['textsms_partner_id'], $settings['textsms_sender_id']);
                $client->sendSMS($phone, $message);
            }
        };

        foreach ([
            'school' => [(string)($payment['school_phone'] ?? ''), $schoolMessage],
            'employee' => [(string)($payment['employee_phone'] ?? ''), $employeeMessage]
        ] as $recipient => [$phone, $message]) {
            try {
                $send($phone, $message);
            } catch (Throwable $e) {
                error_log('Payroll M-Pesa SMS to ' . $recipient . ' failed: ' . $e->getMessage());
            }
        }
    } catch (Throwable $e) {
        error_log('Payroll M-Pesa success notification failed: ' . $e->getMessage());
    }
}

function payrollMpesaCallback(string $method, bool $timeout = false): void
{
    global $pdo;
    $json = file_get_contents('php://input') ?: '';
    $data = json_decode($json, true);
    $result = $data['Result'] ?? [];
    $originatorId = (string)($result['OriginatorConversationID'] ?? '');
    $conversationId = (string)($result['ConversationID'] ?? '');
    if ($originatorId === '' && $conversationId === '') {
        payrollMpesaRespond(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
    $code = (string)($result['ResultCode'] ?? '1');
    $description = (string)($result['ResultDesc'] ?? ($timeout ? 'M-Pesa payment timed out.' : 'M-Pesa payment failed.'));
    $receipt = (string)($result['TransactionID'] ?? '');
    if ($receipt === '') {
        foreach (($result['ResultParameters']['ResultParameter'] ?? []) as $parameter) {
            if (($parameter['Key'] ?? '') === 'TransactionReceipt') $receipt = (string)($parameter['Value'] ?? '');
        }
    }
    $notification = null;
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "SELECT * FROM employee_payroll_disbursements
             WHERE payment_method = ? AND ((conversation_id = ? AND ? <> '') OR (originator_conversation_id = ? AND ? <> ''))
             ORDER BY id DESC LIMIT 1 FOR UPDATE"
        );
        $stmt->execute([$method, $conversationId, $conversationId, $originatorId, $originatorId]);
        $disbursement = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($disbursement && $disbursement['status'] !== 'completed') {
            if ($code === '0' && !$timeout) {
                $stmt = $pdo->prepare('SELECT balance FROM school_balances WHERE school_id = ? FOR UPDATE');
                $stmt->execute([(int)$disbursement['school_id']]);
                $balance = $stmt->fetchColumn();
                if ($balance === false || (float)$balance < (float)$disbursement['amount']) {
                    throw new RuntimeException('School balance missing or insufficient at callback completion.');
                }
                $stmt = $pdo->prepare('UPDATE school_balances SET balance = balance - ?, updated_at = CURRENT_TIMESTAMP WHERE school_id = ?');
                $stmt->execute([(float)$disbursement['amount'], (int)$disbursement['school_id']]);
                $stmt = $pdo->prepare('SELECT balance FROM school_balances WHERE school_id = ?');
                $stmt->execute([(int)$disbursement['school_id']]);
                $newBalance = (float)$stmt->fetchColumn();
                $stmt = $pdo->prepare(
                    'SELECT s.school_name, s.phone AS school_phone, e.full_name AS employee_name, e.phone AS employee_phone '
                    . 'FROM schools s JOIN employees e ON e.school_id = s.id WHERE s.id = ? AND e.id = ? LIMIT 1'
                );
                $stmt->execute([(int)$disbursement['school_id'], (int)$disbursement['employee_id']]);
                $people = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
                $stmt = $pdo->prepare(
                    "INSERT INTO employee_payroll_payments
                        (payroll_period_id, employee_id, amount, paid_on, payment_method,
                         destination_phone, destination_bank_name, destination_bank_branch,
                         destination_account_name, destination_account_number, reference, notes)
                     VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    (int)$disbursement['payroll_period_id'], (int)$disbursement['employee_id'],
                    (float)$disbursement['amount'], $method,
                    $disbursement['destination_phone'], $disbursement['destination_bank_name'],
                    $disbursement['destination_bank_branch'], $disbursement['destination_account_name'],
                    $disbursement['destination_account_number'], $receipt ?: null,
                    'Confirmed by Safaricom payroll callback'
                ]);
                $stmt = $pdo->prepare("UPDATE employee_payroll_disbursements SET status='completed', result_code=?, result_desc=?, mpesa_receipt_number=?, callback_payload=?, completed_at=NOW() WHERE id=?");
                $stmt->execute([$code, $description, $receipt ?: null, $json, (int)$disbursement['id']]);
                $stmt = $pdo->prepare('SELECT amount_due FROM employee_payroll_periods WHERE id = ?');
                $stmt->execute([(int)$disbursement['payroll_period_id']]);
                $due = (float)$stmt->fetchColumn();
                $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM employee_payroll_payments WHERE payroll_period_id = ?');
                $stmt->execute([(int)$disbursement['payroll_period_id']]);
                $paid = (float)$stmt->fetchColumn();
                $periodStatus = $paid + 0.001 >= $due ? 'paid' : 'partially_paid';
                $stmt = $pdo->prepare('UPDATE employee_payroll_periods SET status=?, settled_at=? WHERE id=?');
                $stmt->execute([$periodStatus, $periodStatus === 'paid' ? date('Y-m-d H:i:s') : null, (int)$disbursement['payroll_period_id']]);
                $notification = array_merge($people, [
                    'amount' => (float)$disbursement['amount'],
                    'receipt' => $receipt,
                    'new_balance' => $newBalance,
                    'disbursement_id' => (int)$disbursement['id']
                ]);
            } else {
                $stmt = $pdo->prepare("UPDATE employee_payroll_disbursements SET status='failed', result_code=?, result_desc=?, callback_payload=? WHERE id=?");
                $stmt->execute([$code, $description, $json, (int)$disbursement['id']]);
            }
        }
        $pdo->commit();
        if ($notification !== null) payrollMpesaNotifySuccess($notification);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Payroll M-Pesa callback failed: ' . $e->getMessage());
    }
    payrollMpesaRespond($method === 'mpesa_b2b'
        ? ['ResultCode' => 0, 'ResultDesc' => 'Accepted']
        : ['ResponseCode' => '0', 'ResponseDescription' => 'Success']);
}
?>
