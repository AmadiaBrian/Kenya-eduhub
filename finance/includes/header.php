<?php
$finance_header_name = $_SESSION['finance_manager_name'] ?? 'Finance Manager';
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
<style>
    :root { --finance-header-height: 64px; --finance-sidebar-width: 256px; --bg-color: #F0F4F9; }
    body:not(.dark-mode) { background: #F0F4F9 !important; }
    body:not(.dark-mode) .main-content input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]):not([type="file"]),
    body:not(.dark-mode) .main-content select,
    body:not(.dark-mode) .main-content textarea {
        background-color: #F0F4F9 !important;
    }
    body:not(.dark-mode) .main-content input::placeholder,
    body:not(.dark-mode) .main-content textarea::placeholder { color: #6b7280; opacity: 1; }
    .finance-header {
        position: fixed !important; inset: 0 0 auto 0; height: var(--finance-header-height);
        display: flex; align-items: center; gap: 12px; padding: 0 24px;
        background: var(--bg-color, #f8f9fa); border-bottom: 1px solid #dadce0;
        z-index: 1000;
    }
    .finance-header-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .finance-menu-btn {
        display: inline-flex; align-items: center; justify-content: center; flex: 0 0 44px;
        width: 44px; height: 44px; padding: 10px; border: 0; border-radius: 50%;
        color: #5f6368; background: transparent; cursor: pointer;
    }
    .finance-menu-btn:hover { background: #e8eaed; }
    .finance-menu-icon { width: 22px; display: flex; flex-direction: column; align-items: flex-start; gap: 4px; }
    .finance-menu-icon span { display: block; height: 2px; border-radius: 2px; background: currentColor; }
    .finance-menu-icon span:nth-child(1) { width: 22px; }
    .finance-menu-icon span:nth-child(2) { width: 16px; }
    .finance-menu-icon span:nth-child(3) { width: 10px; }
    .finance-header .kenya-eduhub-logo-unique-2026 { justify-content: flex-start; gap: 7px; }
    .finance-header .kenya-eduhub-logo-circle-unique-2026 { width: 36px; height: 36px; font-size: 17px; }
    .finance-header .kenya-eduhub-logo-k-unique-2026 { font-size: 21px; }
    .finance-header .kenya-eduhub-logo-e-unique-2026 { font-size: 17px; }
    .finance-header .kenya-eduhub-logo-text-unique-2026 { font-size: 18px; }
    .finance-header-right { margin-left: auto; display: flex; align-items: center; gap: 6px; }
    .finance-header-action, .finance-profile-menu > summary {
        display: inline-flex; align-items: center; justify-content: center;
        width: 40px; height: 40px; border: 0; border-radius: 50%;
        background: transparent; color: #5f6368; text-decoration: none; cursor: pointer;
    }
    .finance-header-action:hover, .finance-profile-menu > summary:hover { background: #e8eaed; color: #202124; }
    .finance-header-action .material-symbols-outlined { font-size: 22px; }
    .finance-profile-menu { position: relative; }
    .finance-profile-menu > summary { list-style: none; }
    .finance-profile-menu > summary::-webkit-details-marker { display: none; }
    .finance-avatar { width: 32px; height: 32px; display: grid; place-items: center; border-radius: 50%; background: #ff6b35; color: #fff; font-weight: 600; }
    .finance-profile-popover {
        position: absolute; top: calc(100% + 8px); right: 0; width: 190px; padding: 8px;
        background: #fff; border: 1px solid #dadce0; border-radius: 12px;
        box-shadow: 0 4px 16px rgba(60,64,67,.2); z-index: 1100;
    }
    .finance-profile-popover a {
        display: flex; align-items: center; gap: 12px; padding: 10px 12px;
        border-radius: 8px; color: #3c4043; text-decoration: none; font-size: 14px;
    }
    .finance-profile-popover a:hover { background: #f1f3f4; }
    .finance-profile-popover .finance-logout { margin-top: 4px; padding-top: 12px; border-top: 1px solid #e8eaed; }
    body .main-content { margin-left: var(--finance-sidebar-width); margin-top: var(--finance-header-height); transition: margin-left .25s ease; }
    body .main-content.expanded { margin-left: 0; }
    @media (max-width: 768px) {
        .finance-header { padding: 0 12px; }
        .finance-header-left { gap: 4px; }
        .finance-menu-btn { flex-basis: 40px; width: 40px; height: 40px; }
        .finance-header-right { gap: 2px; }
        .finance-header-action, .finance-profile-menu > summary { width: 36px; height: 36px; }
        .finance-header .kenya-eduhub-logo-text-unique-2026 { font-size: 16px; }
        body .main-content { margin-left: 0; margin-top: var(--finance-header-height); }
    }
</style>
<header class="header finance-header">
    <div class="finance-header-left">
        <button class="menu-btn finance-menu-btn" type="button" onclick="toggleFinanceSidebar()" aria-label="Toggle sidebar">
            <span class="finance-menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>
        </button>
        <?php require dirname(__DIR__, 2) . '/includes/logo.php'; ?>
    </div>
    <div class="finance-header-right">
        <a class="finance-header-action" href="reminders" aria-label="Notifications" title="Payment reminders">
            <span class="material-symbols-outlined" aria-hidden="true">notifications</span>
        </a>
        <a class="finance-header-action" href="settings" aria-label="Settings" title="Settings">
            <span class="material-symbols-outlined" aria-hidden="true">settings</span>
        </a>
        <a class="finance-header-action" href="support" aria-label="Support" title="Support">
            <span class="material-symbols-outlined" aria-hidden="true">help_outline</span>
        </a>
        <details class="finance-profile-menu">
            <summary aria-label="Open account menu" title="Account menu"><span class="finance-avatar" aria-hidden="true"><?php echo htmlspecialchars(strtoupper(substr($finance_header_name, 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span></summary>
            <nav class="finance-profile-popover" aria-label="Finance account">
                <a href="profile"><span class="material-symbols-outlined" aria-hidden="true">person</span>Profile</a>
                <a href="settings"><span class="material-symbols-outlined" aria-hidden="true">settings</span>Settings</a>
                <a class="finance-logout" href="logout"><span class="material-symbols-outlined" aria-hidden="true">logout</span>Log out</a>
            </nav>
        </details>
    </div>
</header>
<script>
    function toggleFinanceSidebar() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        if (!sidebar || !mainContent) return;
        if (window.innerWidth <= 768) {
            sidebar.classList.toggle('show');
        } else {
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
        }
    }
</script>
