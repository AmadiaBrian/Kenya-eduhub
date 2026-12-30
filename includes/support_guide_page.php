<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title><?php echo htmlspecialchars($support_portal_title, ENT_QUOTES, 'UTF-8'); ?> Guide - Kenya EduHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        body.support-guide-page { margin: 0; background: #F0F4F9; color: #202124; font-family: 'Google Sans', 'Roboto', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 14px; }
        .support-guide-main { min-height: calc(100vh - 64px); margin-left: 256px; margin-top: 64px; padding: 24px 24px 88px; transition: margin-left .3s ease; }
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
        .support-guide-content { min-width: 0; display: grid; gap: 16px; }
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
            .support-guide-title { font-size: 23px; }
            .support-guide-section { padding: 16px; }
            .support-guide-cards { grid-template-columns: 1fr; }
            .support-guide-nav-links { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="support-guide-page">
    <?php require $support_header_file; ?>
    <?php require $support_sidebar_file; ?>
    <main class="support-guide-main" id="mainContent">
        <div class="support-guide-wrap">
            <h1 class="support-guide-title"><?php echo htmlspecialchars($support_portal_title, ENT_QUOTES, 'UTF-8'); ?> Support Guide</h1>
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
                                <ol class="support-guide-steps">
                                    <?php foreach ($section['steps'] as $step): ?><li><?php echo $step; ?></li><?php endforeach; ?>
                                </ol>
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
    </main>
    <?php require $support_footer_file; ?>
</body>
</html>
