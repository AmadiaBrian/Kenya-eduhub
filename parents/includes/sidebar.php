<?php
// Parent sidebar navigation.
$active_page = $active_page ?? '';
$parent_sidebar_groups = [
    [
        'label' => 'Learning',
        'links' => [
            ['page' => 'children', 'href' => 'children', 'icon' => 'family_restroom', 'label' => 'My Children'],
            ['page' => 'performance', 'href' => 'performance', 'icon' => 'trending_up', 'label' => 'Performance'],
            ['page' => 'results', 'href' => 'results', 'icon' => 'school', 'label' => 'Results'],
            ['page' => 'attendance', 'href' => 'attendance', 'icon' => 'fact_check', 'label' => 'Attendance'],
            ['page' => 'assignments', 'href' => 'assignments', 'icon' => 'assignment', 'label' => 'Assignments'],
            ['page' => 'calendar', 'href' => 'calendar', 'icon' => 'calendar_month', 'label' => 'Calendar'],
            ['page' => 'meetings', 'href' => 'meetings', 'icon' => 'video_call', 'label' => 'Live Meetings']
        ]
    ],
    [
        'label' => 'Messages',
        'links' => [
            ['page' => 'messages', 'href' => 'messages', 'icon' => 'notifications', 'label' => 'Messages']
        ]
    ],
    [
        'label' => 'Finance',
        'links' => [
            ['page' => 'fees', 'href' => 'fees', 'icon' => 'payments', 'label' => 'Fee Payments'],
            ['page' => 'fines', 'href' => 'fines', 'icon' => 'menu_book', 'label' => 'Library Fines']
        ]
    ],
    [
        'label' => 'Account',
        'links' => [
            ['page' => 'profile', 'href' => 'profile', 'icon' => 'person', 'label' => 'Profile'],
            ['page' => 'help', 'href' => 'help', 'icon' => 'help_outline', 'label' => 'Support']
        ]
    ]
];
?>

<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

<aside class="sidebar" id="sidebar" aria-label="Parent navigation">
    <div class="sidebar-section">
        <a class="nav-link sidebar-dashboard<?php echo $active_page === 'dashboard' ? ' active' : ''; ?>" href="dashboard"<?php echo $active_page === 'dashboard' ? ' aria-current="page"' : ''; ?>>
            <span class="material-symbols-outlined" aria-hidden="true">dashboard</span>Dashboard
        </a>

        <?php foreach ($parent_sidebar_groups as $group): ?>
            <details class="sidebar-group" open>
                <summary class="sidebar-title">
                    <span><?php echo htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="material-symbols-outlined chevron" aria-hidden="true">expand_more</span>
                </summary>
                <div class="sidebar-links">
                    <?php foreach ($group['links'] as $link): ?>
                        <a class="nav-link<?php echo $active_page === $link['page'] ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $active_page === $link['page'] ? ' aria-current="page"' : ''; ?>>
                            <span class="material-symbols-outlined" aria-hidden="true"><?php echo htmlspecialchars($link['icon'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>

        <div class="sidebar-logout">
            <a class="nav-link" href="logout">
                <span class="material-symbols-outlined" aria-hidden="true">logout</span>Log out
            </a>
        </div>
    </div>
</aside>

<style>
    :root {
        --sidebar-width: 256px;
        --header-height: 64px;
        --sidebar-bg: #F0F4F9;
        --border-color: #e8eaed;
        --primary-color: #1a73e8;
    }

    .sidebar {
        position: fixed;
        top: var(--header-height);
        left: 0;
        width: var(--sidebar-width);
        height: calc(100vh - var(--header-height));
        background: var(--sidebar-bg);
        overflow-y: auto;
        transition: transform 0.3s ease;
        z-index: 999;
        border-right: 1px solid var(--border-color);
        scrollbar-width: none;
        -ms-overflow-style: none;
    }

    .sidebar::-webkit-scrollbar { display: none; }
    .sidebar.collapsed { transform: translateX(-256px); }
    .sidebar-section { padding: 12px 0 24px; }
    .sidebar-dashboard { margin-bottom: 8px; }

    .sidebar-group {
        position: relative;
        margin: 0 0 4px;
        padding-top: 8px;
    }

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
    .sidebar-title:focus-visible { outline: 2px solid var(--primary-color); outline-offset: -2px; }
    .sidebar-title .chevron { font-size: 20px; transition: transform .2s ease; }
    .sidebar-group[open] .sidebar-title .chevron { transform: rotate(180deg); }
    .sidebar-links { padding: 2px 0 8px; }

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
        text-align: left;
        text-decoration: none;
        transition: background .2s, color .2s;
        font-size: 14px;
        font-weight: 400;
    }

    .nav-link:hover { background: #e8eaed; color: #202124; }
    .nav-link.active { background: #d3e3fd; color: #0842a0; font-weight: 500; }
    .nav-link .material-symbols-outlined { flex: 0 0 24px; margin-right: 20px; font-size: 20px; color: inherit; text-align: center; }
    .sidebar-logout { position: relative; margin-top: 4px; padding-top: 8px; }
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
        if (!sidebar) return;

        if (window.innerWidth <= 768) {
            sidebar.classList.toggle('show');
        } else {
            sidebar.classList.toggle('collapsed');
            if (mainContent) mainContent.classList.toggle('expanded');
        }
    }
</script>
