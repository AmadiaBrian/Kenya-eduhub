<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';

if (empty($_SESSION['parent_id'])) {
    header('Location: login');
    exit;
}

$parent_id = (int) $_SESSION['parent_id'];
$parent_name = $_SESSION['parent_name'] ?? 'Parent';
$parent_message_count = 0;
$active_page = 'messages';
$_SESSION['parent_messages_seen_at'] = date('Y-m-d H:i:s');
$children = [];
$messages = [];
$load_error = false;

try {
    $stmt = $pdo->prepare("SELECT p.school_id, p.phone FROM parents p WHERE p.id = ? LIMIT 1");
    $stmt->execute([$parent_id]);
    $parent = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($parent) {
        $stmt = $pdo->prepare("SELECT s.id, s.first_name, s.last_name, s.admission_number FROM students s JOIN student_parents sp ON sp.student_id = s.id WHERE sp.parent_id = ? AND s.school_id = ? AND s.status = 'active' ORDER BY s.first_name, s.last_name");
        $stmt->execute([$parent_id, $parent['school_id']]);
        $children = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($parent['phone']) && $children) {
            $stmt = $pdo->prepare("SELECT recipient_name, recipient_phone, recipient_type, message, message_type, status, sent_at FROM sms_logs WHERE school_id = ? AND recipient_phone = ? AND recipient_type = 'parent' ORDER BY sent_at DESC LIMIT 300");
            $stmt->execute([(int) $parent['school_id'], $parent['phone']]);
            $loggedMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($loggedMessages as $loggedMessage) {
                $body = (string) ($loggedMessage['message'] ?? '');
                foreach ($children as $child) {
                    $childName = trim(($child['first_name'] ?? '') . ' ' . ($child['last_name'] ?? ''));
                    $admissionNumber = trim((string) ($child['admission_number'] ?? ''));
                    $matchesChild = ($admissionNumber !== '' && stripos($body, $admissionNumber) !== false)
                        || ($childName !== '' && stripos($body, $childName) !== false);
                    if ($matchesChild) {
                        $loggedMessage['child_name'] = $childName;
                        $loggedMessage['admission_number'] = $admissionNumber;
                        $messages[] = $loggedMessage;
                        break;
                    }
                }
            }
        }
    }
} catch (Throwable $e) {
    error_log('Parent message history error: ' . $e->getMessage());
    $load_error = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Messages - <?php echo htmlspecialchars($parent_name, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { margin: 0; background: #F0F4F9; color: #202124; font-family: Roboto, Arial, sans-serif; font-size: 14px; }
        .main-content { margin-left: 256px; margin-top: calc(var(--header-height, 64px) + 12px); padding: 28px 32px 24px; transition: margin-left .3s ease; }
        .main-content.expanded { margin-left: 0; }
        .messages-wrap { max-width: 1100px; margin: 0 auto; }
        .page-heading { margin-bottom: 22px; }
        .page-heading h1 { margin: 0 0 6px; font-size: 24px; font-weight: 400; }
        .page-heading p { margin: 0; color: #5f6368; }
        .messages-card { background: #F0F4F9; border: 1px solid #e1e7ef; border-radius: 12px; overflow: hidden; }
        .messages-table-wrap { overflow-x: auto; }
        .messages-table,
        .messages-table > :not(caption) > * > * { background-color: #F0F4F9 !important; }
        .messages-table { min-width: 720px; margin: 0; }
        .messages-table th { background: #F0F4F9 !important; color: #5f6368; font-size: 12px; font-weight: 500; white-space: nowrap; }
        .messages-table td, .messages-table th { padding: 13px 14px; border-color: #e8eaed; vertical-align: top; }
        .message-content { max-width: 480px; white-space: pre-wrap; overflow-wrap: anywhere; }
        .message-type { display: inline-block; padding: 3px 9px; border-radius: 12px; background: #f1f3f4; color: #3c4043; }
        .status { display: inline-block; padding: 3px 9px; border-radius: 12px; background: #e6f4ea; color: #137333; }
        .status-failed { background: #fce8e6; color: #b3261e; }
        .empty-state { padding: 38px 20px; color: #5f6368; text-align: center; }
        @media (max-width: 768px) { .main-content { margin-left: 0; margin-top: calc(var(--header-height, 64px) + 12px); padding: 20px 14px 24px; } }
    </style>
</head>
<body class="dashboard-page">
<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/sidebar.php'; ?>
<main class="main-content" id="mainContent">
    <div class="messages-wrap">
        <header class="page-heading">
            <h1>Messages about your children</h1>
            <p>School messages that mention a child linked to your parent account.</p>
        </header>
        <section class="messages-card" aria-label="Messages about your children">
            <?php if ($load_error): ?>
                <div class="alert alert-warning m-3">Messages are temporarily unavailable. Please try again later.</div>
            <?php elseif (!$messages): ?>
                <div class="empty-state">There are no child related messages to show yet.</div>
            <?php else: ?>
                <div class="messages-table-wrap">
                    <table class="table messages-table">
                        <thead><tr><th>Date</th><th>Child</th><th>Type</th><th>Message</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($messages as $message): ?>
                            <?php $typeLabel = ucwords(str_replace('_', ' ', $message['message_type'] ?: 'message')); ?>
                            <tr>
                                <td><?php echo htmlspecialchars($message['sent_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($message['child_name'] . ($message['admission_number'] !== '' ? ' · ' . $message['admission_number'] : ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><span class="message-type"><?php echo htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td><div class="message-content"><?php echo htmlspecialchars($message['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div></td>
                                <td><span class="status<?php echo strtolower($message['status'] ?? '') === 'failed' ? ' status-failed' : ''; ?>"><?php echo htmlspecialchars(ucfirst($message['status'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8'); ?></span></td>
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
</body>
</html>
