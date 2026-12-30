<?php
$examinerActivePage = (string) ($_GET['route'] ?? basename($_SERVER['SCRIPT_NAME'] ?? '', '.php'));
$examinerNavigationGroups = [
    'Main' => [
        ['dashboard', 'Dashboard', 'fa-home'],
    ],
    'Examination' => [
        ['subjects', 'Subjects', 'fa-book'],
        ['exam-types', 'Exam Types', 'fa-clipboard-list'],
        ['performance', 'Performance', 'fa-chart-line'],
        ['grading', 'Grading System', 'fa-chart-bar'],
        ['results', 'Results', 'fa-award'],
    ],
    'School' => [
        ['students', 'Students', 'fa-user-graduate'],
        ['classes', 'Classes', 'fa-chalkboard'],
        ['streams', 'Streams', 'fa-layer-group'],
        ['attendance', 'Attendance', 'fa-calendar-check'],
        ['timetable', 'Timetable', 'fa-calendar-alt'],
        ['calendar', 'Calendar', 'fa-calendar'],
        ['messages', 'Messages', 'fa-bell'],
    ],
];
?>
<aside class="sidebar" id="sidebar" aria-label="Examiners navigation">
    <?php foreach ($examinerNavigationGroups as $groupName => $groupLinks): ?>
        <?php if ($groupName === 'Main'): ?>
            <div class="sidebar-section sidebar-dashboard">
                <?php foreach ($groupLinks as [$page, $label, $icon]): ?>
                    <a class="nav-link<?php echo $examinerActivePage === $page ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($page, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $examinerActivePage === $page ? ' aria-current="page"' : ''; ?>>
                        <i class="fas fa-home" aria-hidden="true"></i><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <details class="sidebar-group" open>
                <summary class="sidebar-title">
                    <span><?php echo htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8'); ?></span>
                    <i class="fas fa-chevron-down chevron" aria-hidden="true"></i>
                </summary>
            <div class="sidebar-links">
                <?php foreach ($groupLinks as [$page, $label, $icon]): ?>
                    <a class="nav-link<?php echo $examinerActivePage === $page ? ' active' : ''; ?>"
                       href="<?php echo htmlspecialchars($page, ENT_QUOTES, 'UTF-8'); ?>"
                       <?php echo $examinerActivePage === $page ? 'aria-current="page"' : ''; ?>>
                        <i class="fas <?php echo htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                <?php endforeach; ?>
            </div>
            </details>
        <?php endif; ?>
    <?php endforeach; ?>
    <div class="sidebar-section sidebar-account">
        <a class="nav-link" href="profile">
            <i class="fas fa-user" aria-hidden="true"></i>Profile
        </a>
        <a class="nav-link" href="settings">
            <i class="fas fa-gear" aria-hidden="true"></i>Settings
        </a>
        <a class="nav-link<?php echo $examinerActivePage === 'help' ? ' active' : ''; ?>" href="help"<?php echo $examinerActivePage === 'help' ? ' aria-current="page"' : ''; ?>>
            <i class="fas fa-circle-question" aria-hidden="true"></i>Support
        </a>
        <a class="nav-link sidebar-logout" href="logout">
            <i class="fas fa-right-from-bracket" aria-hidden="true"></i>Log out
        </a>
    </div>
</aside>

<script>
function toggleSidebar() {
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

window.addEventListener('resize', function () {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    if (!sidebar || !mainContent) return;

    if (window.innerWidth > 768) {
        sidebar.classList.remove('show');
    } else {
        sidebar.classList.remove('collapsed', 'show');
        mainContent.classList.remove('expanded');
    }
});
</script>
