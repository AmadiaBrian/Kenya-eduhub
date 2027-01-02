<?php
// Admin Header Include
// Requires $user variable to be set with user data
$admin_header_path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$admin_header_position = strpos($admin_header_path, '/admin/');
$admin_header_base = $admin_header_position !== false
    ? substr($admin_header_path, 0, $admin_header_position + 6)
    : '/admin';
$admin_sms_alert_count = 0;
if (empty($_SESSION['admin_sms_alerts_seen_at'])) {
    $_SESSION['admin_sms_alerts_seen_at'] = date('Y-m-d H:i:s');
}
if (isset($conn) && $conn instanceof mysqli) {
    try {
        $adminSmsAlertStmt = $conn->prepare("SELECT COUNT(*) AS total FROM sms_logs WHERE status = 'failed' AND sent_at > ?");
        if ($adminSmsAlertStmt) {
            $adminSmsAlertStmt->bind_param('s', $_SESSION['admin_sms_alerts_seen_at']);
            $adminSmsAlertStmt->execute();
            $adminSmsAlertCountResult = $adminSmsAlertStmt->get_result();
            $admin_sms_alert_count = (int) ($adminSmsAlertCountResult->fetch_assoc()['total'] ?? 0);
            $adminSmsAlertStmt->close();
        }
    } catch (Throwable $e) {
        // Keep the header available if SMS logs are not installed.
    }
}
?>

<!-- Google Material Symbols -->
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

<!-- Header -->
<header class="header">
    <div class="header-left">
        <button class="menu-btn" type="button" onclick="toggleSidebar()" aria-label="Toggle sidebar">
            <span class="admin-menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>
        </button>
        <div class="logo">
            <?php require_once dirname(__DIR__) . '/../includes/logo.php'; ?>
        </div>
    </div>
    <div class="header-right">
        <a class="admin-header-action" href="<?php echo htmlspecialchars($admin_header_base, ENT_QUOTES, 'UTF-8'); ?>/settings" aria-label="Settings" title="Settings">
            <span class="material-symbols-outlined" aria-hidden="true">settings</span>
        </a>
        <a class="admin-header-action admin-notifications-action" href="<?php echo htmlspecialchars($admin_header_base, ENT_QUOTES, 'UTF-8'); ?>/messages" aria-label="Messages<?php echo $admin_sms_alert_count > 0 ? ', ' . $admin_sms_alert_count . ' failed SMS' : ''; ?>" title="Messages<?php echo $admin_sms_alert_count > 0 ? ' · ' . $admin_sms_alert_count . ' failed SMS' : ''; ?>">
            <span class="material-symbols-outlined" aria-hidden="true">notifications</span>
            <?php if ($admin_sms_alert_count > 0): ?>
                <span class="admin-notification-count" aria-hidden="true"><?php echo $admin_sms_alert_count > 99 ? '99+' : $admin_sms_alert_count; ?></span>
            <?php endif; ?>
        </a>
        <details class="admin-profile-menu">
            <summary aria-label="Open admin account menu" title="Account menu">
                <span class="user-avatar" aria-hidden="true">
                    <?php echo htmlspecialchars(strtoupper(substr($user['name'] ?? 'A', 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </summary>
            <nav class="admin-profile-popover" aria-label="Admin account">
                <a href="../dashboard/profile"><span class="material-symbols-outlined" aria-hidden="true">person</span>Profile</a>
                <a href="<?php echo htmlspecialchars($admin_base, ENT_QUOTES, 'UTF-8'); ?>/settings"><span class="material-symbols-outlined" aria-hidden="true">settings</span>Settings</a>
                <button type="button" class="admin-mobile-theme-toggle dark-mode-toggle" onclick="toggleDarkMode()" aria-label="Toggle dark mode">
                    <span class="material-symbols-outlined" aria-hidden="true">dark_mode</span>Dark mode
                </button>
                <a class="admin-profile-logout" href="<?php echo htmlspecialchars($admin_base, ENT_QUOTES, 'UTF-8'); ?>/logout"><span class="material-symbols-outlined" aria-hidden="true">logout</span>Log out</a>
            </nav>
        </details>
    </div>
</header>

<style>
    :root {
        --sidebar-width: 256px;
        --header-height: 64px;
        --primary-color: #1a73e8;
        --primary-orange: #FF6B35;
        --primary-gold: #ffc107;
        --secondary-color: #5f6368;
        --bg-color: #F0F4F9;
        --card-bg: #F0F4F9;
        --text-color: #202124;
        --border-color: #e8eaed;
    }

    .dark-mode {
        --bg-color: #1a1a1a;
        --card-bg: #1a1a1a;
        --text-color: #e8eaed;
        --border-color: #2a2a2a;
    }

    .header {
        position: fixed !important;
        top: 0;
        left: 0;
        right: 0;
        height: var(--header-height);
        background: var(--card-bg);
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        padding: 0 24px;
        z-index: 1000;
        transition: background 0.3s ease, border-color 0.3s ease;
    }

    .header-left {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .menu-btn {
        background: none;
        border: none;
        cursor: pointer;
        padding: 12px;
        border-radius: 50%;
        color: #5f6368;
        transition: background 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
    }

    .admin-menu-icon {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
        width: 22px;
    }

    .admin-menu-icon span {
        display: block;
        height: 2px;
        border-radius: 2px;
        background: currentColor;
    }

    .admin-menu-icon span:nth-child(1) { width: 22px; }
    .admin-menu-icon span:nth-child(2) { width: 16px; }
    .admin-menu-icon span:nth-child(3) { width: 10px; }

    .menu-btn:hover {
        background: #f1f3f4;
    }

    .dark-mode .menu-btn {
        color: #ffc107;
    }

    .dark-mode .menu-btn:hover {
        background: rgba(255, 193, 7, 0.1);
    }

    .logo {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 18px;
        font-weight: 400;
        color: var(--text-color);
    }

    .header-right {
        margin-left: auto;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .admin-header-action {
        position: relative;
        width: 40px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        color: var(--secondary-color);
        text-decoration: none;
        transition: background .2s, color .2s;
    }

    .admin-header-action:hover,
    .admin-header-action:focus-visible {
        background: rgba(95, 99, 104, .1);
        color: var(--text-color);
        outline: none;
    }

    .admin-header-action .material-symbols-outlined { font-size: 22px; }

    .admin-notification-count {
        position: absolute;
        top: 1px;
        right: 0;
        min-width: 17px;
        height: 17px;
        padding: 0 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid var(--card-bg);
        border-radius: 10px;
        background: #d93025;
        color: #fff;
        font: 500 10px/1 Roboto, Arial, sans-serif;
    }

    .dark-mode-toggle {
        background: none;
        border: none;
        cursor: pointer;
        padding: 12px;
        border-radius: 50%;
        color: var(--secondary-color);
        transition: background 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .dark-mode-toggle .material-symbols-outlined {
        font-size: 20px;
    }

    .dark-mode-toggle:hover {
        background: rgba(255, 255, 255, 0.1);
    }

    .dark-mode .dark-mode-toggle {
        color: #ffc107;
    }

    .dark-mode .dark-mode-toggle:hover {
        background: rgba(255, 193, 7, 0.1);
    }

    .user-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: var(--primary-color);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 500;
        font-size: 14px;
    }

    .admin-profile-menu { position: relative; }
    .admin-profile-menu > summary {
        display: flex;
        align-items: center;
        justify-content: center;
        list-style: none;
        cursor: pointer;
        border-radius: 50%;
        outline-offset: 3px;
    }
    .admin-profile-menu > summary::-webkit-details-marker { display: none; }
    .admin-profile-menu > summary:hover .user-avatar { box-shadow: 0 0 0 4px rgba(26, 115, 232, .12); }

    .admin-profile-popover {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        width: 184px;
        padding: 8px;
        background: #fff;
        border: 1px solid #dadce0;
        border-radius: 12px;
        box-shadow: 0 4px 16px rgba(60, 64, 67, .2);
        z-index: 1100;
    }

    .admin-profile-popover a,
    .admin-profile-popover button {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 40px;
        padding: 0 12px;
        border-radius: 8px;
        color: #3c4043;
        font-size: 14px;
        text-decoration: none;
        font-family: inherit;
        text-align: left;
    }

    .admin-profile-popover button {
        width: 100%;
        border: 0;
        background: transparent;
        cursor: pointer;
    }

    .admin-profile-popover .admin-mobile-theme-toggle { display: none; }

    .admin-profile-popover a:hover,
    .admin-profile-popover a:focus-visible,
    .admin-profile-popover button:hover,
    .admin-profile-popover button:focus-visible { background: #f1f3f4; outline: none; }
    .admin-profile-popover .material-symbols-outlined { font-size: 20px; color: #5f6368; }
    .admin-profile-popover .admin-profile-logout { margin-top: 4px; padding-top: 4px; border-top: 1px solid #e8eaed; border-radius: 0 0 8px 8px; }

    .dark-mode .admin-profile-popover { background: #202124; border-color: #3c4043; }
    .dark-mode .admin-profile-popover a { color: #e8eaed; }
    .dark-mode .admin-profile-popover a:hover,
    .dark-mode .admin-profile-popover a:focus-visible,
    .dark-mode .admin-profile-popover button { color: #e8eaed; }
    .dark-mode .admin-profile-popover button:hover,
    .dark-mode .admin-profile-popover button:focus-visible { background: rgba(255, 255, 255, .08); }

    @media (max-width: 768px) {
        .header {
            padding: 0 16px;
        }
        .header-left { gap: 4px; }
        .header-left > .menu-btn { width: 40px; height: 40px; padding: 8px; flex: 0 0 40px; }
        .header-left > .logo { min-width: 0; }
        .header-right > .dark-mode-toggle { display: none; }
        .admin-profile-popover .admin-mobile-theme-toggle { display: flex; }
    }
</style>

<style id="gsc-admin-page-theme">
    body:not(.dark-mode) {
        background: #F0F4F9 !important;
        color: #202124;
        font-family: Roboto, "Google Sans", Arial, sans-serif;
    }

    body:not(.dark-mode) .main-content { background: #F0F4F9 !important; }

    .main-content {
        color: var(--text-color, #202124);
    }

    .main-content .page-title,
    .main-content h1.page-title {
        color: var(--text-color, #202124) !important;
        font-size: 24px;
        font-weight: 400;
    }

    .main-content .card,
    .main-content .modal-content,
    .main-content .panel {
        background: var(--card-bg, #fff) !important;
        border: 1px solid var(--border-color, #dadce0) !important;
        border-radius: 12px !important;
        box-shadow: 0 1px 2px rgba(60, 64, 67, .08);
    }

    .main-content .card-header {
        background: transparent !important;
        color: var(--text-color, #202124) !important;
        border-bottom: 1px solid var(--border-color, #e8eaed) !important;
        font-weight: 500;
    }

    .main-content .card-body {
        color: var(--text-color, #202124);
    }

    .main-content .form-control,
    .main-content .form-select,
    .main-content input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
    .main-content select,
    .main-content textarea {
        border: 1px solid var(--border-color, #dadce0) !important;
        border-radius: 8px !important;
        background-color: var(--card-bg, #fff) !important;
        color: var(--text-color, #202124) !important;
        box-shadow: none !important;
    }

    .main-content .form-control:focus,
    .main-content .form-select:focus,
    .main-content input:focus,
    .main-content select:focus,
    .main-content textarea:focus {
        border-color: #1a73e8 !important;
        box-shadow: 0 0 0 2px rgba(26, 115, 232, .14) !important;
        outline: none;
    }

    .main-content .btn,
    .main-content button[type="submit"],
    .main-content button[type="button"],
    .main-content a.btn {
        display: inline-flex !important;
        width: auto !important;
        min-height: 38px;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 18px !important;
        border: 1px solid transparent !important;
        border-radius: 20px !important;
        box-shadow: none !important;
        font-size: 14px !important;
        font-weight: 500 !important;
        text-decoration: none;
        transition: background-color .16s ease, box-shadow .16s ease;
    }

    .main-content .btn-primary,
    .main-content button[type="submit"]:not(.btn),
    .main-content .btn-success {
        background: #1a73e8 !important;
        border-color: #1a73e8 !important;
        color: #fff !important;
    }

    .main-content .btn-primary:hover,
    .main-content button[type="submit"]:not(.btn):hover,
    .main-content .btn-success:hover {
        background: #1765cc !important;
        border-color: #1765cc !important;
        box-shadow: 0 1px 3px rgba(60, 64, 67, .25) !important;
    }

    .main-content .btn-secondary,
    .main-content .btn-outline-secondary {
        background: var(--card-bg, #fff) !important;
        border-color: var(--border-color, #dadce0) !important;
        color: var(--text-color, #3c4043) !important;
    }

    .main-content .btn-secondary:hover,
    .main-content .btn-outline-secondary:hover {
        background: rgba(95, 99, 104, .08) !important;
    }

    .main-content .btn-outline-primary {
        background: var(--card-bg, #fff) !important;
        border-color: var(--border-color, #dadce0) !important;
        color: #1a73e8 !important;
    }

    .main-content .btn-outline-primary:hover {
        background: rgba(26, 115, 232, .06) !important;
        border-color: #aecbfa !important;
    }

    .main-content .btn-danger,
    .main-content .btn-outline-danger {
        background: var(--card-bg, #fff) !important;
        border-color: var(--border-color, #dadce0) !important;
        color: #b3261e !important;
    }

    .main-content .btn-danger:hover,
    .main-content .btn-outline-danger:hover {
        background: rgba(217, 48, 37, .08) !important;
    }

    .main-content .btn-sm {
        min-height: 32px;
        padding: 5px 12px !important;
        border-radius: 16px !important;
        font-size: 13px !important;
    }

    .main-content table:not(.pdf-table) {
        color: var(--text-color, #202124);
        border-color: var(--border-color, #e8eaed);
    }

    .main-content table:not(.pdf-table) thead th {
        background: rgba(95, 99, 104, .04);
        color: var(--secondary-color, #5f6368);
        border-bottom-color: var(--border-color, #dadce0);
        font-size: 12px;
        font-weight: 500;
    }

    .main-content table:not(.pdf-table) td {
        border-color: var(--border-color, #e8eaed);
        color: var(--text-color, #3c4043);
    }

    .main-content .table-responsive,
    .main-content .table-container {
        border-radius: 8px;
    }

    .main-content .alert { border-radius: 8px; }

    /* Admin status cards follow the compact homepage hero card proportions. */
    .main-content .stats-grid {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px !important;
    }
    .main-content .stats-grid .stat-card {
        min-width: 0;
        min-height: 112px;
        padding: 14px 16px !important;
        border-radius: 12px !important;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        justify-content: center;
        text-align: left;
    }
    .main-content .stats-grid .stat-card h3 { margin: 0 0 3px; font-size: 26px; font-weight: 700; }
    .main-content .stats-grid .stat-card p { margin: 0; font-size: 11px; font-weight: 600; letter-spacing: .45px; }
    .main-content .stats-grid .stat-card .admin-stat-description { margin-top: 5px; font-size: 12px; font-weight: 400; letter-spacing: 0; line-height: 1.4; }
    .main-content .stats-grid .stat-card .stat-icon { margin: 0 0 7px; }
    @media (max-width: 600px) {
        .main-content .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px !important; }
        .main-content .stats-grid .stat-card { min-height: 102px; padding: 12px !important; }
        .main-content .stats-grid .stat-card h3 { font-size: 23px; }
        .main-content .stats-grid .stat-card .admin-stat-description { font-size: 11px; }
    }

    .dark-mode .main-content .card-header {
        background: transparent !important;
        color: #e8eaed !important;
    }

    .dark-mode .main-content .btn-outline-primary {
        color: #8ab4f8 !important;
        border-color: #5f6368 !important;
    }

    .dark-mode .main-content table:not(.pdf-table) thead th {
        background: rgba(255, 255, 255, .04);
        color: #bdc1c6;
    }

    @media (max-width: 768px) {
        .main-content .btn,
        .main-content button[type="submit"],
        .main-content button[type="button"] {
            display: inline-flex !important;
            width: auto !important;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const descriptions = {
        'total users': 'All registered accounts.',
        'active users': 'Accounts currently enabled.',
        'inactive users': 'Accounts currently disabled.',
        'admin users': 'Accounts with admin access.',
        'total resources': 'Learning files available in the system.',
        'featured resources': 'Resources highlighted for users.',
        'total downloads': 'Recorded resource downloads.',
        'total storage': 'Space used by uploaded resources.',
        'recent uploads': 'Resources added in the last seven days.',
        'total schools': 'Schools registered in the system.',
        'active schools': 'Schools with active accounts.',
        'total students': 'Student records across schools.',
        'total teachers': 'Teacher records across schools.'
    };
    document.querySelectorAll('.main-content .stats-grid .stat-card').forEach(function (card) {
        const label = card.querySelector('p');
        if (!label || card.querySelector('.admin-stat-description')) return;
        const description = descriptions[label.textContent.trim().toLowerCase()];
        if (!description) return;
        const text = document.createElement('span');
        text.className = 'admin-stat-description';
        text.textContent = description;
        card.appendChild(text);
    });
});
</script>

<script>
    function toggleDarkMode() {
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
        document.querySelectorAll('.dark-mode-toggle .material-symbols-outlined').forEach(function (icon) {
            icon.textContent = document.body.classList.contains('dark-mode') ? 'light_mode' : 'dark_mode';
        });
    }

    // Load dark mode preference
    if (localStorage.getItem('darkMode') === 'true') {
        document.body.classList.add('dark-mode');
        document.querySelectorAll('.dark-mode-toggle .material-symbols-outlined').forEach(function (icon) {
            icon.textContent = 'light_mode';
        });
    }
</script>
