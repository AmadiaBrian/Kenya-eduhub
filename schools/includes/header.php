<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
<style>
    /* Header CSS */
    :root {
        --header-height: 64px;
    }

    .header {
        position: fixed !important;
        top: 0;
        left: 0;
        right: 0;
        height: var(--header-height);
        background: #F0F4F9 !important;
        border-bottom: 1px solid #e0e0e0;
        display: flex;
        align-items: center;
        padding: 0 24px;
        z-index: 1000;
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
        padding: 16px;
        border-radius: 50%;
        color: #5f6368;
        transition: background 0.2s;
        font-size: 20px;
        width: 48px;
        height: 48px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .menu-btn:hover {
        background: #f1f3f4;
    }

    .menu-icon {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
        width: 22px;
    }

    .menu-icon span {
        display: block;
        height: 2px;
        border-radius: 2px;
        background: currentColor;
    }

    .menu-icon span:nth-child(1) { width: 22px; }
    .menu-icon span:nth-child(2) { width: 16px; }
    .menu-icon span:nth-child(3) { width: 10px; }

    .logo {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 18px;
        font-weight: 400;
        color: #202124;
    }

    .header-right {
        margin-left: auto;
        display: flex;
        align-items: center;
        gap: 8px;
        position: relative;
    }

    .header-action {
        width: 40px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        color: #5f6368;
        text-decoration: none;
        transition: background 0.2s, color 0.2s;
    }

    .header-action:hover,
    .header-action:focus-visible {
        background: #e8eaed;
        color: #202124;
        outline: none;
    }

    .header-action .material-symbols-outlined {
        font-size: 22px;
    }

    .header-messages-action {
        position: relative;
    }

    .header-message-count {
        position: absolute;
        top: 1px;
        right: 0;
        min-width: 17px;
        height: 17px;
        padding: 0 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #f0f4f9;
        border-radius: 10px;
        background: #d93025;
        color: #fff;
        font: 500 10px/1 Roboto, Arial, sans-serif;
    }

    .school-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #FF6B35;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 500;
        font-size: 14px;
    }

    .profile-menu {
        position: relative;
    }

    .profile-menu > summary {
        display: flex;
        align-items: center;
        justify-content: center;
        list-style: none;
        cursor: pointer;
        border-radius: 50%;
        outline-offset: 3px;
    }

    .profile-menu > summary::-webkit-details-marker {
        display: none;
    }

    .profile-menu > summary:hover .school-avatar {
        box-shadow: 0 0 0 4px rgba(26, 115, 232, 0.12);
    }

    .profile-popover {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        width: 192px;
        padding: 8px;
        background: #fff;
        border: 1px solid #dadce0;
        border-radius: 12px;
        box-shadow: 0 4px 16px rgba(60, 64, 67, 0.2);
        z-index: 1100;
    }

    .profile-popover a,
    .profile-popover button {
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

    .profile-popover button {
        width: 100%;
        border: 0;
        background: transparent;
        cursor: pointer;
    }

    .profile-popover .mobile-theme-toggle { display: none; }

    .profile-popover a:hover,
    .profile-popover a:focus-visible,
    .profile-popover button:hover,
    .profile-popover button:focus-visible {
        background: #f1f3f4;
        outline: none;
    }

    .profile-popover .material-symbols-outlined {
        font-size: 20px;
        color: #5f6368;
    }

    .profile-popover .profile-logout {
        border-top: 1px solid #e8eaed;
        border-radius: 0 0 8px 8px;
        margin-top: 4px;
        padding-top: 4px;
    }

    .dark-mode .header {
        background: #1a1a1a !important;
        border-color: #2a2a2a;
    }

    .dark-mode .profile-popover {
        background: #2a2a2a;
        border-color: #3a3a3a;
    }

    .dark-mode .profile-popover a,
    .dark-mode .profile-popover button { color: #e8eaed; }
    .dark-mode .profile-popover a:hover,
    .dark-mode .profile-popover button:hover { background: #3a3a3a; }

    .material-symbols-outlined {
        font-size: 24px;
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
    }
</style>

<?php
$school_sms_alert_count = 0;
if (isset($pdo) && !empty($_SESSION['school_id'])) {
    if (empty($_SESSION['school_sms_alerts_seen_at'])) {
        $_SESSION['school_sms_alerts_seen_at'] = date('Y-m-d H:i:s');
    }
    try {
        $smsAlertStmt = $pdo->prepare("SELECT COUNT(*) FROM sms_logs WHERE school_id = ? AND status = 'failed' AND sent_at > ?");
        $smsAlertStmt->execute([(int) $_SESSION['school_id'], $_SESSION['school_sms_alerts_seen_at']]);
        $school_sms_alert_count = (int) $smsAlertStmt->fetchColumn();
    } catch (Throwable $e) {
        // Keep the shared header available if SMS logging has not been installed.
    }
}
?>

<?php $school_header_route_base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/schools/index.php')), '/') . '/index.php?route='; ?>
<header class="header">
    <div class="header-left">
        <button class="menu-btn" type="button" onclick="toggleSidebar()" aria-label="Toggle sidebar">
            <span class="menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>
        </button>
        <?php require_once dirname(__DIR__) . '/../includes/logo.php'; ?>
    </div>
    <div class="header-right">
        <a class="header-action" href="<?php echo htmlspecialchars($school_header_route_base . 'settings', ENT_QUOTES, 'UTF-8'); ?>" aria-label="Settings" title="Settings">
            <span class="material-symbols-outlined" aria-hidden="true">settings</span>
        </a>
        <a class="header-action header-messages-action" href="<?php echo htmlspecialchars($school_header_route_base . 'messages', ENT_QUOTES, 'UTF-8'); ?>" aria-label="Messages<?php echo $school_sms_alert_count > 0 ? ', ' . $school_sms_alert_count . ' failed SMS' : ''; ?>" title="Messages<?php echo $school_sms_alert_count > 0 ? ' · ' . $school_sms_alert_count . ' failed SMS' : ''; ?>">
            <span class="material-symbols-outlined" aria-hidden="true">notifications</span>
            <?php if ($school_sms_alert_count > 0): ?>
                <span class="header-message-count" aria-hidden="true"><?php echo $school_sms_alert_count > 99 ? '99+' : $school_sms_alert_count; ?></span>
            <?php endif; ?>
        </a>
        <a class="header-action" href="<?php echo htmlspecialchars($school_header_route_base . 'help', ENT_QUOTES, 'UTF-8'); ?>" aria-label="Help" title="Help">
            <span class="material-symbols-outlined" aria-hidden="true">help_outline</span>
        </a>
        <details class="profile-menu">
            <summary aria-label="Open school account menu" title="Account menu">
                <span class="school-avatar" aria-hidden="true">
                    <?php echo htmlspecialchars(strtoupper(substr($school_name ?? 'S', 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </summary>
            <nav class="profile-popover" aria-label="School account">
                <a href="<?php echo htmlspecialchars($school_header_route_base . 'profile', ENT_QUOTES, 'UTF-8'); ?>"><span class="material-symbols-outlined" aria-hidden="true">person</span>Profile</a>
                <a href="<?php echo htmlspecialchars($school_header_route_base . 'settings', ENT_QUOTES, 'UTF-8'); ?>"><span class="material-symbols-outlined" aria-hidden="true">settings</span>Settings</a>
                <button type="button" class="mobile-theme-toggle" onclick="toggleSchoolDarkMode()" aria-label="Toggle dark mode">
                    <span class="material-symbols-outlined" aria-hidden="true">dark_mode</span>Dark mode
                </button>
                <a class="profile-logout" href="<?php echo htmlspecialchars($school_header_route_base . 'logout', ENT_QUOTES, 'UTF-8'); ?>"><span class="material-symbols-outlined" aria-hidden="true">logout</span>Log out</a>
            </nav>
        </details>
    </div>
</header>

<style id="gsc-school-page-theme">
    :root {
        --primary-color: #1a73e8;
        --secondary-color: #5f6368;
        --school-page-line: #dadce0;
        --school-page-panel: #fff;
    }

    body:not(.dark-mode) {
        background: #F0F4F9 !important;
        color: #202124;
        font-family: Roboto, "Google Sans", Arial, sans-serif;
    }

    .main-content { color: var(--text-color, #202124); }

    .main-content .page-title,
    .main-content h1.page-title {
        color: var(--text-color, #202124) !important;
        font-size: 24px;
        font-weight: 400;
    }

    .main-content .card,
    .main-content .modal-content,
    .main-content .content-card,
    .main-content .panel {
        background: var(--card-bg, var(--school-page-panel)) !important;
        border: 1px solid var(--border-color, var(--school-page-line)) !important;
        border-radius: 12px !important;
        box-shadow: 0 1px 3px rgba(60, 64, 67, .12) !important;
        margin-bottom: 20px;
    }

    .main-content .card:not([style*="padding: 0"]):not(:has(.card-header, .card-body)) {
        padding: 20px !important;
    }

    .main-content .card:has(.card-header, .card-body) {
        padding: 0 !important;
    }

    .main-content .card-header,
    .main-content .modal-header {
        background: transparent !important;
        color: var(--text-color, #202124) !important;
        border-bottom: 1px solid var(--border-color, #e8eaed) !important;
        font-weight: 500;
    }

    .main-content .card-body,
    .main-content .modal-body { color: var(--text-color, #202124); }

    .main-content .card-header,
    .main-content .card-title {
        color: var(--text-color, #202124) !important;
        font-size: 16px !important;
        font-weight: 500 !important;
        line-height: 1.4;
        text-align: left !important;
    }

    .main-content .card-title {
        margin: 0 0 16px !important;
    }

    .main-content .card:not([style*="padding: 0"]):not(:has(.card-header, .card-body)) > .card-title {
        margin: -20px -20px 18px !important;
        padding: 15px 20px !important;
        border-bottom: 1px solid var(--border-color, #e8eaed);
    }

    .main-content .card-header {
        min-height: 54px;
        padding: 14px 20px !important;
        border-radius: 12px 12px 0 0 !important;
    }

    .main-content .card-body { padding: 20px !important; }

    .main-content .filter-section,
    .main-content .inline-form-section {
        background: var(--card-bg, #fff) !important;
        border: 1px solid var(--border-color, #dadce0) !important;
        border-radius: 12px !important;
        box-shadow: 0 1px 3px rgba(60, 64, 67, .1);
    }

    .main-content .stat-card {
        background: var(--card-bg, #fff) !important;
        border: 1px solid var(--border-color, #dadce0) !important;
        border-radius: 12px !important;
        box-shadow: 0 1px 3px rgba(60, 64, 67, .1) !important;
        padding: 20px !important;
    }

    .main-content .stat-card:hover {
        box-shadow: 0 2px 8px rgba(60, 64, 67, .16) !important;
        transform: translateY(-1px);
    }

    .main-content .card[style*="background: rgba(255, 107, 53"] {
        background: #1a73e8 !important;
        border-color: #1a73e8 !important;
        box-shadow: 0 2px 8px rgba(26, 115, 232, .2) !important;
        color: #fff !important;
    }

    .main-content .card[style*="background: rgba(255, 107, 53"] .card-title,
    .main-content .card[style*="background: rgba(255, 107, 53"] h1,
    .main-content .card[style*="background: rgba(255, 107, 53"] h2,
    .main-content .card[style*="background: rgba(255, 107, 53"] h3,
    .main-content .card[style*="background: rgba(255, 107, 53"] p,
    .main-content .card[style*="background: rgba(255, 107, 53"] span {
        color: #fff !important;
    }

    .main-content label,
    .main-content .form-label,
    .main-content .form-check-label {
        color: var(--text-color, #3c4043);
        font-weight: 500;
    }

    .main-content .form-control,
    .main-content .form-select,
    .main-content input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
    .main-content select,
    .main-content textarea,
    .modal .form-control,
    .modal .form-select {
        border: 1px solid var(--border-color, #dadce0) !important;
        border-radius: 8px !important;
        background-color: var(--form-field-bg, var(--card-bg, #fff)) !important;
        color: var(--text-color, #202124) !important;
        box-shadow: none !important;
    }

    .main-content .form-control:focus,
    .main-content .form-select:focus,
    .main-content input:focus,
    .main-content select:focus,
    .main-content textarea:focus,
    .modal .form-control:focus,
    .modal .form-select:focus {
        border-color: #1a73e8 !important;
        box-shadow: 0 0 0 2px rgba(26, 115, 232, .14) !important;
        outline: none;
    }

    .main-content .btn,
    .main-content button[type="submit"],
    .main-content button[type="button"],
    .modal .btn,
    .modal button[type="submit"],
    .modal button[type="button"] {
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
    .modal .btn-primary,
    .modal button[type="submit"]:not(.btn) {
        background: #1a73e8 !important;
        border-color: #1a73e8 !important;
        color: #fff !important;
    }

    .main-content .btn-primary:hover,
    .main-content button[type="submit"]:not(.btn):hover,
    .modal .btn-primary:hover,
    .modal button[type="submit"]:not(.btn):hover {
        background: #1765cc !important;
        border-color: #1765cc !important;
        box-shadow: 0 1px 3px rgba(60, 64, 67, .25) !important;
    }

    .main-content .btn-secondary,
    .main-content .btn-outline-secondary,
    .main-content button[type="button"]:not(.btn),
    .modal .btn-secondary,
    .modal .btn-outline-secondary,
    .modal button[type="button"]:not(.btn) {
        background: var(--card-bg, #fff) !important;
        border-color: var(--border-color, #dadce0) !important;
        color: var(--text-color, #3c4043) !important;
    }

    .main-content .btn-secondary:hover,
    .main-content .btn-outline-secondary:hover,
    .modal .btn-secondary:hover,
    .modal .btn-outline-secondary:hover {
        background: rgba(95, 99, 104, .08) !important;
    }

    .main-content .btn-outline-primary,
    .modal .btn-outline-primary {
        background: var(--card-bg, #fff) !important;
        border-color: var(--border-color, #dadce0) !important;
        color: #1a73e8 !important;
    }

    .main-content .btn-outline-primary:hover,
    .modal .btn-outline-primary:hover {
        background: rgba(26, 115, 232, .06) !important;
        border-color: #aecbfa !important;
    }

    .main-content .btn-danger,
    .main-content .btn-outline-danger,
    .modal .btn-danger,
    .modal .btn-outline-danger {
        background: var(--card-bg, #fff) !important;
        border-color: var(--border-color, #dadce0) !important;
        color: #b3261e !important;
    }

    .main-content .btn-danger:hover,
    .main-content .btn-outline-danger:hover,
    .modal .btn-danger:hover,
    .modal .btn-outline-danger:hover { background: rgba(217, 48, 37, .08) !important; }

    .main-content .btn-sm,
    .modal .btn-sm {
        min-height: 32px;
        padding: 5px 12px !important;
        border-radius: 16px !important;
        font-size: 13px !important;
    }

    .main-content table,
    .modal table {
        color: var(--text-color, #202124);
        border-color: var(--border-color, #e8eaed);
    }

    .main-content table thead th,
    .modal table thead th {
        background: rgba(95, 99, 104, .04);
        color: var(--secondary-color, #5f6368);
        border-bottom-color: var(--border-color, #dadce0);
        font-size: 12px;
        font-weight: 500;
    }

    .main-content table td,
    .modal table td {
        border-color: var(--border-color, #e8eaed);
        color: var(--text-color, #3c4043);
    }

    .main-content .table-responsive,
    .main-content .table-container { border-radius: 8px; }
    .main-content .alert,
    .modal .alert { border-radius: 8px; }

    .dark-mode .main-content .card-header,
    .dark-mode .main-content .modal-header {
        background: transparent !important;
        color: #e8eaed !important;
    }

    .dark-mode .main-content .btn-outline-primary,
    .dark-mode .modal .btn-outline-primary {
        color: #8ab4f8 !important;
        border-color: #5f6368 !important;
    }

    .dark-mode .main-content table thead th,
    .dark-mode .modal table thead th {
        background: rgba(255, 255, 255, .04);
        color: #bdc1c6;
    }

    @media (min-width: 769px) {
        .main-content .btn,
        .main-content button[type="submit"],
        .main-content button[type="button"],
        .modal .btn,
        .modal button[type="submit"],
        .modal button[type="button"] {
            width: auto !important;
            max-width: 100%;
            flex: 0 0 auto !important;
            justify-self: start;
            white-space: nowrap;
        }

        .main-content .action-buttons .btn,
        .main-content .d-grid > .btn,
        .main-content .d-grid > button,
        .main-content .card-header .btn,
        .main-content .card-title .btn {
            width: auto !important;
            flex: 0 0 auto !important;
        }
    }

    @media (max-width: 768px) {
        .header-left { gap: 4px; }
        .menu-btn { width: 40px; height: 40px; padding: 8px; }
        .header-right { gap: 0; }
        .header-action { width: 32px; height: 36px; }
        .profile-menu > summary { width: 36px; height: 36px; }
        .profile-popover .mobile-theme-toggle { display: flex; }
    }
</style>

<script>
    function toggleSchoolDarkMode() {
        document.body.classList.toggle('dark-mode');
        const darkModeEnabled = document.body.classList.contains('dark-mode');
        localStorage.setItem('darkMode', darkModeEnabled ? 'true' : 'false');
        const themeIcon = document.querySelector('.mobile-theme-toggle .material-symbols-outlined');
        if (themeIcon) themeIcon.textContent = darkModeEnabled ? 'light_mode' : 'dark_mode';
    }

    if (localStorage.getItem('darkMode') === 'true') {
        document.body.classList.add('dark-mode');
        const themeIcon = document.querySelector('.mobile-theme-toggle .material-symbols-outlined');
        if (themeIcon) themeIcon.textContent = 'light_mode';
    }
</script>
