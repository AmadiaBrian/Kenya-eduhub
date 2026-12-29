<?php
// Shared authenticated user dashboard header.
$dashboardUserName = trim((string)($user['name'] ?? 'Account'));
$dashboardUserInitial = strtoupper(substr($dashboardUserName !== '' ? $dashboardUserName : 'A', 0, 1));
$dashboardUserEmail = (string)($user['email'] ?? '');
$dashboardUnreadMessages = 0;
if (isset($pdo) && isset($user['id'])) {
    try {
        $dashboardUnreadStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $dashboardUnreadStmt->execute([(int) $user['id']]);
        $dashboardUnreadMessages = (int) $dashboardUnreadStmt->fetchColumn();
    } catch (Throwable $e) {
        // Keep the shared dashboard header available if notifications are not installed.
    }
}
?>
<header class="header dashboard-header">
    <div class="header-left">
        <button class="menu-btn" type="button" onclick="toggleSidebar()" aria-label="Toggle sidebar" title="Toggle sidebar">
            <span class="dashboard-menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>
        </button>
        <div class="logo">
            <?php require_once dirname(__DIR__, 2) . '/includes/logo.php'; ?>
        </div>
    </div>
    <div class="header-right dashboard-header-right">
        <a class="dashboard-header-action" href="settings" aria-label="Settings" title="Settings">
            <span class="material-symbols-outlined" aria-hidden="true">settings</span>
        </a>
        <a class="dashboard-header-action dashboard-notification-link" href="messages" aria-label="Messages<?php echo $dashboardUnreadMessages > 0 ? ', ' . $dashboardUnreadMessages . ' unread' : ''; ?>" title="Messages<?php echo $dashboardUnreadMessages > 0 ? ' · ' . $dashboardUnreadMessages . ' unread' : ''; ?>">
            <span class="material-symbols-outlined" aria-hidden="true">notifications</span>
            <?php if ($dashboardUnreadMessages > 0): ?>
                <span class="dashboard-notification-badge" aria-hidden="true"><?php echo $dashboardUnreadMessages > 99 ? '99+' : $dashboardUnreadMessages; ?></span>
            <?php endif; ?>
        </a>
        <a class="dashboard-header-action" href="mailto:otienobrian029@gmail.com" aria-label="Help and support" title="Help and support">
            <span class="material-symbols-outlined" aria-hidden="true">help_outline</span>
        </a>
        <details class="dashboard-profile-menu">
            <summary aria-label="Open account menu" title="Account menu">
                <span class="user-avatar" aria-hidden="true"><?php echo htmlspecialchars($dashboardUserInitial, ENT_QUOTES, 'UTF-8'); ?></span>
            </summary>
            <nav class="dashboard-profile-popover" aria-label="Account menu">
                <div class="dashboard-profile-identity">
                    <strong><?php echo htmlspecialchars($dashboardUserName, ENT_QUOTES, 'UTF-8'); ?></strong>
                    <?php if ($dashboardUserEmail !== ''): ?>
                        <span><?php echo htmlspecialchars($dashboardUserEmail, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                </div>
                <a href="profile"><span class="material-symbols-outlined" aria-hidden="true">person</span>Profile</a>
                <a href="settings"><span class="material-symbols-outlined" aria-hidden="true">settings</span>Settings</a>
                <button class="dashboard-profile-theme dark-mode-toggle" type="button" onclick="toggleDarkMode()" aria-label="Toggle dark mode">
                    <span class="material-symbols-outlined" aria-hidden="true">dark_mode</span>Dark mode
                </button>
                <a class="dashboard-profile-logout" href="../auth/logout"><span class="material-symbols-outlined" aria-hidden="true">logout</span>Log out</a>
            </nav>
        </details>
    </div>
</header>

<style id="dashboard-shared-header-style">
    .dashboard-header {
        position: fixed !important;
        inset: 0 0 auto;
        height: var(--header-height, 64px);
        padding: 0 24px;
        display: flex;
        align-items: center;
        background: var(--card-bg, #f0f4f9);
        color: var(--text-color, #202124);
        border-bottom: 1px solid var(--border-color, #dadce0);
        z-index: 1000;
    }

    .dashboard-header .header-left {
        display: flex;
        align-items: center;
        gap: 16px;
        min-width: 0;
    }

    .dashboard-header .menu-btn {
        width: 48px;
        height: 48px;
        padding: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 0;
        border-radius: 50%;
        background: transparent;
        color: #5f6368;
        cursor: pointer;
    }

    .dashboard-header .menu-btn:hover,
    .dashboard-header .menu-btn:focus-visible,
    .dashboard-header-action:hover,
    .dashboard-header-action:focus-visible {
        background: #e8eaed;
        color: #202124;
        outline: none;
    }

    .dashboard-menu-icon {
        width: 22px;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
    }

    .dashboard-menu-icon span {
        display: block;
        height: 2px;
        border-radius: 2px;
        background: currentColor;
    }

    .dashboard-menu-icon span:nth-child(1) { width: 22px; }
    .dashboard-menu-icon span:nth-child(2) { width: 16px; }
    .dashboard-menu-icon span:nth-child(3) { width: 10px; }

    .dashboard-header .logo {
        display: flex;
        align-items: center;
        min-width: 0;
    }

    .dashboard-header-right {
        margin-left: auto;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .dashboard-header-action {
        width: 40px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        color: #5f6368;
        text-decoration: none;
        transition: background .15s ease, color .15s ease;
    }

    .dashboard-header-action .material-symbols-outlined { font-size: 22px; }
    .dashboard-notification-link { position: relative; }
    .dashboard-notification-badge {
        position: absolute;
        top: 1px;
        right: 0;
        min-width: 17px;
        height: 17px;
        padding: 0 4px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 2px solid var(--card-bg, #f0f4f9);
        border-radius: 10px;
        background: #d93025;
        color: #fff;
        font-size: 10px;
        font-weight: 600;
        line-height: 1;
    }
    button.dashboard-header-action {
        padding: 0;
        border: 0;
        background: transparent;
        cursor: pointer;
    }

    .dashboard-profile-menu { position: relative; }
    .dashboard-profile-menu > summary {
        display: flex;
        align-items: center;
        justify-content: center;
        list-style: none;
        cursor: pointer;
        border-radius: 50%;
        outline-offset: 3px;
    }
    .dashboard-profile-menu > summary::-webkit-details-marker { display: none; }
    .dashboard-profile-menu[open] .user-avatar,
    .dashboard-profile-menu > summary:hover .user-avatar {
        box-shadow: 0 0 0 4px rgba(26, 115, 232, .14);
    }

    .dashboard-header .user-avatar {
        width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: var(--primary-orange, #ff6b35);
        color: #fff;
        font-size: 14px;
        font-weight: 600;
    }

    .dashboard-profile-popover {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        width: 240px;
        padding: 8px;
        border: 1px solid #dadce0;
        border-radius: 12px;
        background: #fff;
        color: #202124;
        box-shadow: 0 8px 24px rgba(60, 64, 67, .2);
        z-index: 1100;
    }

    .dashboard-profile-identity {
        display: flex;
        flex-direction: column;
        gap: 3px;
        padding: 10px 12px 12px;
        border-bottom: 1px solid #e8eaed;
        margin-bottom: 5px;
    }
    .dashboard-profile-identity strong { font-size: 14px; font-weight: 600; }
    .dashboard-profile-identity span { overflow: hidden; color: #5f6368; font-size: 12px; text-overflow: ellipsis; }
    .dashboard-profile-popover a,
    .dashboard-profile-popover button {
        min-height: 40px;
        padding: 0 12px;
        display: flex;
        align-items: center;
        gap: 12px;
        border-radius: 8px;
        color: #3c4043;
        font-size: 14px;
        text-decoration: none;
        font-family: inherit;
        text-align: left;
    }
    .dashboard-profile-popover button {
        width: 100%;
        border: 0;
        background: transparent;
        cursor: pointer;
    }
    .dashboard-profile-popover a:hover,
    .dashboard-profile-popover button:hover { background: #f1f3f4; }
    .dashboard-profile-popover .material-symbols-outlined { font-size: 20px; }
    .dashboard-profile-popover .dashboard-profile-logout { color: #d93025; border-top: 1px solid #e8eaed; margin-top: 5px; padding-top: 5px; }
    .dark-mode .dashboard-profile-popover { background: #2a2a2a; color: #e8eaed; border-color: #3a3a3a; }
    .dark-mode .dashboard-profile-identity { border-color: #3a3a3a; }
    .dark-mode .dashboard-profile-identity span,
    .dark-mode .dashboard-profile-popover a,
    .dark-mode .dashboard-profile-popover button { color: #e8eaed; }
    .dark-mode .dashboard-profile-popover a:hover,
    .dark-mode .dashboard-profile-popover button:hover { background: #3a3a3a; }
    .dark-mode .dashboard-profile-popover .dashboard-profile-logout { color: #f28b82; border-color: #3a3a3a; }

    .dark-mode .dashboard-header-action,
    .dark-mode .dashboard-header .menu-btn { color: #c4c7c5; }
    .dark-mode .dashboard-header-action:hover,
    .dark-mode .dashboard-header .menu-btn:hover { background: rgba(255,255,255,.08); color: #fff; }

    @media (max-width: 600px) {
        .dashboard-header { padding: 0 12px; }
        .dashboard-header .header-left { gap: 8px; }
        .dashboard-header-right { gap: 2px; }
        .dashboard-header-action { width: 36px; height: 36px; }
        .dashboard-profile-popover { right: -4px; }
    }
</style>

<script>
    document.addEventListener('click', function (event) {
        document.querySelectorAll('.dashboard-profile-menu[open]').forEach(function (menu) {
            if (!menu.contains(event.target)) menu.removeAttribute('open');
        });
    });
</script>
