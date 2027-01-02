<?php
$teacher_sidebar_groups = [
    [
        'label' => 'Teaching and Learning',
        'links' => [
            ['page' => 'students', 'icon' => 'school', 'label' => 'Students'],
            ['page' => 'student-subjects', 'icon' => 'menu_book', 'label' => 'Student Subjects'],
            ['page' => 'assignments', 'icon' => 'assignment', 'label' => 'Assignments'],
            ['page' => 'meetings', 'icon' => 'video_call', 'label' => 'Tutoring Meetings'],
            ['page' => 'performance', 'icon' => 'trending_up', 'label' => 'Performance'],
            ['page' => 'results', 'icon' => 'fact_check', 'label' => 'Results']
        ]
    ],
    [
        'label' => 'School Day',
        'links' => [
            ['page' => 'timetable', 'icon' => 'schedule', 'label' => 'Timetable'],
            ['page' => 'attendance', 'icon' => 'event_available', 'label' => 'Attendance'],
            ['page' => 'calendar', 'icon' => 'calendar_month', 'label' => 'Calendar'],
            ['page' => 'duty', 'icon' => 'task_alt', 'label' => 'My Duties'],
            ['page' => 'parents', 'icon' => 'family_restroom', 'label' => 'Parents'],
            ['page' => 'fees', 'icon' => 'payments', 'label' => 'Fee Payments']
        ]
    ],
    [
        'label' => 'Account and Support',
        'links' => [
            ['page' => 'messages', 'icon' => 'notifications', 'label' => 'Messages'],
            ['page' => 'profile', 'icon' => 'person', 'label' => 'Profile'],
            ['page' => 'settings', 'icon' => 'settings', 'label' => 'Settings'],
            ['page' => 'help', 'icon' => 'help_outline', 'label' => 'Support']
        ]
    ]
];
$current_teacher_sidebar_page = $active_page ?? '';
$teacher_sidebar_route_base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/teachers/index.php')), '/') . '/';
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
<style>
    :root { --sidebar-width: 256px; --header-height: 64px; --primary-color: #1a73e8; }
    .sidebar {
        position: fixed; top: var(--header-height); left: 0; width: var(--sidebar-width);
        height: calc(100vh - var(--header-height)); background: #F0F4F9 !important;
        overflow-y: auto; transition: transform .3s ease; z-index: 999;
        scrollbar-width: none; -ms-overflow-style: none;
    }
    .sidebar::-webkit-scrollbar { display: none; }
    .sidebar.collapsed { transform: translateX(-256px); }
    @media (min-width: 769px) {
        .main-content { margin-left: var(--sidebar-width); margin-top: var(--header-height); padding: 24px; transition: margin-left .3s ease; }
        .main-content.expanded { margin-left: 0; }
    }
    .sidebar-section { padding: 12px 0 24px; }
    .sidebar-dashboard { margin-bottom: 8px; }
    .sidebar-group { position: relative; margin: 0 0 4px; padding-top: 8px; }
    .sidebar-group::before { content: ''; display: block; height: 1px; margin: 0 16px 8px; background: #dadce0; }
    .sidebar-title {
        min-height: 40px; padding: 8px 20px 8px 24px; display: flex; justify-content: space-between;
        align-items: center; color: #5f6368; font-size: 12px; font-weight: 500; letter-spacing: .5px;
        text-transform: uppercase; cursor: pointer; list-style: none; user-select: none;
    }
    .sidebar-title::-webkit-details-marker { display: none; }
    .sidebar-title:hover { background: #e8eaed; }
    .sidebar-title:focus-visible { outline: 2px solid var(--primary-color); outline-offset: -2px; }
    .sidebar-title .chevron { font-size: 20px; transition: transform .2s ease; }
    .sidebar-group[open] .sidebar-title .chevron { transform: rotate(180deg); }
    .sidebar-links { padding: 2px 0 8px; }
    .sidebar .nav-link {
        display: flex; align-items: center; min-height: 40px; margin: 2px 12px 2px 0;
        padding: 8px 16px 8px 24px; border: none; border-radius: 0 24px 24px 0;
        background: none; color: #5f6368; text-align: left; text-decoration: none;
        transition: background .2s, color .2s; width: calc(100% - 12px); font-size: 14px;
    }
    .sidebar .nav-link:hover { background: #e8eaed; color: #202124; }
    .sidebar .nav-link.active { background: #d3e3fd; color: #0842a0; font-weight: 500; }
    .sidebar .nav-link .material-symbols-outlined { flex: 0 0 24px; margin-right: 20px; font-size: 20px; text-align: center; color: inherit; }
    .sidebar-logout { position: relative; margin-top: 4px; padding-top: 8px; }
    .sidebar-logout::before { content: ''; display: block; height: 1px; margin: 0 16px 8px; background: #dadce0; }
    .sidebar-logout .nav-link .material-symbols-outlined { color: #d93025; }
    @media (max-width: 768px) {
        .sidebar { transform: translateX(-256px); z-index: 9999; }
        .sidebar.show { transform: translateX(0); }
    }
</style>
<aside class="sidebar" id="sidebar" aria-label="Teacher navigation">
    <div class="sidebar-section">
        <a class="nav-link sidebar-dashboard<?php echo $current_teacher_sidebar_page === 'dashboard' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($teacher_sidebar_route_base . 'dashboard', ENT_QUOTES, 'UTF-8'); ?>"<?php echo $current_teacher_sidebar_page === 'dashboard' ? ' aria-current="page"' : ''; ?>>
            <span class="material-symbols-outlined" aria-hidden="true">dashboard</span>Dashboard
        </a>
        <?php foreach ($teacher_sidebar_groups as $group): ?>
            <details class="sidebar-group" open>
                <summary class="sidebar-title">
                    <span><?php echo htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="material-symbols-outlined chevron" aria-hidden="true">expand_more</span>
                </summary>
                <div class="sidebar-links">
                    <?php foreach ($group['links'] as $link): ?>
                        <a class="nav-link<?php echo $current_teacher_sidebar_page === $link['page'] ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($teacher_sidebar_route_base . $link['page'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $current_teacher_sidebar_page === $link['page'] ? ' aria-current="page"' : ''; ?>>
                            <span class="material-symbols-outlined" aria-hidden="true"><?php echo htmlspecialchars($link['icon'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>
        <div class="sidebar-logout">
            <a class="nav-link<?php echo $current_teacher_sidebar_page === 'logout' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($teacher_sidebar_route_base . 'logout', ENT_QUOTES, 'UTF-8'); ?>">
                <span class="material-symbols-outlined" aria-hidden="true">logout</span>Logout
            </a>
        </div>
    </div>
</aside>
<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    if (!sidebar) return;
    if (window.innerWidth <= 768) sidebar.classList.toggle('show');
    else {
        sidebar.classList.toggle('collapsed');
        if (mainContent) mainContent.classList.toggle('expanded');
    }
}
const activeTeacherSidebarLink = document.querySelector('#sidebar .nav-link.active');
if (activeTeacherSidebarLink && window.innerWidth > 768) {
    const teacherSidebar = document.getElementById('sidebar');
    const sidebarBounds = teacherSidebar.getBoundingClientRect();
    const activeBounds = activeTeacherSidebarLink.getBoundingClientRect();
    if (activeBounds.top < sidebarBounds.top || activeBounds.bottom > sidebarBounds.bottom) {
        teacherSidebar.scrollTop += activeBounds.top - sidebarBounds.top - 8;
    }
}
</script>
