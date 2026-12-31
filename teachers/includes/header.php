<?php
$teacherHeaderName = (string) ($_SESSION['teacher_name'] ?? 'Teacher');
$teacherHeaderUnread = 0;
$teacherHeaderPhone = '';
$teacherMessagesSeenAt = (string) ($_SESSION['teacher_messages_seen_at'] ?? '2000-01-01 00:00:00');
try {
    if (!empty($_SESSION['teacher_id']) && isset($pdo)) {
        $teacherHeaderStmt = $pdo->prepare('SELECT phone, teacher_type, class_id, stream_id FROM teachers WHERE id = ? AND school_id = ? LIMIT 1');
        $teacherHeaderStmt->execute([(int) $_SESSION['teacher_id'], (int) ($_SESSION['school_id'] ?? 0)]);
        $teacherHeaderRecord = $teacherHeaderStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $teacherHeaderPhone = trim((string) ($teacherHeaderRecord['phone'] ?? ''));
        $teacherParentScopeSql = '';
        $teacherParentScopeParams = [];
        if (($teacherHeaderRecord['teacher_type'] ?? '') === 'class_teacher' && !empty($teacherHeaderRecord['class_id'])) {
            $teacherParentScopeSql = "EXISTS (SELECT 1 FROM parents p JOIN student_parents sp ON sp.parent_id = p.id JOIN students s ON s.id = sp.student_id AND s.school_id = p.school_id WHERE p.school_id = sl.school_id AND p.phone = sl.recipient_phone AND s.status = 'active' AND s.class_id = ?";
            $teacherParentScopeParams[] = (int) $teacherHeaderRecord['class_id'];
            if (!empty($teacherHeaderRecord['stream_id'])) {
                $teacherParentScopeSql .= ' AND s.stream_id = ?';
                $teacherParentScopeParams[] = (int) $teacherHeaderRecord['stream_id'];
            }
            $teacherParentScopeSql .= ')';
        } elseif (($teacherHeaderRecord['teacher_type'] ?? '') === 'subject_teacher') {
            $teacherParentScopeSql = "EXISTS (SELECT 1 FROM parents p JOIN student_parents sp ON sp.parent_id = p.id JOIN students s ON s.id = sp.student_id AND s.school_id = p.school_id WHERE p.school_id = sl.school_id AND p.phone = sl.recipient_phone AND s.status = 'active' AND EXISTS (SELECT 1 FROM teacher_subjects ts WHERE ts.teacher_id = ? AND ts.class_id = s.class_id))";
            $teacherParentScopeParams[] = (int) ($_SESSION['teacher_id'] ?? 0);
        }
        if ($teacherHeaderPhone !== '' || $teacherParentScopeSql !== '') {
            $messageRecipientScope = "(sl.recipient_type = 'teacher' AND sl.recipient_phone = ?)";
            $countParams = [(int) ($_SESSION['school_id'] ?? 0), $teacherMessagesSeenAt, $teacherHeaderPhone];
            if ($teacherParentScopeSql !== '') {
                $messageRecipientScope .= " OR (sl.recipient_type = 'parent' AND $teacherParentScopeSql)";
                $countParams = array_merge($countParams, $teacherParentScopeParams);
            }
            $teacherHeaderStmt = $pdo->prepare("SELECT COUNT(*) FROM sms_logs sl WHERE sl.school_id = ? AND sl.sent_at > ? AND ($messageRecipientScope)");
            $teacherHeaderStmt->execute($countParams);
            $teacherHeaderUnread = (int) $teacherHeaderStmt->fetchColumn();
        }
    }
} catch (Throwable $e) {
    // Keep the shared header visible if message log data is unavailable.
}
$teacherInitialSource = trim($teacherHeaderName) ?: 'T';
$teacherInitial = strtoupper(function_exists('mb_substr') ? mb_substr($teacherInitialSource, 0, 1) : substr($teacherInitialSource, 0, 1));
$teacherHeaderRouteBase = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/teachers/index.php')), '/') . '/';
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
<style>
    :root { --header-height: 64px; }
    .header {
        position: fixed !important; top: 0; left: 0; right: 0; height: var(--header-height);
        background: #F0F4F9 !important; border-bottom: 1px solid #e0e0e0;
        display: flex; align-items: center; padding: 0 24px; z-index: 1000;
    }
    .header-left { display: flex; align-items: center; gap: 16px; }
    .menu-btn {
        background: none; border: none; cursor: pointer; padding: 16px; border-radius: 50%;
        color: #5f6368; transition: background .2s; font-size: 20px; width: 48px; height: 48px;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .menu-btn:hover { background: #f1f3f4; }
    .menu-icon { display: flex; flex-direction: column; align-items: flex-start; gap: 4px; width: 22px; }
    .menu-icon span { display: block; height: 2px; border-radius: 2px; background: currentColor; }
    .menu-icon span:nth-child(1) { width: 22px; }
    .menu-icon span:nth-child(2) { width: 16px; }
    .menu-icon span:nth-child(3) { width: 10px; }
    .logo { display: flex; align-items: center; gap: 8px; font-size: 18px; font-weight: 400; color: #202124; }
    .header-right { margin-left: auto; display: flex; align-items: center; gap: 8px; position: relative; }
    .header-action {
        width: 40px; height: 40px; display: inline-flex; align-items: center; justify-content: center;
        border-radius: 50%; color: #5f6368; text-decoration: none; transition: background .2s, color .2s;
    }
    .header-action:hover, .header-action:focus-visible { background: #e8eaed; color: #202124; outline: none; }
    .header-action .material-symbols-outlined { font-size: 22px; }
    .header-messages-action { position: relative; }
    .header-message-count {
        position: absolute; top: 1px; right: 0; min-width: 17px; height: 17px; padding: 0 4px;
        display: flex; align-items: center; justify-content: center; border: 2px solid #f0f4f9;
        border-radius: 10px; background: #d93025; color: #fff; font: 500 10px/1 Roboto, Arial, sans-serif;
    }
    .teacher-avatar {
        width: 32px; height: 32px; border-radius: 50%; background: #FF6B35; color: #fff;
        display: flex; align-items: center; justify-content: center; font-weight: 500; font-size: 14px;
    }
    .profile-menu { position: relative; }
    .profile-menu > summary {
        display: flex; align-items: center; justify-content: center; list-style: none;
        cursor: pointer; border-radius: 50%; outline-offset: 3px;
    }
    .profile-menu > summary::-webkit-details-marker { display: none; }
    .profile-menu > summary:hover .teacher-avatar { box-shadow: 0 0 0 4px rgba(26, 115, 232, .12); }
    .profile-popover {
        position: absolute; top: calc(100% + 10px); right: 0; width: 192px; padding: 8px;
        background: #fff; border: 1px solid #dadce0; border-radius: 12px;
        box-shadow: 0 4px 16px rgba(60, 64, 67, .2); z-index: 1100;
    }
    .profile-popover a {
        display: flex; align-items: center; gap: 12px; min-height: 40px; padding: 0 12px;
        border-radius: 8px; color: #3c4043; font-size: 14px; text-decoration: none; font-family: inherit;
    }
    .profile-popover a:hover, .profile-popover a:focus-visible { background: #f1f3f4; outline: none; }
    .profile-popover .material-symbols-outlined { font-size: 20px; color: #5f6368; }
    .profile-popover .profile-logout { border-top: 1px solid #e8eaed; border-radius: 0 0 8px 8px; margin-top: 4px; padding-top: 4px; }
    .material-symbols-outlined { font-size: 24px; font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    @media (max-width: 768px) {
        .header-left { gap: 4px; }
        .header { padding-right: 12px; padding-left: 12px; }
        .header-right { gap: 2px; }
        .header-action { width: 36px; height: 38px; }
        .menu-btn { width: 44px; padding: 12px; }
    }
</style>
<?php $teacherHeaderRoute = static fn(string $route): string => htmlspecialchars($teacherHeaderRouteBase . $route, ENT_QUOTES, 'UTF-8'); ?>
<header class="header">
    <div class="header-left">
        <button class="menu-btn" type="button" onclick="toggleSidebar()" aria-label="Toggle sidebar">
            <span class="menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>
        </button>
        <?php require_once dirname(__DIR__) . '/../includes/logo.php'; ?>
    </div>
    <div class="header-right">
        <a class="header-action" href="<?php echo $teacherHeaderRoute('settings'); ?>" aria-label="Settings" title="Settings"><span class="material-symbols-outlined" aria-hidden="true">settings</span></a>
        <a class="header-action header-messages-action" href="<?php echo $teacherHeaderRoute('messages'); ?>" aria-label="Messages<?php echo $teacherHeaderUnread > 0 ? ', ' . $teacherHeaderUnread . ' unread' : ''; ?>" title="Messages">
            <span class="material-symbols-outlined" aria-hidden="true">notifications</span>
            <?php if ($teacherHeaderUnread > 0): ?><span class="header-message-count" aria-hidden="true"><?php echo $teacherHeaderUnread > 99 ? '99+' : $teacherHeaderUnread; ?></span><?php endif; ?>
        </a>
        <a class="header-action" href="<?php echo $teacherHeaderRoute('help'); ?>" aria-label="Support" title="Support"><span class="material-symbols-outlined" aria-hidden="true">help_outline</span></a>
        <details class="profile-menu">
            <summary aria-label="Open teacher account menu" title="Account menu"><span class="teacher-avatar" aria-hidden="true"><?php echo htmlspecialchars($teacherInitial, ENT_QUOTES, 'UTF-8'); ?></span></summary>
            <nav class="profile-popover" aria-label="Teacher account">
                <a href="<?php echo $teacherHeaderRoute('profile'); ?>"><span class="material-symbols-outlined" aria-hidden="true">person</span>Profile</a>
                <a href="<?php echo $teacherHeaderRoute('settings'); ?>"><span class="material-symbols-outlined" aria-hidden="true">settings</span>Settings</a>
                <a class="profile-logout" href="<?php echo $teacherHeaderRoute('logout'); ?>"><span class="material-symbols-outlined" aria-hidden="true">logout</span>Log out</a>
            </nav>
        </details>
    </div>
</header>
