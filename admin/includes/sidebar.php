<?php
// Admin Sidebar Include
// Set $active_page variable before including to highlight the active link
// Set $in_subdirectory to true if called from schools subdirectory

// Get admin base path from current request
$request_uri = $_SERVER['REQUEST_URI'];
$path_parts = parse_url($request_uri, PHP_URL_PATH);
// Find the admin directory in the path
$admin_pos = strpos($path_parts, '/admin/');
if ($admin_pos !== false) {
    $admin_base = substr($path_parts, 0, $admin_pos + 6); // +6 for '/admin'
} else {
    $admin_base = '/admin';
}
?>

<!-- Google Material Symbols -->
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-section">
        <a class="nav-link sidebar-dashboard <?php echo ($active_page ?? '') === 'dashboard' ? 'active' : ''; ?>" href="<?php echo $admin_base; ?>/dashboard">
            <span class="material-symbols-outlined" aria-hidden="true">dashboard</span>Dashboard
        </a>

        <details class="sidebar-group" open>
            <summary class="sidebar-title"><span>Resources</span><span class="material-symbols-outlined chevron" aria-hidden="true">expand_more</span></summary>
            <div class="sidebar-links">
                <a class="nav-link <?php echo ($active_page ?? '') === 'my-resources' ? 'active' : ''; ?>" href="<?php echo $admin_base; ?>/dashboard?section=resources"><span class="material-symbols-outlined" aria-hidden="true">menu_book</span>My Resources</a>
                <a class="nav-link <?php echo ($active_page ?? '') === 'upload' ? 'active' : ''; ?>" href="<?php echo $admin_base; ?>/dashboard?section=upload"><span class="material-symbols-outlined" aria-hidden="true">upload</span>Upload Resource</a>
                <a class="nav-link <?php echo ($active_page ?? '') === 'resources' ? 'active' : ''; ?>" href="<?php echo $admin_base; ?>/resources"><span class="material-symbols-outlined" aria-hidden="true">library_books</span>All Resources</a>
            </div>
        </details>

        <details class="sidebar-group" open>
            <summary class="sidebar-title"><span>Administration</span><span class="material-symbols-outlined chevron" aria-hidden="true">expand_more</span></summary>
            <div class="sidebar-links">
                <a class="nav-link <?php echo ($active_page ?? '') === 'schools' ? 'active' : ''; ?>" href="<?php echo $admin_base; ?>/schools"><span class="material-symbols-outlined" aria-hidden="true">school</span>Schools</a>
                <a class="nav-link <?php echo ($active_page ?? '') === 'school-accounts' ? 'active' : ''; ?>" href="<?php echo $admin_base; ?>/school-accounts"><span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span>School Accounts</a>
                <a class="nav-link <?php echo ($active_page ?? '') === 'users' ? 'active' : ''; ?>" href="<?php echo $admin_base; ?>/users"><span class="material-symbols-outlined" aria-hidden="true">people</span>Users</a>
            </div>
        </details>

        <details class="sidebar-group" open>
            <summary class="sidebar-title"><span>Insights</span><span class="material-symbols-outlined chevron" aria-hidden="true">expand_more</span></summary>
            <div class="sidebar-links">
                <a class="nav-link <?php echo ($active_page ?? '') === 'transaction-rates' ? 'active' : ''; ?>" href="<?php echo $admin_base; ?>/transaction-rates"><span class="material-symbols-outlined" aria-hidden="true">percent</span>Transaction Rates</a>
                <a class="nav-link <?php echo ($active_page ?? '') === 'reports' ? 'active' : ''; ?>" href="<?php echo $admin_base; ?>/reports"><span class="material-symbols-outlined" aria-hidden="true">bar_chart</span>Reports</a>
                <a class="nav-link <?php echo ($active_page ?? '') === 'logs' ? 'active' : ''; ?>" href="<?php echo $admin_base; ?>/logs"><span class="material-symbols-outlined" aria-hidden="true">description</span>Logs</a>
                <a class="nav-link <?php echo ($active_page ?? '') === 'messages' ? 'active' : ''; ?>" href="<?php echo $admin_base; ?>/messages"><span class="material-symbols-outlined" aria-hidden="true">notifications</span>Messages</a>
            </div>
        </details>

        <details class="sidebar-group" open>
            <summary class="sidebar-title"><span>Settings</span><span class="material-symbols-outlined chevron" aria-hidden="true">expand_more</span></summary>
            <div class="sidebar-links">
                <a class="nav-link <?php echo ($active_page ?? '') === 'settings' ? 'active' : ''; ?>" href="<?php echo $admin_base; ?>/settings"><span class="material-symbols-outlined" aria-hidden="true">settings</span>Settings</a>
            </div>
        </details>

        <div class="sidebar-logout">
            <a class="nav-link" href="<?php echo $admin_base; ?>/logout"><span class="material-symbols-outlined" aria-hidden="true">logout</span>Log out</a>
        </div>
    </div>
</aside>

<style>
    :root {
        --sidebar-width: 256px;
        --header-height: 64px;
    }

    .sidebar {
        position: fixed;
        top: var(--header-height);
        left: 0;
        width: var(--sidebar-width);
        height: calc(100vh - var(--header-height));
        background: var(--bg-color, #F0F4F9);
        border-right: 1px solid var(--border-color, #e8eaed);
        overflow-y: auto;
        transition: transform 0.3s ease;
        z-index: 999;
        scrollbar-width: none;
        -ms-overflow-style: none;
    }

    .sidebar::-webkit-scrollbar { display: none; }

    .sidebar.collapsed {
        transform: translateX(-256px);
    }

    @media (max-width: 768px) {
        .sidebar {
            transform: translateX(-256px);
        }

        .sidebar.show {
            transform: translateX(0);
        }
    }

    .sidebar-section { padding: 12px 0 24px; }
    .sidebar-dashboard { margin-bottom: 8px; }
    .sidebar-group { position: relative; margin: 0 0 4px; padding-top: 8px; }
    .sidebar-group::before,
    .sidebar-logout::before {
        content: "";
        display: block;
        height: 1px;
        margin: 0 16px 8px;
        background: #dadce0;
    }

    .sidebar-title {
        min-height: 40px;
        padding: 8px 20px 8px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: #5f6368;
        font-size: 12px;
        font-weight: 500;
        letter-spacing: .5px;
        text-transform: uppercase;
        cursor: pointer;
        list-style: none;
        user-select: none;
    }

    .sidebar-title::-webkit-details-marker { display: none; }
    .sidebar-title:hover { background: #e8eaed; }
    .sidebar-title:focus-visible { outline: 2px solid var(--primary-color, #1a73e8); outline-offset: -2px; }
    .sidebar-title .chevron { font-size: 20px; transition: transform .2s ease; }
    .sidebar-group[open] .sidebar-title .chevron { transform: rotate(180deg); }
    .sidebar-links { padding: 2px 0 8px; }
    .sidebar-logout { position: relative; margin-top: 4px; padding-top: 8px; }

    .nav-link {
        display: flex;
        align-items: center;
        min-height: 40px;
        width: calc(100% - 12px);
        margin: 2px 12px 2px 0;
        padding: 8px 16px 8px 24px;
        border: 0;
        border-radius: 0 24px 24px 0;
        background: none;
        color: #5f6368;
        text-decoration: none;
        transition: background 0.2s, color 0.2s;
        font-size: 14px;
        font-weight: 400;
    }

    .nav-link:hover {
        background: #f1f3f4;
    }

    .nav-link.active {
        background: #d3e3fd;
        color: #0842a0;
        font-weight: 500;
    }

    .nav-link .material-symbols-outlined {
        flex: 0 0 24px;
        margin-right: 20px;
        font-size: 20px;
        width: 24px;
        text-align: center;
    }

    .dark-mode .sidebar {
        background: var(--bg-color, #1a1a1a);
        border-right-color: var(--border-color, #2a2a2a);
    }

    .dark-mode .nav-link {
        color: #e8eaed;
    }

    .dark-mode .nav-link:hover {
        background: rgba(255, 255, 255, 0.05);
    }

    .dark-mode .nav-link.active {
        background: rgba(138, 180, 248, 0.18);
        color: #8ab4f8;
    }

    .dark-mode .sidebar-title { color: #bdc1c6; }
    .dark-mode .sidebar-group::before,
    .dark-mode .sidebar-logout::before { background: #3c4043; }
    .dark-mode .sidebar-title:hover { background: rgba(255, 255, 255, 0.05); }
    .dark-mode .nav-link:hover { background: rgba(255, 255, 255, 0.05); }
    .sidebar-logout .nav-link .material-symbols-outlined { color: #d93025; }

    @media (max-width: 768px) {
        .sidebar { transform: translateX(-256px); }
        .sidebar.show { transform: translateX(0); }
    }
</style>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');

        if (window.innerWidth <= 768) {
            sidebar.classList.toggle('show');
        } else {
            sidebar.classList.toggle('collapsed');
            if (mainContent) {
                mainContent.classList.toggle('expanded');
            }
        }
    }

    function toggleDarkMode() {
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
    }

    // Load dark mode preference
    if (localStorage.getItem('darkMode') === 'true') {
        document.body.classList.add('dark-mode');
    }
</script>
