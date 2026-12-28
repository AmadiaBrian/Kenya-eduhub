<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';

$active_page = 'messages';
$_SESSION['admin_sms_alerts_seen_at'] = date('Y-m-d H:i:s');
$admin_header_base = '/admin';
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$adminPathPosition = strpos($requestPath, '/admin/');
if ($adminPathPosition !== false) {
    $admin_header_base = substr($requestPath, 0, $adminPathPosition + 6);
}
$messageRows = [];
$historyError = false;

try {
    $stmt = $conn->prepare("SELECT sl.id, sl.school_id, COALESCE(s.school_name, CONCAT('School #', sl.school_id)) AS school_name, sl.recipient_name, sl.recipient_phone, sl.recipient_type, sl.message, sl.message_type, sl.provider, sl.status, sl.message_id, sl.sent_at FROM sms_logs sl LEFT JOIN schools s ON s.id = sl.school_id ORDER BY sl.sent_at DESC LIMIT 300");
    if (!$stmt) {
        throw new RuntimeException('Could not prepare SMS history query.');
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $messageRows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Throwable $e) {
    error_log('Admin SMS history error: ' . $e->getMessage());
    $historyError = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        body { margin: 0; background: #f8fafd; color: #202124; font-family: Roboto, Arial, sans-serif; font-size: 14px; }
        .main-content { min-height: calc(100vh - 64px); margin-left: 256px; margin-top: 64px; padding: 28px 32px 48px; transition: margin-left .3s ease; }
        .main-content.expanded { margin-left: 0; }
        .messages-wrap { max-width: 1280px; margin: 0 auto; }
        .page-heading { margin-bottom: 22px; }
        .page-heading h1 { margin: 0 0 6px; font-size: 24px; font-weight: 400; }
        .page-heading p { margin: 0; color: #5f6368; }
        .messages-card { background: #fff; border: 1px solid #dadce0; border-radius: 12px; overflow: hidden; }
        .messages-table-wrap { overflow-x: auto; }
        .messages-table { min-width: 980px; margin: 0; }
        .messages-table th { background: #f8fafd; color: #5f6368; font-size: 12px; font-weight: 500; white-space: nowrap; }
        .messages-table td, .messages-table th { padding: 12px; border-color: #e8eaed; vertical-align: top; }
        .message-body { max-width: 440px; white-space: pre-wrap; overflow-wrap: anywhere; }
        .chip { display: inline-block; padding: 3px 9px; border-radius: 12px; background: #f1f3f4; color: #3c4043; font-size: 12px; }
        .chip-failed { background: #fce8e6; color: #b3261e; }
        .chip-sent { background: #e6f4ea; color: #137333; }
        .empty-state { padding: 38px 20px; text-align: center; color: #5f6368; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding: 20px 14px 36px; } }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/sidebar.php'; ?>
<main class="main-content" id="mainContent">
    <div class="messages-wrap">
        <header class="page-heading">
            <h1>Messages</h1>
            <p>Recent SMS activity across schools, including provider status.</p>
        </header>
        <section class="messages-card" aria-label="SMS message history">
            <?php if ($historyError): ?>
                <div class="alert alert-warning m-3">SMS history is unavailable. Check that the SMS log table is installed.</div>
            <?php elseif (!$messageRows): ?>
                <div class="empty-state">No SMS messages have been recorded yet.</div>
            <?php else: ?>
                <div class="messages-table-wrap">
                    <table class="table messages-table">
                        <thead><tr><th>Date</th><th>School</th><th>Recipient</th><th>Type</th><th>Provider</th><th>Message</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($messageRows as $message): ?>
                            <?php $status = strtolower((string) ($message['status'] ?? 'unknown')); ?>
                            <tr>
                                <td><?php echo htmlspecialchars($message['sent_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($message['school_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars(($message['recipient_name'] ?: $message['recipient_phone'] ?: 'Unknown') . ' · ' . ($message['recipient_type'] ?: 'recipient'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $message['message_type'] ?: 'message')), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($message['provider'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><div class="message-body"><?php echo htmlspecialchars($message['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div></td>
                                <td><span class="chip<?php echo $status === 'failed' ? ' chip-failed' : ($status === 'sent' ? ' chip-sent' : ''); ?>"><?php echo htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8'); ?></span></td>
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
