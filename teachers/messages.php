<?php
$teacher_id = (int) ($_SESSION['teacher_id'] ?? 0);
$school_id = (int) ($_SESSION['school_id'] ?? 0);
$teacher_name = (string) ($_SESSION['teacher_name'] ?? 'Teacher');
$active_page = 'messages';
require_once __DIR__ . '/../sms/sms_config.php';
require_once __DIR__ . '/../sms/SMSHelper.php';
// Use the database clock because sms_logs.sent_at is written with MySQL NOW().
try {
    $seenAtStmt = $pdo->query('SELECT NOW()');
    $teacherMessagesSeenAt = $seenAtStmt ? $seenAtStmt->fetchColumn() : false;
    if ($teacherMessagesSeenAt) {
        $_SESSION['teacher_messages_seen_at'] = (string) $teacherMessagesSeenAt;
    } else {
        $_SESSION['teacher_messages_seen_at'] = date('Y-m-d H:i:s');
    }
} catch (Throwable $e) {
    $_SESSION['teacher_messages_seen_at'] = date('Y-m-d H:i:s');
}
$teacherRecipients = [];
$teacherRecipientsById = [];
$teacherMessageFlash = $_SESSION['teacher_parent_message_flash'] ?? null;
unset($_SESSION['teacher_parent_message_flash']);
$teacherMessageFlashType = 'success';
$composeMessage = '';
$selectedParentId = '';
$teacherMessageCsrf = $_SESSION['teacher_parent_message_csrf'] ?? '';
if ($teacherMessageCsrf === '') {
    $teacherMessageCsrf = bin2hex(random_bytes(32));
    $_SESSION['teacher_parent_message_csrf'] = $teacherMessageCsrf;
}
$teacherRecord = null;
try {
    $stmt = $pdo->prepare('SELECT teacher_type, class_id, stream_id FROM teachers WHERE id = ? AND school_id = ? LIMIT 1');
    $stmt->execute([$teacher_id, $school_id]);
    $teacherRecord = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($teacherRecord && ($teacherRecord['teacher_type'] ?? '') === 'class_teacher' && !empty($teacherRecord['class_id'])) {
        $recipientSql = "SELECT p.id, CONCAT_WS(' ', p.first_name, p.last_name) AS full_name, p.phone, GROUP_CONCAT(DISTINCT CONCAT_WS(' ', s.first_name, s.last_name) ORDER BY s.first_name, s.last_name SEPARATOR ', ') AS child_names
            FROM parents p
            JOIN student_parents sp ON sp.parent_id = p.id
            JOIN students s ON s.id = sp.student_id AND s.school_id = p.school_id
            WHERE p.school_id = ? AND s.status = 'active' AND s.class_id = ? AND p.phone IS NOT NULL AND TRIM(p.phone) <> ''";
        $recipientParams = [$school_id, (int) $teacherRecord['class_id']];
        if (!empty($teacherRecord['stream_id'])) {
            $recipientSql .= ' AND s.stream_id = ?';
            $recipientParams[] = (int) $teacherRecord['stream_id'];
        }
        $recipientSql .= ' GROUP BY p.id, p.first_name, p.last_name, p.phone ORDER BY p.first_name, p.last_name';
        $stmt = $pdo->prepare($recipientSql);
        $stmt->execute($recipientParams);
        $teacherRecipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($teacherRecord && ($teacherRecord['teacher_type'] ?? '') === 'subject_teacher') {
        $stmt = $pdo->prepare("SELECT p.id, CONCAT_WS(' ', p.first_name, p.last_name) AS full_name, p.phone, GROUP_CONCAT(DISTINCT CONCAT_WS(' ', s.first_name, s.last_name) ORDER BY s.first_name, s.last_name SEPARATOR ', ') AS child_names
            FROM parents p
            JOIN student_parents sp ON sp.parent_id = p.id
            JOIN students s ON s.id = sp.student_id AND s.school_id = p.school_id
            WHERE p.school_id = ? AND s.status = 'active' AND p.phone IS NOT NULL AND TRIM(p.phone) <> ''
              AND EXISTS (SELECT 1 FROM teacher_subjects ts WHERE ts.teacher_id = ? AND ts.class_id = s.class_id)
            GROUP BY p.id, p.first_name, p.last_name, p.phone ORDER BY p.first_name, p.last_name");
        $stmt->execute([$school_id, $teacher_id]);
        $teacherRecipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    foreach ($teacherRecipients as $teacherRecipient) {
        $teacherRecipientsById[(int) $teacherRecipient['id']] = $teacherRecipient;
    }
} catch (Throwable $e) {
    error_log('Teacher parent message recipients could not load: ' . $e->getMessage());
    $teacherMessageFlash = 'Parent recipients are temporarily unavailable. Please try again later.';
    $teacherMessageFlashType = 'warning';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['send_parent_message'] ?? '') === '1') {
    $composeMessage = trim((string) ($_POST['parent_message'] ?? ''));
    $selectedParentId = (string) ($_POST['parent_id'] ?? '');
    $postedCsrf = (string) ($_POST['csrf_token'] ?? '');
    $parentId = filter_var($selectedParentId, FILTER_VALIDATE_INT);
    $messageLength = function_exists('mb_strlen') ? mb_strlen($composeMessage) : strlen($composeMessage);
    if ($postedCsrf === '' || !hash_equals($teacherMessageCsrf, $postedCsrf)) {
        $teacherMessageFlash = 'Your session expired. Refresh the page and try again.';
        $teacherMessageFlashType = 'warning';
    } elseif (!defined('SMS_ENABLED') || !SMS_ENABLED) {
        $teacherMessageFlash = 'School SMS sending is currently disabled.';
        $teacherMessageFlashType = 'warning';
    } elseif (!$parentId || !isset($teacherRecipientsById[(int) $parentId])) {
        $teacherMessageFlash = 'Choose a parent linked to a student in your assigned class.';
        $teacherMessageFlashType = 'warning';
    } elseif ($composeMessage === '' || $messageLength > 1600) {
        $teacherMessageFlash = $composeMessage === '' ? 'Write a message before sending.' : 'Keep the message to 1,600 characters or fewer.';
        $teacherMessageFlashType = 'warning';
    } else {
        $recipient = $teacherRecipientsById[(int) $parentId];
        try {
            $sms = new SMSHelper($pdo, $school_id);
            $sendResult = $sms->sendSMS((string) $recipient['phone'], $composeMessage, $school_id, [
                'recipient_name' => (string) $recipient['full_name'],
                'recipient_type' => 'parent',
                'message_type' => 'custom'
            ]);
            if (!empty($sendResult['success'])) {
                $_SESSION['teacher_parent_message_flash'] = 'Message sent to ' . $recipient['full_name'] . '.';
                header('Location: messages');
                exit;
            }
            $teacherMessageFlash = 'The message could not be sent: ' . (string) ($sendResult['error'] ?? 'SMS provider error.');
            $teacherMessageFlashType = 'danger';
        } catch (Throwable $e) {
            error_log('Teacher custom parent SMS failed: ' . $e->getMessage());
            $teacherMessageFlash = 'The message could not be sent. Please try again.';
            $teacherMessageFlashType = 'danger';
        }
    }
}
$teacherMessages = [];
$teacherParentMessages = [];
$teacherParentRecipientByPhone = [];
$teacherMessagesAvailable = false;
$teacherParentMessagesAvailable = true;
$teacherMessagesError = false;
foreach ($teacherRecipients as $teacherRecipient) {
    $recipientPhoneKey = trim((string) ($teacherRecipient['phone'] ?? ''));
    if ($recipientPhoneKey === '') {
        continue;
    }
    if (!isset($teacherParentRecipientByPhone[$recipientPhoneKey])) {
        $teacherParentRecipientByPhone[$recipientPhoneKey] = [
            'name' => (string) ($teacherRecipient['full_name'] ?? 'Parent'),
            'children' => []
        ];
    }
    if (!empty($teacherRecipient['child_names'])) {
        $teacherParentRecipientByPhone[$recipientPhoneKey]['children'][] = (string) $teacherRecipient['child_names'];
    }
}
try {
    $stmt = $pdo->prepare('SELECT phone FROM teachers WHERE id = ? AND school_id = ? LIMIT 1');
    $stmt->execute([$teacher_id, $school_id]);
    $teacherPhone = trim((string) ($stmt->fetchColumn() ?: ''));
    if ($teacherPhone !== '') {
        $stmt = $pdo->prepare("SELECT recipient_name, message, message_type, status, sent_at FROM sms_logs WHERE school_id = ? AND recipient_phone = ? AND recipient_type = 'teacher' ORDER BY sent_at DESC LIMIT 200");
        $stmt->execute([$school_id, $teacherPhone]);
        $teacherMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $teacherMessagesAvailable = true;
    }
    $teacherParentPhones = array_keys($teacherParentRecipientByPhone);
    if ($teacherParentPhones) {
        $phonePlaceholders = implode(',', array_fill(0, count($teacherParentPhones), '?'));
        $stmt = $pdo->prepare("SELECT recipient_name, recipient_phone, message, message_type, status, sent_at FROM sms_logs WHERE school_id = ? AND recipient_type = 'parent' AND recipient_phone IN ($phonePlaceholders) ORDER BY sent_at DESC LIMIT 200");
        $stmt->execute(array_merge([$school_id], $teacherParentPhones));
        $teacherParentMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    error_log('Teacher messages page could not load message log: ' . $e->getMessage());
    $teacherMessagesError = true;
    $teacherParentMessagesAvailable = false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title>Messages - <?php echo htmlspecialchars($teacher_name, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        body.teacher-messages-page { min-height: 100vh; display: flex; flex-direction: column; margin: 0; background: #F0F4F9; color: #202124; font: 14px Roboto, Arial, sans-serif; }
        #mainContent { flex: 1 0 auto; min-height: 0; margin-top: calc(var(--header-height, 64px) + 16px); padding-top: 30px; }
        body.teacher-messages-page .kenya-eduhub-footer-unique-2026 { flex: 0 0 auto; margin-top: 0; }
        .teacher-page-heading { margin: 0 0 6px; font-size: 25px; font-weight: 500; }
        .teacher-page-intro { color: #5f6368; margin: 0 0 22px; }
        .teacher-message-section { margin-top: 26px; }
        .teacher-message-section h2 { margin: 0 0 5px; font-size: 18px; font-weight: 500; }
        .teacher-message-section-intro { margin: 0 0 14px; color: #5f6368; }
        .teacher-message-list { background: transparent; border-top: 1px solid #dadce0; }
        .teacher-message-item { padding: 18px 4px; border-bottom: 1px solid #e1e4e8; }
        .teacher-message-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .teacher-message-sender { display: flex; align-items: center; gap: 10px; font-weight: 600; }
        .teacher-message-icon { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 50%; color: #b64a0b; background: #fce8dc; }
        .teacher-message-date { color: #6b7075; font-size: 12px; white-space: nowrap; }
        .teacher-message-status { display: inline-flex; margin: 8px 0 0 46px; padding: 3px 8px; border-radius: 12px; background: #e6f4ea; color: #137333; font-size: 11px; font-weight: 500; }
        .teacher-message-status.failed { background: #fce8e6; color: #c5221f; }
        .teacher-message-body { margin: 10px 0 0 46px; line-height: 1.6; white-space: pre-wrap; overflow-wrap: anywhere; }
        .teacher-parent-context { margin: 8px 0 0 46px; color: #5f6368; font-size: 12px; }
        .teacher-empty-state { text-align: center; padding: 60px 18px; color: #5f6368; }
        .teacher-empty-state .material-symbols-outlined { font-size: 42px; color: #80868b; }
        .teacher-compose { margin: 0 0 28px; padding: 18px 0 22px; border-bottom: 1px solid #dadce0; }
        .teacher-compose-heading { display: flex; align-items: center; gap: 10px; margin: 0 0 6px; font-size: 18px; font-weight: 500; }
        .teacher-compose-heading .material-symbols-outlined { color: #e87524; }
        .teacher-compose-help { color: #5f6368; margin: 0 0 16px; }
        .teacher-compose .form-label { color: #3c4043; font-weight: 500; }
        .teacher-compose .form-control { background: #F0F4F9; border: 1px solid #c8cdd2; border-radius: 8px; min-height: 44px; }
        .teacher-compose textarea.form-control { min-height: 120px; resize: vertical; }
        .teacher-compose .form-control:focus { border-color: #e87524; box-shadow: 0 0 0 2px rgba(232,117,36,.16); }
        .teacher-compose-submit { min-height: 42px; padding: 9px 18px; border: 0; border-radius: 22px; color: #fff; background: #e87524; font-weight: 500; }
        .teacher-compose-submit:hover { color: #fff; background: #cf6218; }
        .teacher-compose-meta { display: flex; justify-content: space-between; gap: 12px; margin-top: 6px; color: #5f6368; font-size: 12px; }
        @media (max-width: 768px) { #mainContent { padding: 22px 16px 24px; } .teacher-message-date { white-space: normal; text-align: right; } }
    </style>
</head>
<body class="teacher-messages-page">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main-content" id="mainContent">
        <h1 class="teacher-page-heading">Messages</h1>
        <p class="teacher-page-intro">Read school updates and contact a parent about their child.</p>
        <?php if ($teacherMessageFlash): ?>
            <div class="alert alert-<?php echo htmlspecialchars($teacherMessageFlashType, ENT_QUOTES, 'UTF-8'); ?>" role="status"><?php echo htmlspecialchars((string) $teacherMessageFlash, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <section class="teacher-compose" aria-labelledby="teacherComposeHeading">
            <h2 class="teacher-compose-heading" id="teacherComposeHeading"><span class="material-symbols-outlined" aria-hidden="true">edit_square</span>Message a parent</h2>
            <p class="teacher-compose-help">Choose a parent linked to a student in your assigned class. Messages use the school’s active SMS provider and are recorded in the school message log.</p>
            <form method="post" action="messages">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($teacherMessageCsrf, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="send_parent_message" value="1">
                <div class="row g-3">
                    <div class="col-12 col-lg-5">
                        <label class="form-label" for="teacherParentRecipient">Parent</label>
                        <select class="form-control" id="teacherParentRecipient" name="parent_id" required <?php echo empty($teacherRecipients) ? 'disabled' : ''; ?>>
                            <option value=""><?php echo empty($teacherRecipients) ? 'No assigned parents with phone numbers found' : 'Select a parent'; ?></option>
                            <?php foreach ($teacherRecipients as $teacherRecipient): ?>
                                <option value="<?php echo (int) $teacherRecipient['id']; ?>" <?php echo $selectedParentId === (string) $teacherRecipient['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($teacherRecipient['full_name'] . ' — ' . ($teacherRecipient['child_names'] ?: 'Linked student') . ' (' . $teacherRecipient['phone'] . ')', ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="teacherParentMessage">Message</label>
                        <textarea class="form-control" id="teacherParentMessage" name="parent_message" maxlength="1600" required placeholder="Write a clear message about the student or school concern"><?php echo htmlspecialchars($composeMessage, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        <div class="teacher-compose-meta"><span>SMS charges may apply.</span><span><span id="teacherParentMessageCount"><?php echo function_exists('mb_strlen') ? mb_strlen($composeMessage) : strlen($composeMessage); ?></span>/1600 characters</span></div>
                    </div>
                    <div class="col-12"><button class="teacher-compose-submit" type="submit" <?php echo empty($teacherRecipients) ? 'disabled' : ''; ?>><span class="material-symbols-outlined align-middle me-1" aria-hidden="true">send</span>Send message</button></div>
                </div>
            </form>
        </section>
        <section class="teacher-message-section" aria-labelledby="teacherClassMessagesHeading">
            <h2 id="teacherClassMessagesHeading">Messages sent to parents of your students</h2>
            <p class="teacher-message-section-intro">School messages sent to parents linked to active students in your assigned class or subject classes.</p>
            <?php if ($teacherMessagesError): ?>
                <div class="alert alert-warning" role="status">Parent message history is temporarily unavailable. Please try again later.</div>
            <?php elseif (!$teacherParentRecipientByPhone): ?>
                <div class="teacher-empty-state"><span class="material-symbols-outlined">groups</span><p class="mt-2 mb-0">No parent recipients with phone numbers were found for your assigned students.</p></div>
            <?php elseif (!$teacherParentMessages): ?>
                <div class="teacher-empty-state"><span class="material-symbols-outlined">forum</span><p class="mt-2 mb-0">No messages have been sent to parents of your assigned students yet.</p></div>
            <?php else: ?>
                <div class="teacher-message-list" aria-label="Messages sent to parents of your students">
                    <?php foreach ($teacherParentMessages as $teacherParentMessage): ?>
                        <?php
                            $parentPhone = trim((string) ($teacherParentMessage['recipient_phone'] ?? ''));
                            $parentContext = $teacherParentRecipientByPhone[$parentPhone] ?? [];
                            $parentChildNames = array_values(array_unique($parentContext['children'] ?? []));
                        ?>
                        <article class="teacher-message-item">
                            <div class="teacher-message-top">
                                <div class="teacher-message-sender"><span class="teacher-message-icon"><span class="material-symbols-outlined">family_restroom</span></span><?php echo htmlspecialchars(trim((string) ($teacherParentMessage['recipient_name'] ?? '')) ?: (string) ($parentContext['name'] ?? 'Parent'), ENT_QUOTES, 'UTF-8'); ?></div>
                                <time class="teacher-message-date" datetime="<?php echo htmlspecialchars((string) ($teacherParentMessage['sent_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo !empty($teacherParentMessage['sent_at']) ? htmlspecialchars(date('M j, Y · g:i a', strtotime($teacherParentMessage['sent_at'])), ENT_QUOTES, 'UTF-8') : ''; ?></time>
                            </div>
                            <?php if ($parentChildNames): ?><div class="teacher-parent-context">Linked student(s): <?php echo htmlspecialchars(implode(', ', $parentChildNames), ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                            <div class="teacher-message-body"><?php echo htmlspecialchars((string) ($teacherParentMessage['message'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php $parentMessageStatus = strtolower((string) ($teacherParentMessage['status'] ?? 'unknown')); ?><span class="teacher-message-status<?php echo $parentMessageStatus === 'failed' ? ' failed' : ''; ?>">SMS <?php echo htmlspecialchars(ucfirst($parentMessageStatus), ENT_QUOTES, 'UTF-8'); ?></span>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <section class="teacher-message-section" aria-labelledby="teacherDirectMessagesHeading">
            <h2 id="teacherDirectMessagesHeading">Messages sent to you</h2>
            <p class="teacher-message-section-intro">School messages addressed directly to your teacher account.</p>
        <?php if ($teacherMessagesError): ?>
            <div class="alert alert-warning" role="status">Messages are temporarily unavailable. Please try again later.</div>
        <?php elseif (!$teacherMessagesAvailable): ?>
            <div class="teacher-empty-state"><span class="material-symbols-outlined">mark_email_unread</span><p class="mt-2 mb-0">Your teacher profile does not have a phone number for message delivery yet. Contact your school administrator to update it.</p></div>
        <?php elseif (!$teacherMessages): ?>
            <div class="teacher-empty-state"><span class="material-symbols-outlined">notifications_none</span><p class="mt-2 mb-0">No school messages have been sent directly to your teacher account yet.</p></div>
        <?php else: ?>
            <section class="teacher-message-list" aria-label="Messages from your school">
                <?php foreach ($teacherMessages as $teacherMessage): ?>
                    <article class="teacher-message-item">
                        <div class="teacher-message-top">
                            <div class="teacher-message-sender"><span class="teacher-message-icon"><span class="material-symbols-outlined">school</span></span><?php echo htmlspecialchars(trim((string) ($teacherMessage['recipient_name'] ?? '')) ?: 'School update', ENT_QUOTES, 'UTF-8'); ?></div>
                            <time class="teacher-message-date" datetime="<?php echo htmlspecialchars((string) ($teacherMessage['sent_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo !empty($teacherMessage['sent_at']) ? htmlspecialchars(date('M j, Y · g:i a', strtotime($teacherMessage['sent_at'])), ENT_QUOTES, 'UTF-8') : ''; ?></time>
                        </div>
                        <div class="teacher-message-body"><?php echo htmlspecialchars((string) ($teacherMessage['message'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php $directMessageStatus = strtolower((string) ($teacherMessage['status'] ?? 'unknown')); ?><span class="teacher-message-status<?php echo $directMessageStatus === 'failed' ? ' failed' : ''; ?>">SMS <?php echo htmlspecialchars(ucfirst($directMessageStatus), ENT_QUOTES, 'UTF-8'); ?></span>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
        </section>
    </main>
    <?php require __DIR__ . '/../includes/copywrite.php'; ?>
    <style id="teacher-messages-mobile-footer">
        @media (max-width: 768px) {
            body.teacher-messages-page > .kenya-eduhub-footer-unique-2026 {
                position: static !important;
                inset: auto !important;
                align-self: stretch;
                width: 100% !important;
                max-width: 100% !important;
                margin: 16px 0 0 !important;
                padding: 16px 12px !important;
                box-sizing: border-box !important;
                transform: none !important;
            }

            body.teacher-messages-page .kenya-eduhub-footer-text-unique-2026 {
                display: flex !important;
                flex-direction: row !important;
                flex-wrap: wrap !important;
                justify-content: center !important;
                align-items: center !important;
                gap: 4px !important;
                text-align: center;
            }
        }
    </style>
    <script>
        const teacherParentMessageField = document.getElementById('teacherParentMessage');
        const teacherParentMessageCount = document.getElementById('teacherParentMessageCount');
        if (teacherParentMessageField && teacherParentMessageCount) {
            teacherParentMessageField.addEventListener('input', () => { teacherParentMessageCount.textContent = teacherParentMessageField.value.length; });
        }
    </script>
</body>
</html>
