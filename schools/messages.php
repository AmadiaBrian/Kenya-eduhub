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

$messageThreads = [];
foreach ($messageHistory as $historyRow) {
    $threadType = strtolower(trim((string) ($historyRow['recipient_type'] ?? 'recipient')));
    $threadPhone = trim((string) ($historyRow['recipient_phone'] ?? ''));
    $threadKey = $threadType . '|' . preg_replace('/\D+/', '', $threadPhone);
    if (!isset($messageThreads[$threadKey])) {
        $messageThreads[$threadKey] = [
            'type' => $threadType,
            'phone' => $threadPhone,
            'name' => trim((string) ($historyRow['recipient_name'] ?? '')) ?: ($threadPhone ?: 'Unknown recipient'),
            'latest' => $historyRow,
            'messages' => []
        ];
    }
    $messageThreads[$threadKey]['messages'][] = $historyRow;
}

$requestedThreadType = strtolower(trim((string) ($_GET['conversation_type'] ?? '')));
$requestedThreadPhone = trim((string) ($_GET['conversation_phone'] ?? ''));
$requestedThreadKey = $requestedThreadType . '|' . preg_replace('/\D+/', '', $requestedThreadPhone);
$selectedThreadKey = isset($messageThreads[$requestedThreadKey]) ? $requestedThreadKey : (array_key_first($messageThreads) ?? null);
$selectedThread = $selectedThreadKey !== null ? $messageThreads[$selectedThreadKey] : null;
$hasRequestedConversation = isset($_GET['conversation_type'], $_GET['conversation_phone']);
if ($selectedThread && $hasRequestedConversation) {
    try {
        $stmt = $pdo->prepare("SELECT recipient_name, recipient_phone, recipient_type, message, message_type, status, sent_at FROM sms_logs WHERE school_id = ? AND recipient_type = ? AND recipient_phone = ? ORDER BY sent_at DESC");
        $stmt->execute([$school_id, $selectedThread['type'], $selectedThread['phone']]);
        $selectedThread['messages'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('School conversation detail error: ' . $e->getMessage());
    }
}
$showNewMessage = isset($_GET['new']) && $_GET['new'] === '1';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $flash_type === 'success' && $flash !== null) {
    $showNewMessage = false;
}
$showConversationListOnly = ($_GET['view'] ?? '') === 'list' || (!$hasRequestedConversation && !$showNewMessage);
$messagesRouteBase = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/schools/index.php')), '/') . '/index.php?route=messages';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Messages - <?php echo htmlspecialchars($school_name, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        :root { --form-field-bg: #f8fafd; }
        body { margin: 0; background: #f8fafd; color: #202124; font-family: Roboto, Arial, sans-serif; font-size: 14px; }
        #mainContent { margin-top: calc(var(--header-height, 64px) + 12px); padding: 28px 32px 24px; }
        #mainContent .form-control, #mainContent .form-select,
        #mainContent input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        #mainContent select, #mainContent textarea {
            background-color: #f8fafd !important;
        }
        .messages-wrap { max-width: 1240px; margin: 0 auto; }
        .page-heading { margin-bottom: 22px; }
        .page-heading h1 { margin: 0 0 6px; font-size: 24px; font-weight: 400; }
        .page-heading p { margin: 0; color: #5f6368; }
        #mainContent .message-card { background: #f8fafd !important; border: 1px solid #e1e7ef; border-radius: 12px; box-shadow: none; padding: 20px; margin-bottom: 32px; }
        .message-card h2 { font-size: 17px; font-weight: 500; margin: 0 0 16px; }
        .form-label { color: #3c4043; font-weight: 500; }
        .form-control, .form-select { background-color: #f8fafd; border-color: #dadce0; min-height: 42px; }
        .form-control:focus, .form-select:focus { border-color: #1a73e8; box-shadow: 0 0 0 2px rgba(26,115,232,.12); }
        textarea.form-control { min-height: 112px; }
        #mainContent .btn-send { background: #ff6b35 !important; border-color: #ff6b35 !important; border-radius: 20px; padding: 9px 20px; color: #fff !important; }
        #mainContent .btn-send:hover { background: #e85d2a !important; border-color: #e85d2a !important; }
        .inbox-heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 16px; }
        .inbox-heading h1 { margin: 0; font-size: 24px; font-weight: 400; }
        .new-message-link { display: inline-flex; align-items: center; gap: 8px; background: #ff6b35; border: 1px solid #ff6b35; border-radius: 22px; color: #fff; font-weight: 500; padding: 9px 18px; text-decoration: none; }
        .new-message-link:hover { background: #e85d2a; border-color: #e85d2a; color: #fff; }
        .messages-inbox { display: grid; grid-template-columns: minmax(260px, 340px) minmax(0, 1fr); min-height: 540px; border: 1px solid #e1e7ef; border-radius: 14px; overflow: hidden; background: #F0F4F9; }
        .messages-list { border-right: 1px solid #e1e7ef; min-width: 0; }
        .messages-list-title { padding: 18px 18px 12px; color: #5f6368; font-size: 13px; font-weight: 600; }
        .conversation-link { display: flex; gap: 12px; padding: 14px 16px; border-top: 1px solid #e8eaed; color: #202124; text-decoration: none; }
        .conversation-link:hover { background: rgba(60,64,67,.05); color: #202124; }
        .conversation-link.active { background: #fce9e1; }
        .conversation-avatar { flex: 0 0 42px; height: 42px; border-radius: 50%; display: grid; place-items: center; background: #ff6b35; color: #fff; font-size: 17px; font-weight: 500; }
        .conversation-summary { min-width: 0; flex: 1; }
        .conversation-first-line { display: flex; justify-content: space-between; gap: 10px; align-items: baseline; }
        .conversation-name { font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .conversation-time { flex: 0 0 auto; color: #70757a; font-size: 11px; }
        .conversation-preview { color: #5f6368; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 4px; }
        .conversation-panel { min-width: 0; display: flex; flex-direction: column; }
        .conversation-topbar { display: flex; align-items: center; gap: 12px; padding: 15px 18px; border-bottom: 1px solid #e1e7ef; }
        .conversation-topbar h2 { margin: 0; font-size: 16px; font-weight: 500; }
        .conversation-subtitle { color: #5f6368; font-size: 12px; margin-top: 3px; }
        .conversation-back { display: none; color: #5f6368; text-decoration: none; }
        .conversation-feed { display: flex; flex-direction: column; gap: 14px; padding: 20px; overflow-y: auto; flex: 1; max-height: 560px; }
        .message-line { display: flex; justify-content: flex-end; }
        .message-bubble { max-width: min(76%, 620px); padding: 11px 14px; border-radius: 18px 18px 4px 18px; background: #fce9e1; overflow-wrap: anywhere; white-space: pre-wrap; }
        .message-meta { display: flex; align-items: center; justify-content: flex-end; gap: 8px; margin-top: 6px; color: #5f6368; font-size: 11px; }
        .message-status.failed { color: #b3261e; font-weight: 600; }
        .empty-state { padding: 30px 12px; text-align: center; color: #5f6368; }
        .compose-card { padding: 20px; }
        .compose-card h2 { font-size: 17px; font-weight: 500; margin: 0 0 16px; }
        @media (max-width: 768px) {
            #mainContent { margin-top: calc(var(--header-height, 64px) + 12px); padding: 20px 14px 24px; }
            .messages-inbox { grid-template-columns: minmax(0, 1fr); min-height: 0; }
            .messages-list { border-right: 0; }
            .messages-inbox.has-conversation .messages-list,
            .messages-inbox.is-compose .messages-list,
            .messages-inbox.list-only .conversation-panel { display: none; }
            .conversation-back { display: inline-flex; align-items: center; }
            .conversation-feed { max-height: calc(100vh - 280px); min-height: 320px; padding: 16px 12px; }
            .message-bubble { max-width: 88%; }
        }
    </style>
</head>
<body class="dashboard-page">
<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/sidebar.php'; ?>
<main class="main-content" id="mainContent">
    <div class="messages-wrap">
        <div class="inbox-heading">
            <div><h1>Messages</h1><p class="text-muted mb-0">Your school SMS conversations</p></div>
            <a class="new-message-link" href="<?php echo htmlspecialchars($messagesRouteBase . '&new=1', ENT_QUOTES, 'UTF-8'); ?>"><span class="material-symbols-outlined" aria-hidden="true">edit_square</span>New</a>
        </div>
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo htmlspecialchars($flash_type, ENT_QUOTES, 'UTF-8'); ?>" role="status"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <div class="messages-inbox<?php echo $selectedThread && !$showNewMessage && !$showConversationListOnly ? ' has-conversation' : ''; ?><?php echo $showNewMessage ? ' is-compose' : ''; ?><?php echo $showConversationListOnly ? ' list-only' : ''; ?>">
            <aside class="messages-list" aria-label="Conversations">
                <div class="messages-list-title">Conversations</div>
                <?php if ($historyError): ?>
                    <div class="empty-state">Message history is unavailable. Check that the SMS log table is installed.</div>
                <?php elseif (!$messageThreads): ?>
                    <div class="empty-state">No conversations yet. Select New to send a message.</div>
                <?php else: ?>
                    <?php foreach ($messageThreads as $threadKey => $thread): ?>
                        <?php
                            $threadUrl = $messagesRouteBase . '&conversation_type=' . rawurlencode($thread['type']) . '&conversation_phone=' . rawurlencode($thread['phone']);
                            $threadLatest = $thread['latest'];
                        ?>
                        <a class="conversation-link<?php echo $selectedThreadKey === $threadKey && !$showNewMessage ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($threadUrl, ENT_QUOTES, 'UTF-8'); ?>">
                            <span class="conversation-avatar" aria-hidden="true"><?php echo htmlspecialchars(strtoupper(substr($thread['name'], 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="conversation-summary">
                                <span class="conversation-first-line"><span class="conversation-name"><?php echo htmlspecialchars($thread['name'], ENT_QUOTES, 'UTF-8'); ?></span><time class="conversation-time"><?php echo htmlspecialchars($threadLatest['sent_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></time></span>
                                <span class="conversation-preview"><?php echo htmlspecialchars($threadLatest['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="small text-muted"><?php echo htmlspecialchars(ucfirst($thread['type'] ?: 'recipient'), ENT_QUOTES, 'UTF-8'); ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </aside>
            <section class="conversation-panel" aria-label="Selected conversation">
                <?php if ($showNewMessage): ?>
                    <div class="conversation-topbar">
                        <a class="conversation-back" href="<?php echo htmlspecialchars($messagesRouteBase . '&view=list', ENT_QUOTES, 'UTF-8'); ?>" aria-label="Back to conversations"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span></a>
                        <div><h2>New message</h2><div class="conversation-subtitle">Choose a parent, teacher, or employee</div></div>
                    </div>
                    <div class="compose-card">
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label" for="recipient_type">Send to</label><select class="form-select" id="recipient_type" name="recipient_type" required><option value="parent">Parent</option><option value="teacher">Teacher</option><option value="employee">Employee</option></select></div>
                                <div class="col-md-8"><label class="form-label" for="recipient_id">Recipient</label><select class="form-select" id="recipient_id" name="recipient_id" required></select></div>
                                <div class="col-12"><label class="form-label" for="message">Message</label><textarea class="form-control" id="message" name="message" maxlength="1600" required placeholder="Write your message"></textarea><div class="form-text"><span id="message-count">0</span>/1600 characters. SMS charges may apply.</div></div>
                                <div class="col-12"><button class="btn btn-primary btn-send" type="submit"><span class="material-symbols-outlined align-middle me-1" style="font-size:18px">send</span>Send SMS</button></div>
                            </div>
                        </form>
                    </div>
                <?php elseif ($selectedThread): ?>
                    <div class="conversation-topbar">
                        <a class="conversation-back" href="<?php echo htmlspecialchars($messagesRouteBase . '&view=list', ENT_QUOTES, 'UTF-8'); ?>" aria-label="Back to conversations"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span></a>
                        <span class="conversation-avatar" aria-hidden="true"><?php echo htmlspecialchars(strtoupper(substr($selectedThread['name'], 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
                        <div><h2><?php echo htmlspecialchars($selectedThread['name'], ENT_QUOTES, 'UTF-8'); ?></h2><div class="conversation-subtitle"><?php echo htmlspecialchars(ucfirst($selectedThread['type']), ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($selectedThread['phone'], ENT_QUOTES, 'UTF-8'); ?></div></div>
                    </div>
                    <div class="conversation-feed" aria-live="polite">
                        <?php foreach (array_reverse($selectedThread['messages']) as $conversationMessage): ?>
                            <?php $messageStatus = strtolower((string) ($conversationMessage['status'] ?? 'unknown')); ?>
                            <div class="message-line"><article class="message-bubble"><div><?php echo htmlspecialchars($conversationMessage['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div><div class="message-meta"><time><?php echo htmlspecialchars($conversationMessage['sent_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></time><span class="message-status<?php echo $messageStatus === 'failed' ? ' failed' : ''; ?>"><?php echo htmlspecialchars(ucfirst($messageStatus), ENT_QUOTES, 'UTF-8'); ?></span></div></article></div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">Choose a conversation to read its messages, or select New to start one.</div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
<script>
    const schoolMessageRecipients = <?php echo json_encode($recipientsByType, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const recipientTypeSelect = document.getElementById('recipient_type');
    const recipientSelect = document.getElementById('recipient_id');
    if (recipientTypeSelect && recipientSelect) {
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
    }
    const messageField = document.getElementById('message');
    const messageCount = document.getElementById('message-count');
    if (messageField && messageCount) messageField.addEventListener('input', () => { messageCount.textContent = messageField.value.length; });
</script>
</body>
</html>
