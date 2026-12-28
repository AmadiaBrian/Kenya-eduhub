<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../sms/sms_config.php';
require_once __DIR__ . '/../sms/SMSHelper.php';

if (empty($_SESSION['school_id']) || empty($_SESSION['school_token'])) {
    header('Location: index.php?route=login');
    exit;
}

$school_id = (int) $_SESSION['school_id'];
$school_name = $_SESSION['school_name'] ?? 'School';
$active_page = 'messages';
$_SESSION['school_sms_alerts_seen_at'] = date('Y-m-d H:i:s');
if (empty($_SESSION['school_messages_csrf'])) {
    $_SESSION['school_messages_csrf'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['school_messages_csrf'];
$flash = null;
$flash_type = 'success';

function getSchoolMessageRecipient(PDO $pdo, int $schoolId, string $type, int $id): ?array
{
    if ($type === 'parent') {
        $stmt = $pdo->prepare("SELECT id, CONCAT_WS(' ', first_name, last_name) AS full_name, phone FROM parents WHERE id = ? AND school_id = ?");
    } elseif ($type === 'teacher') {
        $stmt = $pdo->prepare("SELECT id, CONCAT_WS(' ', first_name, last_name) AS full_name, phone FROM teachers WHERE id = ? AND school_id = ?");
    } elseif ($type === 'employee') {
        $stmt = $pdo->prepare("SELECT id, full_name, phone FROM employees WHERE id = ? AND school_id = ? AND status = 'active'");
    } else {
        return null;
    }
    $stmt->execute([$id, $schoolId]);
    $recipient = $stmt->fetch(PDO::FETCH_ASSOC);
    return $recipient ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($csrf_token, $postedToken)) {
        $flash = 'Your session expired. Refresh the page and try again.';
        $flash_type = 'danger';
    } elseif (!defined('SMS_ENABLED') || !SMS_ENABLED) {
        $flash = 'SMS sending is currently disabled.';
        $flash_type = 'warning';
    } else {
        $recipientType = $_POST['recipient_type'] ?? '';
        $recipientId = filter_var($_POST['recipient_id'] ?? null, FILTER_VALIDATE_INT);
        $message = trim($_POST['message'] ?? '');

        if (!$recipientId || !in_array($recipientType, ['parent', 'teacher', 'employee'], true) || $message === '') {
            $flash = 'Choose a recipient and enter a message.';
            $flash_type = 'warning';
        } elseif (mb_strlen($message) > 1600) {
            $flash = 'Keep the message to 1,600 characters or fewer.';
            $flash_type = 'warning';
        } else {
            try {
                $recipient = getSchoolMessageRecipient($pdo, $school_id, $recipientType, (int) $recipientId);
                if (!$recipient || empty($recipient['phone'])) {
                    $flash = 'That recipient was not found for this school or has no phone number.';
                    $flash_type = 'warning';
                } else {
                    $sms = new SMSHelper($pdo, $school_id);
                    $result = $sms->sendSMS($recipient['phone'], $message, $school_id, [
                        'recipient_name' => $recipient['full_name'],
                        'recipient_type' => $recipientType,
                        'message_type' => 'custom'
                    ]);
                    if (!empty($result['success'])) {
                        $flash = 'Message sent to ' . $recipient['full_name'] . '.';
                    } else {
                        $flash = 'The message could not be sent: ' . ($result['error'] ?? 'SMS provider error.');
                        $flash_type = 'danger';
                    }
                }
            } catch (Throwable $e) {
                error_log('School custom message error: ' . $e->getMessage());
                $flash = 'The message could not be sent. Please try again.';
                $flash_type = 'danger';
            }
        }
    }
}

$recipientsByType = ['parent' => [], 'teacher' => [], 'employee' => []];
try {
    $stmt = $pdo->prepare("SELECT id, CONCAT_WS(' ', first_name, last_name) AS full_name, phone FROM parents WHERE school_id = ? AND phone IS NOT NULL AND phone <> '' ORDER BY first_name, last_name");
    $stmt->execute([$school_id]);
    $recipientsByType['parent'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('School message parent list error: ' . $e->getMessage());
}
try {
    $stmt = $pdo->prepare("SELECT id, CONCAT_WS(' ', first_name, last_name) AS full_name, phone FROM teachers WHERE school_id = ? AND phone IS NOT NULL AND phone <> '' AND status <> 'inactive' ORDER BY first_name, last_name");
    $stmt->execute([$school_id]);
    $recipientsByType['teacher'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('School message teacher list error: ' . $e->getMessage());
}
try {
    $stmt = $pdo->prepare("SELECT id, full_name, phone FROM employees WHERE school_id = ? AND status = 'active' AND phone IS NOT NULL AND phone <> '' ORDER BY full_name");
    $stmt->execute([$school_id]);
    $recipientsByType['employee'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    // The employee table is optional on older school databases.
}

$messageHistory = [];
$historyError = false;
try {
    $stmt = $pdo->prepare("SELECT recipient_name, recipient_phone, recipient_type, message, message_type, status, sent_at FROM sms_logs WHERE school_id = ? ORDER BY sent_at DESC LIMIT 200");
    $stmt->execute([$school_id]);
    $messageHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('School message history error: ' . $e->getMessage());
    $historyError = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - <?php echo htmlspecialchars($school_name, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        body { margin: 0; background: #f8fafd; color: #202124; font-family: Roboto, Arial, sans-serif; font-size: 14px; }
        .main-content { min-height: calc(100vh - 64px); padding: 28px 32px 48px; }
        .messages-wrap { max-width: 1240px; margin: 0 auto; }
        .page-heading { margin-bottom: 22px; }
        .page-heading h1 { margin: 0 0 6px; font-size: 24px; font-weight: 400; }
        .page-heading p { margin: 0; color: #5f6368; }
        .message-card { background: #fff; border: 1px solid #dadce0; border-radius: 12px; padding: 22px; margin-bottom: 20px; }
        .message-card h2 { font-size: 17px; font-weight: 500; margin: 0 0 16px; }
        .form-label { color: #3c4043; font-weight: 500; }
        .form-control, .form-select { border-color: #dadce0; min-height: 42px; }
        .form-control:focus, .form-select:focus { border-color: #1a73e8; box-shadow: 0 0 0 2px rgba(26,115,232,.12); }
        textarea.form-control { min-height: 112px; }
        .btn-send { background: #1a73e8; border-color: #1a73e8; border-radius: 20px; padding: 9px 20px; }
        .btn-send:hover { background: #1765cc; border-color: #1765cc; }
        .message-table-wrap { overflow-x: auto; }
        .message-table { min-width: 800px; margin: 0; }
        .message-table th { background: #f8fafd; color: #5f6368; font-size: 12px; font-weight: 500; white-space: nowrap; }
        .message-table td, .message-table th { border-color: #e8eaed; padding: 12px; vertical-align: top; }
        .message-body { max-width: 460px; white-space: pre-wrap; overflow-wrap: anywhere; }
        .kind-chip { display: inline-block; padding: 3px 9px; background: #f1f3f4; color: #3c4043; border-radius: 12px; font-size: 12px; }
        .status-sent { color: #137333; background: #e6f4ea; }
        .status-failed { color: #b3261e; background: #fce8e6; }
        .empty-state { padding: 30px 12px; text-align: center; color: #5f6368; }
        @media (max-width: 768px) { .main-content { padding: 20px 14px 36px; } .message-card { padding: 16px; } }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/sidebar.php'; ?>
<main class="main-content" id="mainContent">
    <div class="messages-wrap">
        <div class="page-heading">
            <h1>Messages</h1>
            <p>Review sent result and fee notifications, or send a custom SMS.</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo htmlspecialchars($flash_type, ENT_QUOTES, 'UTF-8'); ?>" role="status"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <section class="message-card" aria-labelledby="compose-title">
            <h2 id="compose-title">Compose a message</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="recipient_type">Send to</label>
                        <select class="form-select" id="recipient_type" name="recipient_type" required>
                            <option value="parent">Parent</option>
                            <option value="teacher">Teacher</option>
                            <option value="employee">Employee</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="recipient_id">Recipient</label>
                        <select class="form-select" id="recipient_id" name="recipient_id" required></select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="message">Message</label>
                        <textarea class="form-control" id="message" name="message" maxlength="1600" required placeholder="Write your message"></textarea>
                        <div class="form-text"><span id="message-count">0</span>/1600 characters. SMS charges may apply.</div>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary btn-send" type="submit"><span class="material-symbols-outlined align-middle me-1" style="font-size:18px">send</span>Send SMS</button>
                    </div>
                </div>
            </form>
        </section>

        <section class="message-card" aria-labelledby="history-title">
            <h2 id="history-title">Message history</h2>
            <?php if ($historyError): ?>
                <div class="alert alert-warning mb-0">Message history is unavailable. Check that the SMS log table is installed.</div>
            <?php elseif (!$messageHistory): ?>
                <div class="empty-state">No messages have been recorded yet.</div>
            <?php else: ?>
                <div class="message-table-wrap">
                    <table class="table message-table">
                        <thead><tr><th>Sent</th><th>Recipient</th><th>Type</th><th>Message</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($messageHistory as $row): ?>
                            <?php $typeLabel = ucwords(str_replace('_', ' ', $row['message_type'] ?: 'message')); ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['sent_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars(($row['recipient_name'] ?: $row['recipient_phone'] ?: 'Unknown') . ' · ' . ($row['recipient_type'] ?: 'recipient'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><span class="kind-chip"><?php echo htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td><div class="message-body"><?php echo htmlspecialchars($row['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div></td>
                                <td><span class="kind-chip status-<?php echo htmlspecialchars(strtolower($row['status'] ?? 'unknown'), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(ucfirst($row['status'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
<script>
    const schoolMessageRecipients = <?php echo json_encode($recipientsByType, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const recipientTypeSelect = document.getElementById('recipient_type');
    const recipientSelect = document.getElementById('recipient_id');
    function refreshRecipientOptions() {
        const recipients = schoolMessageRecipients[recipientTypeSelect.value] || [];
        recipientSelect.replaceChildren();
        if (!recipients.length) {
            const empty = document.createElement('option');
            empty.value = '';
            empty.textContent = 'No recipients with phone numbers found';
            recipientSelect.appendChild(empty);
            recipientSelect.disabled = true;
            return;
        }
        recipientSelect.disabled = false;
        recipients.forEach((recipient) => {
            const option = document.createElement('option');
            option.value = recipient.id;
            option.textContent = recipient.full_name + ' · ' + recipient.phone;
            recipientSelect.appendChild(option);
        });
    }
    recipientTypeSelect.addEventListener('change', refreshRecipientOptions);
    refreshRecipientOptions();
    const messageField = document.getElementById('message');
    const messageCount = document.getElementById('message-count');
    messageField.addEventListener('input', () => { messageCount.textContent = messageField.value.length; });
</script>
</body>
</html>
