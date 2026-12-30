<?php
$current_page = 'help';
$user = ['name' => 'Student'];
try {
    $supportUserStmt = $conn->prepare('SELECT name, email FROM users WHERE id = ? LIMIT 1');
    $supportUserStmt->bind_param('i', $_SESSION['user_id']);
    $supportUserStmt->execute();
    $supportUser = $supportUserStmt->get_result()->fetch_assoc();
    if ($supportUser) {
        $user = $supportUser;
    }
} catch (Throwable $e) {
    error_log('Could not load dashboard user for support guide: ' . $e->getMessage());
}
$support_portal_title = 'Student Resource Dashboard';
$support_portal_intro = 'Use the dashboard to find study resources, upload material for other learners, download resources, and read resource updates. Your account’s upload and download access rules are shown on the dashboard when they apply.';
$support_guide_sections = [
    [
        'id' => 'start', 'title' => 'Get around the dashboard', 'icon' => 'explore',
        'intro' => 'The sidebar links to Dashboard, Messages, My Resources, Upload Resource, and your account pages. The header bell opens Messages; the profile menu contains Profile, Settings, theme, and Log out.',
        'cards' => [
            ['title' => 'Browse resources', 'text' => 'Search the shared resource library and narrow it by file type or subject.', 'href' => 'dashboard?section=resources', 'link_label' => 'Browse resources'],
            ['title' => 'My Resources', 'text' => 'Review the resources you have uploaded and manage the material associated with your account.', 'href' => 'dashboard?section=resources', 'link_label' => 'View My Resources'],
            ['title' => 'Messages', 'text' => 'Read resource announcements and email-related updates delivered to your account.', 'href' => 'messages', 'link_label' => 'Open Messages'],
            ['title' => 'Account', 'text' => 'Manage profile details, notification preferences, display theme, and sign-in options.', 'href' => 'settings', 'link_label' => 'Open Settings'],
        ],
        'links' => [
            ['href' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard'],
            ['href' => 'messages', 'label' => 'Messages', 'icon' => 'notifications'],
            ['href' => 'profile', 'label' => 'Profile', 'icon' => 'person'],
            ['href' => 'settings', 'label' => 'Settings', 'icon' => 'settings'],
        ],
    ],
    [
        'id' => 'upload', 'title' => 'Upload a resource', 'icon' => 'upload',
        'steps' => [
            'Open Upload Resource on the dashboard and complete the resource details, including its title, subject, education level, format, and description where requested.',
            'Choose the file and check that it is the correct study material before submitting.',
            'After the upload completes, look under My Resources to confirm that it appears.',
            'A successful new upload can generate a resource update for users in the system. The notification and email behavior follows the account and system notification settings.',
        ],
        'note' => 'Use a clear title and accurate subject, level, and file format so other learners can find and identify the resource.',
        'links' => [
            ['href' => 'dashboard?section=upload', 'label' => 'Upload Resource', 'icon' => 'upload'],
            ['href' => 'dashboard?section=resources', 'label' => 'My Resources', 'icon' => 'folder_open'],
        ],
    ],
    [
        'id' => 'browse', 'title' => 'Find and download study material', 'icon' => 'menu_book',
        'items' => [
            'Use the Browse All Resources search to find a resource by title.',
            'Filter by file type and subject to narrow the results.',
            'Review the resource card’s subject, level, format, and description before downloading.',
            'If a download action is locked, read the message shown on the card. The dashboard explains what account action is required before you can continue.',
        ],
        'note' => 'PDF and other file formats use different file icons on the resource cards. Check the format before opening a downloaded file.',
        'links' => [['href' => 'dashboard?section=resources', 'label' => 'Browse All Resources', 'icon' => 'search']],
    ],
    [
        'id' => 'messages', 'title' => 'Resource messages and unread alerts', 'icon' => 'notifications',
        'intro' => 'Messages shows resource-upload updates and related email notifications saved for your own account. Your read status is independent from other users.',
        'steps' => [
            'Check the bell for an unread count when you sign in or return to the dashboard.',
            'Open Messages to read the update, including the resource title, subject, level, and format when those details are available.',
            'Opening Messages marks your messages as read for your account only. Other users keep their own unread status.',
        ],
        'links' => [['href' => 'messages', 'label' => 'Messages', 'icon' => 'notifications']],
    ],
    [
        'id' => 'account', 'title' => 'Profile, settings, and help', 'icon' => 'manage_accounts',
        'items' => [
            '<strong>Profile:</strong> review and update the personal details supported by your account.',
            '<strong>Settings:</strong> manage available email-notification and display preferences. The notification setting controls whether resource update emails are sent to your account.',
            '<strong>Theme:</strong> use the profile menu’s theme control to switch the display mode when available.',
            '<strong>Sign out:</strong> log out from the profile menu when using a shared device.',
        ],
        'links' => [
            ['href' => 'profile', 'label' => 'Profile', 'icon' => 'person'],
            ['href' => 'settings', 'label' => 'Settings', 'icon' => 'settings'],
            ['href' => 'logout', 'label' => 'Log out', 'icon' => 'logout'],
        ],
    ],
    [
        'id' => 'troubleshooting', 'title' => 'Troubleshooting', 'icon' => 'help',
        'items' => [
            '<strong>Upload failed:</strong> check required fields, file type, file size, and your connection. Correct the form and retry.',
            '<strong>Resource is missing:</strong> check My Resources or search the shared library using the title, subject, and format.',
            '<strong>Download failed:</strong> retry once. If it continues, note the resource title and contact the site administrator.',
            '<strong>Message is missing:</strong> open Messages and check the upload date and resource title. Email delivery and in-app messages are separate notifications.',
            '<strong>Account or email settings are unavailable:</strong> use Profile and Settings, or contact the site administrator if the account needs help.',
        ],
        'note' => 'When requesting help, include the resource title, the page you were using, and the error text. Do not share your password.',
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title>Student Resource Dashboard Guide - Kenya EduHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        :root { --sidebar-width: 256px; --header-height: 64px; }
        body.dashboard-support-page { margin: 0; background: #F0F4F9; color: #202124; font-family: Roboto, "Google Sans", Arial, sans-serif; font-size: 14px; }
        body.dashboard-support-page .dashboard-sidebar {
            position: fixed;
            top: var(--header-height);
            left: 0;
            width: var(--sidebar-width);
            height: calc(100vh - var(--header-height));
            overflow-y: auto;
            z-index: 999;
            transition: transform .3s ease;
        }
        body.dashboard-support-page .dashboard-sidebar.collapsed { transform: translateX(-100%); }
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
            body.dashboard-support-page .dashboard-sidebar,
            body.dashboard-support-page .dashboard-sidebar.collapsed { transform: translateX(-100%); }
            body.dashboard-support-page .dashboard-sidebar.show { transform: translateX(0); }
            .support-guide-layout { grid-template-columns: 1fr; }
            .support-guide-nav { position: static; }
            .support-guide-nav-links { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2px; }
        }
        @media (max-width: 480px) {
            .support-guide-title { font-size: 23px; }
            .support-guide-section { padding: 16px; }
            .support-guide-cards, .support-guide-nav-links { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="dashboard-support-page">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <main class="support-guide-main" id="mainContent">
        <div class="container-fluid">
            <div class="support-guide-wrap">
                <h1 class="support-guide-title">Student Resource Dashboard Guide</h1>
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
</body>
</html>
