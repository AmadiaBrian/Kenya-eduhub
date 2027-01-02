<?php
$parent_name = (string) ($_SESSION['parent_name'] ?? 'Parent');
$active_page = 'help';
$support_portal_title = 'Parent';
$support_portal_intro = 'Use the Parent Portal to follow each linked child’s learning, attendance, assignments, messages, and fees. Choose the child and academic year shown on a page before interpreting its records.';
$support_guide_sections = [
    [
        'id' => 'start', 'title' => 'Choose a child and get around', 'icon' => 'family_restroom',
        'intro' => 'The dashboard and sidebar link to the main parent tools. On pages that show a child selector, choose the child whose records you want to review. Some pages remember their own selected child and year.',
        'cards' => [
            ['title' => 'My Children', 'text' => 'Review the children linked to your parent account and open their learning pages.', 'href' => 'children', 'link_label' => 'Open My Children'],
            ['title' => 'Learning', 'text' => 'Check results, performance, attendance, assignments, and the school calendar.', 'href' => 'results', 'link_label' => 'Open Results'],
            ['title' => 'Fees', 'text' => 'Choose a child and fee year to review balances, statements, payment history, and available M-Pesa payment options.', 'href' => 'fees', 'link_label' => 'Open Fee Payments'],
            ['title' => 'Messages', 'text' => 'Read notices related to your linked child or children and follow new-message alerts.', 'href' => 'messages', 'link_label' => 'Open Messages'],
        ],
        'links' => [
            ['href' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard'],
            ['href' => 'children', 'label' => 'My Children', 'icon' => 'family_restroom'],
            ['href' => 'profile', 'label' => 'Profile', 'icon' => 'person'],
        ],
    ],
    [
        'id' => 'learning', 'title' => 'Results and performance', 'icon' => 'school',
        'intro' => 'Use the learning pages to see records for a selected child and period. Results and Performance have separate filters because they present different views of the school’s academic records.',
        'items' => [
            '<strong>Results:</strong> select a child, term, year, and exam type, then load the results. Use the print option to choose and print a result report.',
            '<strong>Performance:</strong> select a child and use the term, year, and exam type filters to review performance records and the available report.',
            '<strong>My Children:</strong> use the child cards to move into that child’s results, performance, or fee information.',
        ],
        'note' => 'If a result is missing, check the selected child, year, term, and exam type. A result will only appear when matching school records are available.',
        'links' => [
            ['href' => 'results', 'label' => 'Results', 'icon' => 'emoji_events'],
            ['href' => 'performance', 'label' => 'Performance', 'icon' => 'trending_up'],
        ],
    ],
    [
        'id' => 'attendance', 'title' => 'Attendance, assignments, and calendar', 'icon' => 'event_note',
        'items' => [
            '<strong>Attendance:</strong> choose a child and academic year to review the attendance summary and history.',
            '<strong>Assignments:</strong> browse work assigned to your children. Search, filter by assignment type, sort the list, and select a child when the option is available.',
            '<strong>Calendar:</strong> review school term dates, holidays, and calendar information for the school.',
        ],
        'links' => [
            ['href' => 'attendance', 'label' => 'Attendance', 'icon' => 'fact_check'],
            ['href' => 'assignments', 'label' => 'Assignments', 'icon' => 'assignment'],
            ['href' => 'calendar', 'label' => 'Calendar', 'icon' => 'calendar_month'],
        ],
    ],
    [
        'id' => 'fees', 'title' => 'Fees, statements, and payments', 'icon' => 'payments',
        'intro' => 'The Fee Payments page separates the selected child and academic year from the payment action. Check both before reviewing a balance or starting a payment.',
        'steps' => [
            '<strong>Select the child and fee year.</strong> The year selection controls the fee summary and year-specific records shown on the page.',
            '<strong>Review the figures.</strong> Check fees, paid amounts, balance, fee structure status, and payment history for the selected year.',
            '<strong>Get a document.</strong> Use the fee statement or fee structure action for the selected child.',
            '<strong>Pay by M-Pesa.</strong> Choose the fee type, term, year, amount, and phone number, then follow the on-screen payment prompt and check the resulting status.',
        ],
        'note' => 'A prior-year balance can affect the total displayed for a later year, depending on the student’s enrolment and fee records. If a balance seems wrong, note the child and year and ask the school finance office to check the underlying records.',
        'links' => [['href' => 'fees', 'label' => 'Fee Payments', 'icon' => 'payments']],
    ],
    [
        'id' => 'messages', 'title' => 'Messages and the notification bell', 'icon' => 'notifications',
        'intro' => 'The bell in the header links to Messages. A number on the bell means new messages are available for your parent account. Messages are matched to your linked children; opening the inbox marks the messages you have viewed as seen for your account.',
        'items' => [
            'Open a message to read its full text and check which child or school update it relates to.',
            'If you expect a notice but do not see it, check that the child is linked to your account and that the message refers to that child.',
            'For a payment-specific question, use Fee Payments and the transaction history as well as Messages.',
        ],
        'links' => [['href' => 'messages', 'label' => 'Messages', 'icon' => 'notifications']],
    ],
    [
        'id' => 'troubleshooting', 'title' => 'Profile and getting help', 'icon' => 'help',
        'items' => [
            '<strong>A child is missing:</strong> ask the school to confirm that your parent account is linked to the child.',
            '<strong>A page shows no records:</strong> verify the selected child, year, term, and exam type, then clear filters that are not needed.',
            '<strong>Profile details:</strong> use Profile to review or update the parent contact details available to your account.',
            '<strong>Payment or account access problem:</strong> contact the school office and provide the child name, selected year, and any transaction reference shown on screen.',
        ],
        'links' => [
            ['href' => 'profile', 'label' => 'Profile', 'icon' => 'person'],
            ['href' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard'],
            ['href' => 'logout', 'label' => 'Log out', 'icon' => 'logout'],
        ],
        'note' => 'When using a shared device, log out when you finish. Never share your password or M-Pesa PIN with anyone.',
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title>Parent Support Guide - Kenya EduHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        body.parent-support-page { margin: 0; background: #F0F4F9; color: #202124; font-family: Roboto, "Google Sans", Arial, sans-serif; font-size: 14px; }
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
        .support-guide-section h3 { margin: 16px 0 6px; color: #3c4043; font-size: 15px; font-weight: 600; }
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
            .support-guide-main + .kenya-eduhub-footer-unique-2026 .kenya-eduhub-footer-text-unique-2026 { flex-direction: row !important; flex-wrap: nowrap !important; justify-content: center; gap: 2px !important; white-space: nowrap; font-size: clamp(9px, 2.6vw, 12px); }
        }
        @media (max-width: 480px) {
            .support-guide-title { font-size: 23px; }
            .support-guide-section { padding: 16px; }
            .support-guide-cards, .support-guide-nav-links { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="parent-support-page">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <main class="support-guide-main" id="mainContent">
        <div class="container-fluid">
            <div class="support-guide-wrap">
                <h1 class="support-guide-title">Parent Support Guide</h1>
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
