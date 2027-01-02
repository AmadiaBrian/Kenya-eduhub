<?php
$sidebar_groups = [
    [
        'label' => 'People',
        'links' => [
            ['page' => 'employees', 'href' => 'employees', 'icon' => 'badge', 'label' => 'Employees'],
            ['page' => 'students', 'href' => 'students', 'icon' => 'school', 'label' => 'Students'],
            ['page' => 'teachers', 'href' => 'teachers', 'icon' => 'person', 'label' => 'Teachers'],
            ['page' => 'parents', 'href' => 'parents', 'icon' => 'family_restroom', 'label' => 'Parents']
        ]
    ],
    [
        'label' => 'Academics',
        'links' => [
            ['page' => 'promotions', 'href' => 'promotions', 'icon' => 'trending_up', 'label' => 'Promotions'],
            ['page' => 'classes', 'href' => 'classes', 'icon' => 'class', 'label' => 'Classes'],
            ['page' => 'streams', 'href' => 'streams', 'icon' => 'layers', 'label' => 'Streams'],
            ['page' => 'subjects', 'href' => 'subjects', 'icon' => 'menu_book', 'label' => 'Subjects'],
            ['page' => 'exam-types', 'href' => 'exam-types', 'icon' => 'assignment', 'label' => 'Exam Types'],
            ['page' => 'timetable', 'href' => 'timetable', 'icon' => 'schedule', 'label' => 'Timetable'],
            ['page' => 'grading', 'href' => 'grading', 'icon' => 'bar_chart', 'label' => 'Grading'],
            ['page' => 'performance', 'href' => 'performance', 'icon' => 'trending_up', 'label' => 'Performance'],
            ['page' => 'results', 'href' => 'results', 'icon' => 'fact_check', 'label' => 'Results'],
            ['page' => 'attendance', 'href' => 'attendance', 'icon' => 'event_available', 'label' => 'Attendance'],
            ['page' => 'calendar', 'href' => 'calendar', 'icon' => 'calendar_month', 'label' => 'Calendar']
        ]
    ],
    [
        'label' => 'Finance',
        'links' => [
            ['page' => 'fees', 'href' => 'fees', 'icon' => 'payments', 'label' => 'Fees'],
            ['page' => 'payroll', 'href' => 'payroll', 'icon' => 'account_balance', 'label' => 'Payroll'],
            ['page' => 'invoices', 'href' => 'invoices', 'icon' => 'receipt_long', 'label' => 'Invoices'],
            ['page' => 'account', 'href' => 'account', 'icon' => 'account_balance_wallet', 'label' => 'Account Balance'],
            ['page' => 'finance-managers', 'href' => 'finance-managers', 'icon' => 'badge', 'label' => 'Finance Managers']
        ]
    ],
    [
        'label' => 'School Operations',
        'links' => [
            ['page' => 'meetings', 'href' => 'meetings', 'icon' => 'video_call', 'label' => 'Live Meetings'],
            ['page' => 'messages', 'href' => 'messages', 'icon' => 'notifications', 'label' => 'Messages'],
            ['page' => 'disciplinary', 'href' => 'disciplinary', 'icon' => 'gavel', 'label' => 'Disciplinary'],
            ['page' => 'disciplinary-action-types', 'href' => 'disciplinary-action-types', 'icon' => 'rule', 'label' => 'Disciplinary Types'],
            ['page' => 'duty-assignments', 'href' => 'duty-assignments', 'icon' => 'task_alt', 'label' => 'Duty Assignments'],
            ['page' => 'librarians', 'href' => 'librarians', 'icon' => 'local_library', 'label' => 'Librarians'],
            ['page' => 'examination-heads', 'href' => 'examination-heads', 'icon' => 'supervisor_account', 'label' => 'Examination Heads']
        ]
    ],
    [
        'label' => 'Settings',
        'links' => [
            ['page' => 'profile', 'href' => 'profile', 'icon' => 'person', 'label' => 'Profile'],
            ['page' => 'settings', 'href' => 'settings', 'icon' => 'settings', 'label' => 'Settings'],
            ['page' => 'help', 'href' => 'help', 'icon' => 'help_outline', 'label' => 'Support']
        ]
    ]
];
$current_sidebar_page = $active_page ?? '';
$school_sidebar_route_base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/schools/index.php')), '/') . '/';
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
<style>
    :root {
        --sidebar-width: 256px;
        --header-height: 64px;
        --primary-color: #1a73e8;
    }

    .sidebar {
        position: fixed;
        top: var(--header-height);
        left: 0;
        width: var(--sidebar-width);
        height: calc(100vh - var(--header-height));
        background: #F0F4F9 !important;
        overflow-y: auto;
        transition: transform 0.3s ease;
        z-index: 999;
        scrollbar-width: none;
        -ms-overflow-style: none;
    }

    .sidebar::-webkit-scrollbar {
        display: none;
    }

    .sidebar.collapsed {
        transform: translateX(-256px);
    }

    @media (min-width: 769px) {
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--header-height);
            padding: 24px;
            transition: margin-left 0.3s ease;
        }

        .main-content.expanded {
            margin-left: 0;
        }
    }

    .sidebar-section {
        padding: 12px 0 24px;
    }

    .sidebar-dashboard {
        margin-bottom: 8px;
    }

    .sidebar-group {
        position: relative;
        margin: 0 0 4px;
        padding-top: 8px;
    }

    .sidebar-group::before {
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
        letter-spacing: 0.5px;
        text-transform: uppercase;
        cursor: pointer;
        list-style: none;
        user-select: none;
    }

    .sidebar-title::-webkit-details-marker {
        display: none;
    }

    .sidebar-title:hover {
        background: #e8eaed;
    }

    .sidebar-title:focus-visible {
        outline: 2px solid var(--primary-color);
        outline-offset: -2px;
    }

    .sidebar-title .chevron {
        font-size: 20px;
        transition: transform 0.2s ease;
    }

    .sidebar-group[open] .sidebar-title .chevron {
        transform: rotate(180deg);
    }

    .sidebar-links {
        padding: 2px 0 8px;
    }

    .nav-link {
        display: flex;
        align-items: center;
        min-height: 40px;
        margin: 2px 12px 2px 0;
        padding: 8px 16px 8px 24px;
        border: none;
        border-radius: 0 24px 24px 0;
        background: none;
        color: #5f6368;
        text-align: left;
        text-decoration: none;
        transition: background 0.2s, color 0.2s;
        width: calc(100% - 12px);
        font-size: 14px;
    }

    .nav-link:hover {
        background: #e8eaed;
        color: #202124;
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
        text-align: center;
        color: inherit;
    }

    .sidebar-logout {
        position: relative;
        margin-top: 4px;
        padding-top: 8px;
    }

    .sidebar-logout::before {
        content: "";
        display: block;
        height: 1px;
        margin: 0 16px 8px;
        background: #dadce0;
    }

    .sidebar-logout .nav-link .material-symbols-outlined {
        color: #d93025;
    }

    @media (max-width: 768px) {
        .sidebar {
            transform: translateX(-256px);
            z-index: 9999;
        }

        .sidebar.show {
            transform: translateX(0);
        }
    }
</style>

<aside class="sidebar" id="sidebar" aria-label="School navigation">
    <div class="sidebar-section">
        <a class="nav-link sidebar-dashboard<?php echo $current_sidebar_page === 'dashboard' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($school_sidebar_route_base . 'dashboard', ENT_QUOTES, 'UTF-8'); ?>">
            <span class="material-symbols-outlined" aria-hidden="true">dashboard</span> Dashboard
        </a>

        <?php foreach ($sidebar_groups as $group): ?>
            <details class="sidebar-group" open>
                <summary class="sidebar-title">
                    <span><?php echo htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="material-symbols-outlined chevron" aria-hidden="true">expand_more</span>
                </summary>
                <div class="sidebar-links">
                    <?php foreach ($group['links'] as $link): ?>
                        <a class="nav-link<?php echo $current_sidebar_page === $link['page'] ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($school_sidebar_route_base . ($link['href'] ?? $link['page']), ENT_QUOTES, 'UTF-8'); ?>"<?php echo $current_sidebar_page === $link['page'] ? ' aria-current="page"' : ''; ?>>
                            <span class="material-symbols-outlined" aria-hidden="true"><?php echo htmlspecialchars($link['icon'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>

        <div class="sidebar-logout">
            <a class="nav-link<?php echo $current_sidebar_page === 'logout' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($school_sidebar_route_base . 'logout', ENT_QUOTES, 'UTF-8'); ?>">
                <span class="material-symbols-outlined" aria-hidden="true">logout</span> Logout
            </a>
        </div>
    </div>
</aside>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');

        if (!sidebar) return;

        if (window.innerWidth <= 768) {
            sidebar.classList.toggle('show');
        } else {
            sidebar.classList.toggle('collapsed');
            if (mainContent) {
                mainContent.classList.toggle('expanded');
            }
        }
    }

    const activeSidebarLink = document.querySelector('#sidebar .nav-link.active');
    if (activeSidebarLink && window.innerWidth > 768) {
        const sidebar = document.getElementById('sidebar');
        const sidebarBounds = sidebar.getBoundingClientRect();
        const activeBounds = activeSidebarLink.getBoundingClientRect();
        if (activeBounds.top < sidebarBounds.top || activeBounds.bottom > sidebarBounds.bottom) {
            sidebar.scrollTop += activeBounds.top - sidebarBounds.top - 8;
        }
    }
</script>
