<?php
$teacher_name = (string) ($_SESSION['teacher_name'] ?? 'Teacher');
$active_page = 'help';
$support_portal_title = 'Teacher';
$support_portal_intro = 'A practical guide to your teaching workspace: take attendance, manage assignments, review student learning, and find school information. The teacher account and assigned classes determine which records are available.';
$support_header_file = __DIR__ . '/includes/header.php';
$support_sidebar_file = __DIR__ . '/includes/sidebar.php';
$support_footer_file = __DIR__ . '/../includes/copywrite.php';
$support_guide_sections = [
    [
        'id' => 'start', 'title' => 'Get around the portal', 'icon' => 'explore',
        'intro' => 'Use the menu button to open or close the sidebar. Start from Dashboard for an overview, then use the links below to go directly to a task.',
        'cards' => [
            ['title' => 'Class and attendance', 'text' => 'Find student lists, take attendance, check student subjects, and view your timetable.', 'href' => 'attendance', 'link_label' => 'Open Attendance'],
            ['title' => 'Learning and results', 'text' => 'Enter or import performance records, review results, and check calendars.', 'href' => 'performance', 'link_label' => 'Open Performance'],
            ['title' => 'Assignments', 'text' => 'Upload class work, set due dates, and review assignment activity.', 'href' => 'assignments', 'link_label' => 'Open Assignments'],
            ['title' => 'Parents and fees', 'text' => 'Find linked parent details and the fee summaries and statements available to teachers.', 'href' => 'parents', 'link_label' => 'Open Parent Affairs'],
        ],
        'links' => [
            ['href' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard'],
            ['href' => 'timetable', 'label' => 'Timetable', 'icon' => 'schedule'],
            ['href' => 'calendar', 'label' => 'Calendar', 'icon' => 'calendar_month'],
        ],
    ],
    [
        'id' => 'attendance', 'title' => 'Take and review attendance', 'icon' => 'fact_check',
        'intro' => 'Attendance Management records a class register for a selected date and class, and also provides an attendance history.',
        'steps' => [
            '<strong>Choose the date and class.</strong> Load the student list for the class you are recording.',
            '<strong>Set each student’s status.</strong> Use Present, Absent, Late, or Excused. The bulk status controls can set the same status for everyone; review individual exceptions afterward.',
            '<strong>Save attendance.</strong> Save the register after checking the date, class, and student statuses.',
            '<strong>Review history when needed.</strong> Choose the history filters and apply them to inspect or export past attendance.',
        ],
        'note' => '<strong>Before saving:</strong> confirm the selected date and class. Those determine which register is being recorded.',
        'links' => [
            ['href' => 'attendance', 'label' => 'Attendance', 'icon' => 'fact_check'],
            ['href' => 'students', 'label' => 'Students', 'icon' => 'school'],
            ['href' => 'student-subjects', 'label' => 'Student Subjects', 'icon' => 'menu_book'],
        ],
    ],
    [
        'id' => 'learning', 'title' => 'Performance and student results', 'icon' => 'school',
        'intro' => 'Performance is where teachers record subject marks. Results lets you load student results for a selected examination and send the loaded results by SMS when that action is available.',
        'items' => [
            '<strong>Enter marks:</strong> select year, term, exam type, class, subject, and stream, then load the student list and enter marks using the page controls.',
            '<strong>Import marks:</strong> use the supplied CSV template and match its columns and selected exam context before uploading. Check any validation feedback and correct rejected rows.',
            '<strong>Review results:</strong> in Results, select class, stream, term, year, and exam type, then choose Load Results.',
            '<strong>Export performance:</strong> set the filters before exporting so the downloaded CSV reflects the records you intend to review.',
        ],
        'note' => 'If a student, subject, or exam is missing, check the selected class and academic period first. Ask the school administrator to correct the source school record when it is missing or inaccurate.',
        'links' => [
            ['href' => 'performance', 'label' => 'Performance', 'icon' => 'trending_up'],
            ['href' => 'results', 'label' => 'Results', 'icon' => 'emoji_events'],
        ],
    ],
    [
        'id' => 'assignments', 'title' => 'Create and manage assignments', 'icon' => 'assignment',
        'intro' => 'Assignments can be attached to a class and subject, with a title, description, due date, and uploaded file.',
        'steps' => [
            'Complete the assignment type, title, class, subject, due date, and description fields that apply.',
            'Choose the assignment file and upload it. Check the title and class before confirming.',
            'Use search, type, and sort controls to find existing assignments. Use preview or download to check the material, and analytics to review activity.',
            'Edit, duplicate, or delete assignments from their action controls. Review the selected assignment before deleting it.',
        ],
        'links' => [['href' => 'assignments', 'label' => 'Assignments', 'icon' => 'assignment']],
    ],
    [
        'id' => 'school', 'title' => 'Other school tools', 'icon' => 'domain',
        'items' => [
            '<strong>Students:</strong> search and filter the student list, open student details, and export the list.',
            '<strong>Student Subjects:</strong> review and update the subjects assigned to students using the available subject controls.',
            '<strong>Timetable and Calendar:</strong> check lesson schedules, term dates, and school holidays.',
            '<strong>Parent Affairs:</strong> search parent records and use the available email actions to contact a parent.',
            '<strong>Fee Payments:</strong> view the available student and class fee statements, payment history, summaries, and fee reminder controls.',
            '<strong>My Duties:</strong> review the duties assigned to your account.',
        ],
        'links' => [
            ['href' => 'timetable', 'label' => 'Timetable', 'icon' => 'schedule'],
            ['href' => 'calendar', 'label' => 'Calendar', 'icon' => 'calendar_month'],
            ['href' => 'fees', 'label' => 'Fee Payments', 'icon' => 'payments'],
            ['href' => 'duty', 'label' => 'My Duties', 'icon' => 'task'],
        ],
    ],
    [
        'id' => 'account', 'title' => 'Account help and troubleshooting', 'icon' => 'help',
        'items' => [
            '<strong>Something is empty:</strong> check the selected class, stream, subject, year, term, and exam type. Try clearing filters that are not needed.',
            '<strong>A page does not load:</strong> refresh once. If the problem remains, note the page and what you selected, then contact your school administrator.',
            '<strong>Your account or assigned classes look wrong:</strong> the school administrator manages teacher access and school assignments.',
            '<strong>Shared device:</strong> use Log out when you finish.',
        ],
        'links' => [
            ['href' => 'profile', 'label' => 'Profile', 'icon' => 'person'],
            ['href' => 'logout', 'label' => 'Log out', 'icon' => 'logout'],
        ],
        'note' => 'When asking for help, include the page name and the class, student, date, or academic period involved. Do not include your password.',
    ],
];
$supportGuideRenderer = __DIR__ . '/../includes/support_guide_page.php';
if (is_file($supportGuideRenderer) && is_readable($supportGuideRenderer)) {
    require $supportGuideRenderer;
    return;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title>Teacher Support Guide - Kenya EduHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        body { margin: 0; background: #F0F4F9; color: #202124; font: 14px Roboto, Arial, sans-serif; }
        .teacher-support-main { min-height: calc(100vh - 64px); margin: 64px 0 0 256px; padding: 24px 24px 40px; }
        .teacher-support-main h1 { margin: 0 0 8px; font-size: 26px; font-weight: 500; }
        .teacher-support-intro { margin: 0 0 20px; color: #5f6368; line-height: 1.6; }
        .teacher-support-section { padding: 18px 0; border-top: 1px solid #dadce0; }
        .teacher-support-section h2 { display: flex; align-items: center; gap: 9px; font-size: 18px; font-weight: 500; }
        .teacher-support-section h2 .material-symbols-outlined { color: #e87524; }
        .teacher-support-section p, .teacher-support-section li { line-height: 1.6; }
        .teacher-support-section ul, .teacher-support-section ol { padding-left: 22px; }
        .teacher-support-section li { margin: 7px 0; }
        .teacher-support-links { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        .teacher-support-links a { display: inline-flex; align-items: center; gap: 7px; padding: 8px 12px; border: 1px solid #dadce0; border-radius: 20px; color: #1a73e8; text-decoration: none; }
        .teacher-support-links a:hover { background: #e8eaed; }
        @media (max-width: 768px) { .teacher-support-main { margin-left: 0; padding: 20px 14px 32px; } }
        @media (max-width: 480px) { .teacher-support-main + .kenya-eduhub-footer-unique-2026 .kenya-eduhub-footer-text-unique-2026 { flex-direction: row !important; flex-wrap: nowrap !important; justify-content: center; gap: 2px !important; white-space: nowrap; font-size: clamp(9px, 2.6vw, 12px); } }
    </style>
</head>
<body>
    <?php require $support_header_file; ?>
    <?php require $support_sidebar_file; ?>
    <main class="teacher-support-main" id="mainContent">
        <h1>Teacher Support Guide</h1>
        <p class="teacher-support-intro"><?php echo htmlspecialchars($support_portal_intro, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php foreach ($support_guide_sections as $section): ?>
            <section class="teacher-support-section" id="<?php echo htmlspecialchars($section['id'], ENT_QUOTES, 'UTF-8'); ?>">
                <h2><span class="material-symbols-outlined" aria-hidden="true"><?php echo htmlspecialchars($section['icon'] ?? 'help', ENT_QUOTES, 'UTF-8'); ?></span><?php echo htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                <?php if (!empty($section['intro'])): ?><p><?php echo htmlspecialchars($section['intro'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
                <?php if (!empty($section['steps'])): ?><ol><?php foreach ($section['steps'] as $step): ?><li><?php echo $step; ?></li><?php endforeach; ?></ol><?php endif; ?>
                <?php if (!empty($section['items'])): ?><ul><?php foreach ($section['items'] as $item): ?><li><?php echo $item; ?></li><?php endforeach; ?></ul><?php endif; ?>
                <?php if (!empty($section['cards'])): ?>
                    <ul><?php foreach ($section['cards'] as $card): ?><li><strong><?php echo htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8'); ?>:</strong> <?php echo htmlspecialchars($card['text'], ENT_QUOTES, 'UTF-8'); ?> <?php if (!empty($card['href'])): ?><a href="<?php echo htmlspecialchars($card['href'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($card['link_label'] ?? 'Open page', ENT_QUOTES, 'UTF-8'); ?></a><?php endif; ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
                <?php if (!empty($section['note'])): ?><p><strong>Tip:</strong> <?php echo $section['note']; ?></p><?php endif; ?>
                <?php if (!empty($section['links'])): ?><nav class="teacher-support-links" aria-label="<?php echo htmlspecialchars($section['title'] . ' links', ENT_QUOTES, 'UTF-8'); ?>"><?php foreach ($section['links'] as $link): ?><a href="<?php echo htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8'); ?>"><span class="material-symbols-outlined" aria-hidden="true"><?php echo htmlspecialchars($link['icon'] ?? 'arrow_forward', ENT_QUOTES, 'UTF-8'); ?></span><?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?></a><?php endforeach; ?></nav><?php endif; ?>
            </section>
        <?php endforeach; ?>
    </main>
    <?php require $support_footer_file; ?>
</body>
</html>
