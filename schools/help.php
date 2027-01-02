<?php
$school_name = (string) ($_SESSION['school_name'] ?? 'School');
$active_page = 'help';
$support_portal_title = 'School Management';
$support_portal_intro = 'This guide explains the school workspace: managing people and academic records, following fees and payroll, and checking messages and account settings. The school account controls the records available in this portal.';
$support_guide_sections = [
    [
        'id' => 'start', 'title' => 'Start here', 'icon' => 'explore',
        'intro' => 'Use the menu button to show or hide the sidebar. The sidebar groups the school workspace into People, Academics, Finance, School Operations, and Settings. Use the header icons for settings, messages, support, and the school account menu.',
        'cards' => [
            ['title' => 'School overview', 'text' => 'Review school information, summary figures, and quick actions.', 'href' => 'dashboard', 'link_label' => 'Open Dashboard'],
            ['title' => 'Students and enrolment', 'text' => 'Manage student records, class and stream placement, and promotion history.', 'href' => 'students', 'link_label' => 'Open Students'],
            ['title' => 'Academic records', 'text' => 'Set up subjects, grading, examinations, attendance, timetable, and results.', 'href' => 'results', 'link_label' => 'Open Results'],
            ['title' => 'School finances', 'text' => 'Review fee balances and invoices, prepare school payroll, and check the school account.', 'href' => 'fees', 'link_label' => 'Open Fees'],
        ],
        'links' => [
            ['href' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard'],
            ['href' => 'messages', 'label' => 'Messages', 'icon' => 'notifications'],
            ['href' => 'settings', 'label' => 'Settings', 'icon' => 'settings'],
        ],
    ],
    [
        'id' => 'people', 'title' => 'People and student records', 'icon' => 'groups',
        'items' => [
            '<strong>Students:</strong> use search and filters to find students by the available enrolment year, class, stream, status, and other fields. Open a student history when you need to review records across academic years. Export the filtered list when you need a working copy.',
            '<strong>Promotions:</strong> choose the source year and class, review each student’s target placement, then publish the promotion decisions. Promotion updates the student’s class placement while academic and fee history should remain available in their historical year. If the page reports existing target-year enrolments, review that target-year history before retrying; do not create another placement until the conflict is understood.',
            '<strong>Classes and Streams:</strong> create and maintain the school’s class structure and streams. Check student totals and placements after changing the structure.',
            '<strong>Parents:</strong> manage parent contact records and the links between parents and students. Correct links are needed for parent access and child-specific communication.',
            '<strong>Teachers:</strong> manage teacher profiles and their school assignments. Teacher accounts use the assigned profile and class context in the Teacher Portal.',
            '<strong>Employees:</strong> choose whether to use an existing staff profile or create a new employee record. Set employment category, payer, arrangement, pay-rate basis, contact details, and payment destination as applicable. Government-paid employees are excluded from school payroll.',
        ],
        'links' => [
            ['href' => 'students', 'label' => 'Students', 'icon' => 'school'],
            ['href' => 'promotions', 'label' => 'Promotions', 'icon' => 'trending_up'],
            ['href' => 'classes', 'label' => 'Classes', 'icon' => 'class'],
            ['href' => 'streams', 'label' => 'Streams', 'icon' => 'layers'],
            ['href' => 'employees', 'label' => 'Employees', 'icon' => 'badge'],
            ['href' => 'teachers', 'label' => 'Teachers', 'icon' => 'person'],
            ['href' => 'parents', 'label' => 'Parents', 'icon' => 'family_restroom'],
        ],
        'note' => '<strong>Before changing a student placement:</strong> confirm the source and target year. Historical results, attendance, and fee records are tied to their academic periods and should be reviewed in those periods.',
    ],
    [
        'id' => 'academics', 'title' => 'Academic setup and results', 'icon' => 'school',
        'steps' => [
            '<strong>Check the academic calendar.</strong> Review the active year, term dates, holidays, and school events before entering or reviewing period-based records.',
            '<strong>Maintain subjects and exam types.</strong> Keep subject names, categories, and assessment labels consistent so the same records can be found in Results and Performance.',
            '<strong>Review grading scales.</strong> Confirm subject score ranges, grade labels, points, and aggregate points before relying on calculated grades.',
            '<strong>Enter or import performance.</strong> Choose the year, term, exam type, class, stream, and subject. Review the selected context before saving marks or importing a file.',
            '<strong>Review results.</strong> Filter by class, stream, year, term, and exam type, then load the matching student results. Use the result statement actions when you need a printable statement.',
        ],
        'items' => [
            '<strong>Attendance:</strong> select the correct class, stream, and date before recording a register. Use the history filters to inspect past attendance.',
            '<strong>Timetable:</strong> manage timetables, time slots, assignments, and school-wide breaks. Confirm year and term when working with a timetable.',
            '<strong>Exam Types and Grading:</strong> changes affect how future and displayed examination records are classified or graded; review before deleting or replacing setup.',
        ],
        'links' => [
            ['href' => 'calendar', 'label' => 'Calendar', 'icon' => 'calendar_month'],
            ['href' => 'subjects', 'label' => 'Subjects', 'icon' => 'menu_book'],
            ['href' => 'exam-types', 'label' => 'Exam Types', 'icon' => 'assignment'],
            ['href' => 'grading', 'label' => 'Grading', 'icon' => 'bar_chart'],
            ['href' => 'performance', 'label' => 'Performance', 'icon' => 'trending_up'],
            ['href' => 'results', 'label' => 'Results', 'icon' => 'fact_check'],
            ['href' => 'attendance', 'label' => 'Attendance', 'icon' => 'event_available'],
            ['href' => 'timetable', 'label' => 'Timetable', 'icon' => 'schedule'],
        ],
        'note' => 'If a record is missing, first verify its year, term, class, stream, subject, and exam type. A filter can hide a valid historical record when it is set to another enrolment year.',
    ],
    [
        'id' => 'fees', 'title' => 'Fees and invoices', 'icon' => 'payments',
        'intro' => 'Fees records fee structures, payments, balances, and fee reminders. Invoices creates and tracks invoices for a class and academic period.',
        'items' => [
            '<strong>Fees:</strong> select year, term, class, or stream filters to inspect balances and fee activity. Use the student view and history to check how older payments and charges contribute to a balance.',
            '<strong>Generate invoices:</strong> choose class, term, and year, then generate. Review any skipped or failed students before running again; existing invoices may be left unchanged to avoid duplicates.',
            '<strong>Invoice list:</strong> filter by term, year, and status, and use the view or print actions to inspect an invoice. Export the report when you need a PDF copy.',
            '<strong>Fee reminders:</strong> check the selected fee type and payment status before sending reminders to families.',
        ],
        'note' => 'When checking a balance after promotion, select the academic year and enrolment context you want to inspect. Student class placement can change while charges and payments remain associated with their original year and term.',
        'links' => [
            ['href' => 'fees', 'label' => 'Fees', 'icon' => 'payments'],
            ['href' => 'invoices', 'label' => 'Invoices', 'icon' => 'receipt_long'],
        ],
    ],
    [
        'id' => 'payroll-account', 'title' => 'Payroll and school account', 'icon' => 'account_balance',
        'items' => [
            '<strong>Payroll plans:</strong> add an eligible school-paid employee and select the pay schedule, such as daily, weekly, monthly, or contract-based where configured. Government-paid staff are excluded.',
            '<strong>Pay periods:</strong> select the plan and period dates. The page calculates work units from the selected schedule and dates where applicable; review the period before recording payment.',
            '<strong>Pay an employee:</strong> use the employee’s saved bank account for M-Pesa B2B or saved phone number for M-Pesa B2C. The amount is the amount to pay. Follow the status shown while the provider processes the request, and check recent payments for confirmation.',
            '<strong>School Account:</strong> review the available balance and recent transactions. Withdrawals use M-Pesa B2B to a supported bank, paybill, or till destination. Wait for the provider result and check Recent Withdrawals before repeating a request.',
            '<strong>Payroll setup notices:</strong> if the page says a database setup is required, apply the named migration file to the application database before using that feature. The page does not run SQL automatically.',
        ],
        'links' => [
            ['href' => 'payroll', 'label' => 'Payroll', 'icon' => 'account_balance'],
            ['href' => 'account', 'label' => 'Account Balance', 'icon' => 'account_balance_wallet'],
            ['href' => 'finance-managers', 'label' => 'Finance Managers', 'icon' => 'badge'],
        ],
        'note' => '<strong>Payment status is provider-confirmed.</strong> If a request is pending, check its transaction row and callback status before attempting another payment.',
    ],
    [
        'id' => 'operations', 'title' => 'Messages and school operations', 'icon' => 'settings_applications',
        'items' => [
            '<strong>Messages:</strong> browse SMS conversations by recipient or start a new message for a parent, teacher, or employee. Check the recipient and message text before sending. Delivery results appear in the conversation and message history.',
            '<strong>Bell alerts:</strong> the count beside the header bell reports failed SMS alerts since the messages page was last visited. Open Messages to review the relevant log entries.',
            '<strong>Disciplinary:</strong> manage incident records and action types, then open a record to review its student, incident, action, and notes. Use the document action for the generated disciplinary letter.',
            '<strong>Duty Assignments:</strong> create and review staff duty allocations.',
            '<strong>Librarians, Examination Heads, and Finance Managers:</strong> maintain the staff accounts for these responsibilities and confirm their contact and school assignment details.',
        ],
        'links' => [
            ['href' => 'messages', 'label' => 'Messages', 'icon' => 'notifications'],
            ['href' => 'disciplinary', 'label' => 'Disciplinary', 'icon' => 'gavel'],
            ['href' => 'disciplinary-action-types', 'label' => 'Disciplinary Types', 'icon' => 'rule'],
            ['href' => 'duty-assignments', 'label' => 'Duty Assignments', 'icon' => 'task_alt'],
            ['href' => 'librarians', 'label' => 'Librarians', 'icon' => 'local_library'],
            ['href' => 'examination-heads', 'label' => 'Examination Heads', 'icon' => 'supervisor_account'],
            ['href' => 'finance-managers', 'label' => 'Finance Managers', 'icon' => 'badge'],
        ],
    ],
    [
        'id' => 'account-help', 'title' => 'Settings and troubleshooting', 'icon' => 'help',
        'items' => [
            '<strong>School Profile:</strong> review school information, update the available profile fields, manage the school logo, or change the school password.',
            '<strong>Settings:</strong> review the school’s available service and notification settings, including configured SMS and email options.',
            '<strong>A page is empty or shows the wrong year:</strong> check filters and the student’s enrolment history, then review the source record in its original academic year.',
            '<strong>A page reports missing setup:</strong> read the exact setup message and apply the named SQL migration in the correct application database. Do not remove existing records to work around a missing migration.',
            '<strong>A payment or SMS is pending:</strong> check Messages, Recent Transactions, Recent Withdrawals, or the payment history for a provider response before retrying.',
            '<strong>Account access:</strong> use the school account menu to open Profile or Settings, or log out when finished on a shared device.',
        ],
        'links' => [
            ['href' => 'profile', 'label' => 'Profile', 'icon' => 'person'],
            ['href' => 'settings', 'label' => 'Settings', 'icon' => 'settings'],
            ['href' => 'help', 'label' => 'This Support Guide', 'icon' => 'help_outline'],
            ['href' => 'logout', 'label' => 'Log out', 'icon' => 'logout'],
        ],
        'note' => 'When asking for help, include the page name, the academic year and term, the student or employee involved, and the exact on-screen message. Never send passwords, M-Pesa PINs, or provider credentials.',
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title>School Support Guide - Kenya EduHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        body.school-support-page { margin: 0; background: #F0F4F9; color: #202124; font-family: Roboto, "Google Sans", Arial, sans-serif; font-size: 14px; }
        .support-guide-main { min-height: calc(100vh - 64px); margin: 64px 0 0 256px; padding: 24px 24px 88px; transition: margin-left .3s ease; }
        .support-guide-main.expanded { margin-left: 0; }
        .support-guide-wrap { width: min(1160px, 100%); margin: 0 auto; }
        .support-guide-title { margin: 0 0 7px; color: #202124; font-size: 26px; font-weight: 500; }
        .support-guide-lead { max-width: 850px; margin: 0 0 22px; color: #5f6368; line-height: 1.65; }
        .support-guide-layout { display: grid; grid-template-columns: minmax(205px, 250px) minmax(0, 1fr); align-items: start; gap: 18px; }
        .support-guide-nav, .support-guide-section, .support-guide-card { border: 1px solid #dadce0; border-radius: 12px; background: #F0F4F9; }
        .support-guide-nav { position: sticky; top: 82px; padding: 16px; }
        .support-guide-nav h2 { margin: 0 0 10px; color: #202124; font-size: 14px; font-weight: 600; }
        .support-guide-nav a { display: block; padding: 8px 10px; border-radius: 8px; color: #3c4043; text-decoration: none; }
        .support-guide-nav a:hover, .support-guide-nav a:focus-visible { background: #e8eaed; color: #202124; }
        .support-guide-nav-links, .support-guide-content { min-width: 0; }
        .support-guide-content { display: grid; gap: 16px; }
        .support-guide-section { padding: 20px; scroll-margin-top: 84px; }
        .support-guide-section h2 { display: flex; align-items: center; gap: 10px; margin: 0 0 10px; color: #202124; font-size: 19px; font-weight: 500; }
        .support-guide-section h2 .material-symbols-outlined { color: #5f6368; font-size: 22px; }
        .support-guide-section p { margin: 0 0 10px; color: #5f6368; line-height: 1.6; }
        .support-guide-section ul, .support-guide-section ol { margin: 8px 0 0; padding-left: 22px; color: #3c4043; }
        .support-guide-section li { margin: 6px 0; padding-left: 2px; line-height: 1.55; }
        .support-guide-cards { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 12px; }
        .support-guide-card { padding: 14px; }
        .support-guide-card h3 { margin: 0 0 6px; color: #202124; font-size: 15px; }
        .support-guide-card p { margin: 0; color: #5f6368; font-size: 13px; }
        .support-guide-card a { display: inline-block; margin-top: 9px; color: #1a73e8; font-weight: 500; text-decoration: none; }
        .support-guide-card a:hover { text-decoration: underline; }
        .support-guide-links { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .support-guide-link { min-height: 36px; display: inline-flex; align-items: center; gap: 8px; padding: 7px 12px; border: 1px solid #dadce0; border-radius: 18px; color: #1a73e8; font-weight: 500; text-decoration: none; }
        .support-guide-link:hover, .support-guide-link:focus-visible { background: #e8eaed; color: #174ea6; }
        .support-guide-note { margin-top: 12px; padding: 12px 14px; border-left: 3px solid #ff6b35; border-radius: 0 8px 8px 0; background: #e8eaed; color: #3c4043; line-height: 1.55; }
        .support-guide-steps { list-style: none; padding-left: 0 !important; counter-reset: support-step; }
        .support-guide-steps li { position: relative; min-height: 36px; margin: 10px 0; padding-left: 44px; }
        .support-guide-steps li::before { counter-increment: support-step; content: counter(support-step); position: absolute; top: 0; left: 0; width: 30px; height: 30px; display: grid; place-items: center; border: 1px solid #dadce0; border-radius: 50%; color: #3c4043; font-weight: 600; }
        @media (max-width: 768px) {
            .support-guide-main { margin-left: 0; padding: 18px 14px 84px; }
            .support-guide-layout { grid-template-columns: 1fr; }
            .support-guide-nav { position: static; }
            .support-guide-nav-links { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2px; }
        }
        @media (max-width: 480px) {
            .support-guide-title { font-size: 23px; }
            .support-guide-section { padding: 16px; }
            .support-guide-cards, .support-guide-nav-links { grid-template-columns: 1fr; }
            .support-guide-main + .kenya-eduhub-footer-unique-2026 .kenya-eduhub-footer-text-unique-2026 { flex-direction: row !important; flex-wrap: nowrap !important; justify-content: center; gap: 2px !important; white-space: nowrap; font-size: clamp(9px, 2.6vw, 12px); }
        }
    </style>
</head>
<body class="school-support-page">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <main class="support-guide-main" id="mainContent">
        <div class="container-fluid">
            <div class="support-guide-wrap">
                <h1 class="support-guide-title">School Management Support Guide</h1>
                <p class="support-guide-lead"><?php echo htmlspecialchars($support_portal_intro, ENT_QUOTES, 'UTF-8'); ?></p>
                <div class="support-guide-layout">
                    <nav class="support-guide-nav" aria-label="Guide contents">
                        <h2>In this guide</h2>
                        <div class="support-guide-nav-links">
                            <?php foreach ($support_guide_sections as $section): ?>
                                <a href="#<?php echo htmlspecialchars($section['id'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8'); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </nav>
                    <div class="support-guide-content">
                        <?php foreach ($support_guide_sections as $section): ?>
                            <section class="support-guide-section" id="<?php echo htmlspecialchars($section['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                <h2><span class="material-symbols-outlined" aria-hidden="true"><?php echo htmlspecialchars($section['icon'] ?? 'help', ENT_QUOTES, 'UTF-8'); ?></span><?php echo htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                                <?php if (!empty($section['intro'])): ?><p><?php echo htmlspecialchars($section['intro'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
                                <?php if (!empty($section['steps'])): ?>
                                    <ol class="support-guide-steps"><?php foreach ($section['steps'] as $step): ?><li><?php echo $step; ?></li><?php endforeach; ?></ol>
                                <?php endif; ?>
                                <?php if (!empty($section['items'])): ?>
                                    <ul><?php foreach ($section['items'] as $item): ?><li><?php echo $item; ?></li><?php endforeach; ?></ul>
                                <?php endif; ?>
                                <?php if (!empty($section['cards'])): ?>
                                    <div class="support-guide-cards">
                                        <?php foreach ($section['cards'] as $card): ?>
                                            <article class="support-guide-card">
                                                <h3><?php echo htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                                <p><?php echo htmlspecialchars($card['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                                                <?php if (!empty($card['href'])): ?><a href="<?php echo htmlspecialchars($card['href'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($card['link_label'] ?? 'Open page', ENT_QUOTES, 'UTF-8'); ?> <span aria-hidden="true">→</span></a><?php endif; ?>
                                            </article>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($section['note'])): ?><div class="support-guide-note"><?php echo $section['note']; ?></div><?php endif; ?>
                                <?php if (!empty($section['links'])): ?>
                                    <div class="support-guide-links">
                                        <?php foreach ($section['links'] as $link): ?>
                                            <a class="support-guide-link" href="<?php echo htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8'); ?>"><span class="material-symbols-outlined" aria-hidden="true"><?php echo htmlspecialchars($link['icon'] ?? 'arrow_forward', ENT_QUOTES, 'UTF-8'); ?></span><?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </section>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php require __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
