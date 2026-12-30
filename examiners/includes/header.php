<?php
$examinerUnreadMessages = 0;
try {
    $examinerUnreadStmt = $pdo->prepare("SELECT COUNT(*) FROM sms_logs sl
        LEFT JOIN examiner_message_read_state rs ON rs.examiner_id = ?
        WHERE sl.school_id = ?
          AND sl.id > COALESCE(rs.last_seen_sms_log_id, 0)
          AND LOWER(COALESCE(sl.message_type, '')) <> 'custom'
          AND LOWER(COALESCE(sl.message_type, '')) NOT REGEXP 'fee|payment|invoice|payroll|balance|financial|salary'
          AND LOWER(COALESCE(sl.message, '')) NOT REGEXP 'fee|fees|balance|invoice|payment|paid|payroll|salary|financial|mpesa|m-pesa'");
    $examinerUnreadStmt->execute([
        (int) ($_SESSION['examiner_id'] ?? 0),
        (int) ($_SESSION['examiner_school_id'] ?? 0),
    ]);
    $examinerUnreadMessages = (int) $examinerUnreadStmt->fetchColumn();
} catch (Throwable $e) {
    // The examiner shell should remain available before the read-state migration is applied.
    error_log('Could not load examiner unread message count: ' . $e->getMessage());
}
?>
<header class="header">
    <div class="header-left">
        <button class="menu-btn" type="button" aria-label="Toggle navigation" onclick="toggleSidebar()">
            <span class="stair-hamburger" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
            </span>
        </button>
        <div class="logo">
            <?php require dirname(__DIR__, 2) . '/includes/logo.php'; ?>
        </div>
    </div>
    <div class="header-right">
        <a class="header-action" href="settings" aria-label="Settings" title="Settings"><i class="fas fa-gear" aria-hidden="true"></i></a>
        <a class="header-action" href="help" aria-label="Support" title="Support"><i class="fas fa-circle-question" aria-hidden="true"></i></a>
        <a class="header-action examiner-notification-link" href="messages" aria-label="Messages<?php echo $examinerUnreadMessages > 0 ? ', ' . $examinerUnreadMessages . ' unread' : ''; ?>" title="Messages<?php echo $examinerUnreadMessages > 0 ? ' · ' . $examinerUnreadMessages . ' unread' : ''; ?>">
            <i class="fas fa-bell" aria-hidden="true"></i>
            <?php if ($examinerUnreadMessages > 0): ?>
                <span class="examiner-notification-badge" aria-hidden="true"><?php echo $examinerUnreadMessages > 99 ? '99+' : $examinerUnreadMessages; ?></span>
            <?php endif; ?>
        </a>
        <details class="profile-menu">
            <summary aria-label="Open examiner account menu" title="Account menu">
                <span class="school-avatar" aria-hidden="true"><?php echo htmlspecialchars(strtoupper(substr($examiner_name ?? 'Examiner', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
            </summary>
            <nav class="profile-popover" aria-label="Examiner account">
                <a href="profile"><i class="fas fa-user" aria-hidden="true"></i>Profile</a>
                <a href="settings"><i class="fas fa-gear" aria-hidden="true"></i>Settings</a>
                <a class="profile-logout" href="logout"><i class="fas fa-right-from-bracket" aria-hidden="true"></i>Log out</a>
            </nav>
        </details>
    </div>
</header>
