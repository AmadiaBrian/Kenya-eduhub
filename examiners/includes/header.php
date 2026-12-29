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
        <a class="header-action" href="messages" aria-label="Notifications" title="Notifications"><i class="fas fa-bell" aria-hidden="true"></i></a>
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
