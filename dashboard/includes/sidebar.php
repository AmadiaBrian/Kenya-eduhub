<?php
$dashboardCurrentPage = $current_page ?? '';
?>
<aside class="sidebar dashboard-sidebar" id="sidebar" aria-label="Dashboard navigation">
    <section class="dashboard-sidebar-section">
        <h2 class="dashboard-sidebar-title">Overview</h2>
        <nav class="dashboard-sidebar-links" aria-label="Overview">
            <a class="nav-link dashboard-sidebar-link <?php echo $dashboardCurrentPage === 'dashboard' ? 'active' : ''; ?>" href="dashboard" <?php echo $dashboardCurrentPage === 'dashboard' ? 'aria-current="page"' : ''; ?>>
                <span class="material-symbols-outlined dashboard-sidebar-icon" aria-hidden="true">dashboard</span>Dashboard
            </a>
        </nav>
    </section>

    <section class="dashboard-sidebar-section">
        <h2 class="dashboard-sidebar-title">Messages</h2>
        <nav class="dashboard-sidebar-links" aria-label="Messages">
            <a class="nav-link dashboard-sidebar-link <?php echo $dashboardCurrentPage === 'messages' ? 'active' : ''; ?>" href="messages" <?php echo $dashboardCurrentPage === 'messages' ? 'aria-current="page"' : ''; ?>>
                <span class="material-symbols-outlined dashboard-sidebar-icon" aria-hidden="true">notifications</span>Messages
            </a>
        </nav>
    </section>

    <section class="dashboard-sidebar-section">
        <h2 class="dashboard-sidebar-title">Resources</h2>
        <nav class="dashboard-sidebar-links" aria-label="Resources">
            <a class="nav-link dashboard-sidebar-link <?php echo $dashboardCurrentPage === 'resources' ? 'active' : ''; ?>" href="?section=resources" <?php echo $dashboardCurrentPage === 'resources' ? 'aria-current="page"' : ''; ?>>
                <span class="material-symbols-outlined dashboard-sidebar-icon" aria-hidden="true">menu_book</span>My Resources
            </a>
            <a class="nav-link dashboard-sidebar-link <?php echo $dashboardCurrentPage === 'upload' ? 'active' : ''; ?>" href="?section=upload" <?php echo $dashboardCurrentPage === 'upload' ? 'aria-current="page"' : ''; ?>>
                <span class="material-symbols-outlined dashboard-sidebar-icon" aria-hidden="true">upload</span>Upload Resource
            </a>
            <a class="nav-link dashboard-sidebar-link" href="https://sites.google.com/view/noteselectricalengineering/home" target="_blank" rel="noopener noreferrer">
                <span class="material-symbols-outlined dashboard-sidebar-icon" aria-hidden="true">open_in_new</span>More Resources
            </a>
        </nav>
    </section>

    <section class="dashboard-sidebar-section">
        <h2 class="dashboard-sidebar-title">Account</h2>
        <nav class="dashboard-sidebar-links" aria-label="Account">
            <a class="nav-link dashboard-sidebar-link <?php echo $dashboardCurrentPage === 'profile' ? 'active' : ''; ?>" href="profile" <?php echo $dashboardCurrentPage === 'profile' ? 'aria-current="page"' : ''; ?>>
                <span class="material-symbols-outlined dashboard-sidebar-icon" aria-hidden="true">person</span>Profile
            </a>
            <a class="nav-link dashboard-sidebar-link <?php echo $dashboardCurrentPage === 'settings' ? 'active' : ''; ?>" href="settings" <?php echo $dashboardCurrentPage === 'settings' ? 'aria-current="page"' : ''; ?>>
                <span class="material-symbols-outlined dashboard-sidebar-icon" aria-hidden="true">settings</span>Settings
            </a>
            <a class="nav-link dashboard-sidebar-link <?php echo $dashboardCurrentPage === 'help' ? 'active' : ''; ?>" href="help" <?php echo $dashboardCurrentPage === 'help' ? 'aria-current="page"' : ''; ?>>
                <span class="material-symbols-outlined dashboard-sidebar-icon" aria-hidden="true">help_outline</span>Support
            </a>
        </nav>
    </section>

    <div class="dashboard-sidebar-footer">
        <a class="nav-link dashboard-sidebar-link dashboard-sidebar-logout" href="../auth/logout">
            <span class="material-symbols-outlined dashboard-sidebar-icon" aria-hidden="true">logout</span>Log out
        </a>
    </div>
</aside>

<style id="dashboard-sidebar-style">
    .dashboard-sidebar {
        display: flex;
        flex-direction: column;
        padding: 8px 0 12px;
        background: var(--bg-color, #f0f4f9);
        border-right: 1px solid var(--border-color, #dadce0);
    }

    .dashboard-sidebar-section {
        padding: 8px 0 10px;
    }

    .dashboard-sidebar-section + .dashboard-sidebar-section {
        border-top: 1px solid var(--border-color, #dadce0);
        margin-top: 4px;
        padding-top: 12px;
    }

    .dashboard-sidebar-title {
        margin: 0;
        padding: 5px 20px 8px 24px;
        color: var(--secondary-color, #5f6368);
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .55px;
        line-height: 18px;
        text-align: left;
        text-transform: uppercase;
    }

    .dashboard-sidebar-links { padding: 0 0 2px; }

    .dashboard-sidebar .dashboard-sidebar-link {
        width: calc(100% - 12px);
        min-height: 42px;
        margin: 2px 12px 2px 0;
        padding: 9px 16px 9px 24px;
        display: flex;
        align-items: center;
        gap: 18px;
        border: 0;
        border-radius: 0 22px 22px 0;
        background: transparent;
        color: var(--secondary-color, #5f6368);
        font-size: 14px;
        line-height: 20px;
        text-decoration: none;
        transition: background .15s ease, color .15s ease;
    }

    .dashboard-sidebar .dashboard-sidebar-link:hover,
    .dashboard-sidebar .dashboard-sidebar-link:focus-visible {
        background: rgba(60, 64, 67, .08);
        color: var(--text-color, #202124);
        outline: none;
    }

    .dashboard-sidebar .dashboard-sidebar-link.active {
        background: #d3e3fd;
        color: #0842a0;
        font-weight: 600;
    }

    .dashboard-sidebar-icon {
        flex: 0 0 22px;
        width: 22px;
        margin: 0;
        color: inherit;
        font-size: 20px;
        text-align: center;
    }

    .dashboard-sidebar-footer {
        margin-top: auto;
        padding-top: 8px;
        border-top: 1px solid var(--border-color, #dadce0);
    }

    .dashboard-sidebar .dashboard-sidebar-logout { color: #d93025; }
    .dashboard-sidebar .dashboard-sidebar-logout:hover { background: rgba(217, 48, 37, .08); color: #b3261e; }

    .dark-mode .dashboard-sidebar .dashboard-sidebar-link.active {
        background: rgba(138, 180, 248, .18);
        color: #a8c7fa;
    }

    .dark-mode .dashboard-sidebar .dashboard-sidebar-title {
        color: var(--secondary-color, #c4c7c5);
        text-align: left;
    }

    @media (max-width: 768px) {
        .dashboard-sidebar { padding-top: 8px; }
        .dashboard-sidebar-section { padding-bottom: 8px; }
    }
</style>
