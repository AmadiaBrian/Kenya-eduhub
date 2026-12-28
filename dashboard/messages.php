<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/security_lite.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$current_page = 'messages';
$stmt = $conn->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) {
    header('Location: ../auth/logout');
    exit;
}
$user_settings = getUserSettings($conn, $userId);
$dark_mode_class = applyUserTheme($user_settings['theme'] ?? 'light');
$loadError = false;
$messages = [];

try {
    // Opening the inbox marks the user's unread messages as read.
    $markRead = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
    $markRead->execute([$userId]);
    $messageStmt = $pdo->prepare('SELECT n.id, n.message, n.type, n.is_read, n.created_at,
                                         r.title AS resource_title, r.subject AS resource_subject,
                                         r.level AS resource_level, r.type AS resource_format,
                                         r.description AS resource_description,
                                         uploader.name AS uploader_name, uploader.role AS uploader_role
                                  FROM notifications n
                                  LEFT JOIN resources r ON r.id = n.resource_id
                                  LEFT JOIN users uploader ON uploader.id = r.user_id
                                  WHERE n.user_id = ?
                                  ORDER BY n.created_at DESC, n.id DESC LIMIT 300');
    $messageStmt->execute([$userId]);
    $messages = $messageStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Could not load dashboard messages: ' . $e->getMessage());
    $loadError = true;
}
$unreadCount = count(array_filter($messages, static fn($message) => empty($message['is_read'])));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Kenya EduHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        :root { --primary-color:#1a73e8; --secondary-color:#5f6368; --bg-color:#f0f4f9; --card-bg:#f0f4f9; --sidebar-width:256px; --header-height:64px; --primary-orange:#ff6b35; --text-color:#202124; --border-color:#dadce0; }
        .dark-mode { --bg-color:#1a1a1a; --card-bg:#1a1a1a; --text-color:#e8eaed; --secondary-color:#bdc1c6; --border-color:#3c4043; }
        * { box-sizing:border-box; }
        body { margin:0; background:var(--bg-color); color:var(--text-color); font:14px 'Google Sans',Roboto,'Segoe UI',sans-serif; }
        .sidebar { position:fixed; top:var(--header-height); left:0; z-index:999; width:var(--sidebar-width); height:calc(100vh - var(--header-height)); overflow-y:auto; transition:transform .25s ease; }
        .sidebar.collapsed { transform:translateX(-256px); }
        .main-content { min-height:calc(100vh - var(--header-height)); margin:var(--header-height) 0 0 var(--sidebar-width); padding:28px 32px 48px; transition:margin-left .25s ease; }
        .main-content.expanded { margin-left:0; }
        .messages-wrap { max-width:1000px; margin:0 auto; }
        .page-heading { display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:22px; }
        .page-heading h1 { margin:0 0 5px; font-size:24px; font-weight:400; }
        .page-heading p { margin:0; color:var(--secondary-color); }
        .message-count { color:var(--secondary-color); font-size:13px; }
        .message-list { overflow:hidden; border:1px solid var(--border-color); border-radius:12px; background:var(--card-bg); }
        .message-row { display:grid; grid-template-columns:42px minmax(0,1fr) auto; gap:14px; align-items:start; padding:18px 20px; border-bottom:1px solid var(--border-color); }
        .message-row:last-child { border-bottom:0; }
        .message-row.unread { background:rgba(26,115,232,.055); }
        .message-icon { display:grid; width:40px; height:40px; place-items:center; border-radius:50%; background:#e8f0fe; color:#1967d2; }
        .message-icon .material-symbols-outlined { font-size:21px; }
        .message-copy { min-width:0; }
        .message-copy strong { display:block; margin:1px 0 5px; font-size:14px; font-weight:600; }
        .message-copy p { margin:0; color:var(--text-color); line-height:1.65; overflow-wrap:anywhere; white-space:pre-wrap; }
        .message-action { display:inline-flex; align-items:center; gap:6px; margin-top:14px; color:#1967d2; font-size:13px; font-weight:600; text-decoration:none; }
        .message-action:hover { color:#174ea6; text-decoration:underline; }
        .message-action .material-symbols-outlined { font-size:18px; }
        .resource-message-label { display:inline-flex; padding:4px 9px; border-radius:12px; background:#e8f0fe; color:#1967d2; font-size:11px; font-weight:600; }
        .resource-message-intro { margin:10px 0 0!important; color:var(--secondary-color)!important; }
        .resource-message-title { margin:9px 0 14px; font-size:18px; font-weight:600; line-height:1.35; }
        .resource-message-meta { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin:0 0 14px; }
        .resource-message-meta span { min-width:0; padding:10px 12px; border:1px solid var(--border-color); border-radius:9px; overflow-wrap:anywhere; }
        .resource-message-meta small { display:block; margin-bottom:4px; color:var(--secondary-color); font-size:11px; }
        .resource-message-description { padding:13px 15px; border-radius:9px; background:rgba(95,99,104,.07); }
        .resource-message-description strong { display:block; margin-bottom:5px; font-size:12px; }
        .resource-message-description p { margin:0; color:var(--secondary-color); white-space:pre-wrap; }
        .resource-message-uploader { margin:12px 0 0; color:var(--secondary-color)!important; font-size:12px; }
        .message-time { color:var(--secondary-color); font-size:12px; white-space:nowrap; }
        .empty-state { padding:48px 20px; color:var(--secondary-color); text-align:center; }
        .empty-state .material-symbols-outlined { display:block; margin-bottom:12px; color:#9aa0a6; font-size:36px; }
        .mark-read { padding:8px 14px; border:1px solid var(--border-color); border-radius:8px; background:var(--card-bg); color:var(--text-color); font-size:13px; }
        .mark-read:hover { background:rgba(60,64,67,.08); }
        @media(max-width:768px) { .sidebar { transform:translateX(-256px); } .sidebar.show { transform:translateX(0); } .main-content,.main-content.expanded { margin-left:0; padding:22px 14px 36px; } .page-heading { align-items:flex-start; } .message-row { grid-template-columns:36px minmax(0,1fr); padding:16px 14px; } .message-icon { width:34px; height:34px; } .message-time { grid-column:2; } .resource-message-meta { grid-template-columns:1fr; gap:7px; } }
    </style>
</head>
<body class="<?php echo htmlspecialchars($dark_mode_class, ENT_QUOTES, 'UTF-8'); ?> dashboard-page">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main-content" id="mainContent">
        <div class="messages-wrap">
            <header class="page-heading">
                <div>
                    <h1>Messages</h1>
                    <p>Updates about new learning resources uploaded to Kenya EduHub.</p>
                </div>
            </header>
            <div class="message-count mb-3"><?php echo $unreadCount; ?> unread · <?php echo count($messages); ?> messages</div>
            <section class="message-list" aria-label="Your messages">
                <?php if ($loadError): ?>
                    <div class="alert alert-warning m-3">Messages are temporarily unavailable. Please try again later.</div>
                <?php elseif (!$messages): ?>
                    <div class="empty-state"><span class="material-symbols-outlined" aria-hidden="true">notifications_none</span>You’re all caught up. New resource updates will appear here.</div>
                <?php else: ?>
                    <?php foreach ($messages as $message): ?>
                        <article class="message-row<?php echo empty($message['is_read']) ? ' unread' : ''; ?>">
                            <span class="message-icon"><span class="material-symbols-outlined" aria-hidden="true">menu_book</span></span>
                            <div class="message-copy">
                                <?php if (($message['type'] ?? '') === 'resource_upload' && !empty($message['resource_title'])): ?>
                                    <span class="resource-message-label">Resource update</span>
                                    <p class="resource-message-intro">A new resource is ready to explore. It has been shared with the Kenya EduHub community.</p>
                                    <h2 class="resource-message-title"><?php echo htmlspecialchars($message['resource_title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                                    <div class="resource-message-meta">
                                        <span><small>Subject</small><?php echo htmlspecialchars($message['resource_subject'] ?: 'Not specified', ENT_QUOTES, 'UTF-8'); ?></span>
                                        <span><small>Education level</small><?php echo htmlspecialchars($message['resource_level'] ?: 'Not specified', ENT_QUOTES, 'UTF-8'); ?></span>
                                        <span><small>Format</small><?php echo htmlspecialchars($message['resource_format'] ?: 'Not specified', ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                    <?php if (trim((string) $message['resource_description']) !== ''): ?>
                                        <div class="resource-message-description"><strong>About this resource</strong><p><?php echo htmlspecialchars($message['resource_description'], ENT_QUOTES, 'UTF-8'); ?></p></div>
                                    <?php endif; ?>
                                    <p class="resource-message-uploader">Uploaded by <?php echo htmlspecialchars($message['uploader_name'] ?: 'Kenya EduHub', ENT_QUOTES, 'UTF-8'); ?><?php echo ($message['uploader_role'] ?? '') === 'admin' ? ' · Admin' : ''; ?></p>
                                    <a class="message-action" href="dashboard?section=resources">Browse resources <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
                                <?php else: ?>
                                    <strong><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $message['type'] ?: 'Message')), ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <p><?php echo htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php endif; ?>
                            </div>
                            <time class="message-time" datetime="<?php echo htmlspecialchars($message['created_at'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(date('M j, Y · g:i A', strtotime($message['created_at'])), ENT_QUOTES, 'UTF-8'); ?></time>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </div>
    </main>
    <?php require __DIR__ . '/../includes/copywrite.php'; ?>
    <?php require __DIR__ . '/includes/scripts.php'; ?>
    <script>
        document.addEventListener('click', function (event) {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.querySelector('.menu-btn');
            if (window.innerWidth <= 768 && sidebar && toggle && !sidebar.contains(event.target) && !toggle.contains(event.target)) {
                sidebar.classList.remove('show');
            }
        });
    </script>
    <?php require __DIR__ . '/includes/footer.php'; ?>
