<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title><?php echo htmlspecialchars($examiner_page_title, ENT_QUOTES, 'UTF-8'); ?> - Examiners</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="includes/shell.css">
    <style>
        body.examiner-info-page { font-family: 'Google Sans', 'Roboto', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 14px; }
        .portal-info-wrap { width: min(1120px, 100%); margin: 0 auto; }
        .portal-info-heading { margin: 0 0 6px; color: #202124; font-size: 26px; font-weight: 500; }
        .portal-info-intro { margin: 0 0 22px; color: #5f6368; line-height: 1.55; }
        .portal-info-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .portal-info-card {
            min-width: 0;
            padding: 20px;
            border: 1px solid #dadce0;
            border-radius: 12px;
            background: #F0F4F9;
        }
        .portal-info-card-heading { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; }
        .portal-info-icon {
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #e8eaed;
            color: #5f6368;
            font-size: 17px;
        }
        .portal-info-card h2 { margin: 0; color: #202124; font-size: 17px; font-weight: 500; }
        .portal-info-card > p { margin: 0 0 16px; color: #5f6368; line-height: 1.5; }
        .portal-info-list { margin: 0; }
        .portal-info-row { display: grid; grid-template-columns: minmax(115px, .75fr) minmax(0, 1.25fr); gap: 14px; padding: 10px 0; border-top: 1px solid #dadce0; }
        .portal-info-row dt { margin: 0; color: #5f6368; font-weight: 400; }
        .portal-info-row dd { margin: 0; color: #202124; font-weight: 500; overflow-wrap: anywhere; }
        .portal-info-link { display: inline-flex; align-items: center; gap: 9px; margin-top: 15px; color: #1a73e8; font-weight: 500; text-decoration: none; }
        .portal-info-link:hover { text-decoration: underline; }
        .portal-info-note { padding: 18px 20px; border: 1px solid #dadce0; border-radius: 12px; color: #3c4043; background: #F0F4F9; line-height: 1.6; }
        @media (max-width: 700px) {
            .portal-info-grid { grid-template-columns: 1fr; }
            .portal-info-heading { font-size: 23px; }
        }
        @media (max-width: 420px) {
            .portal-info-row { grid-template-columns: 1fr; gap: 4px; }
            .portal-info-card { padding: 16px; }
        }
    </style>
</head>
<body class="examiner-info-page">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main-content" id="mainContent">
        <div class="container-fluid">
        <div class="portal-info-wrap">
            <h1 class="portal-info-heading"><?php echo htmlspecialchars($examiner_page_title, ENT_QUOTES, 'UTF-8'); ?></h1>
            <?php if (!empty($examiner_page_intro)): ?>
                <p class="portal-info-intro"><?php echo htmlspecialchars($examiner_page_intro, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
            <?php if (!empty($examiner_page_sections) && is_array($examiner_page_sections)): ?>
                <div class="portal-info-grid">
                    <?php foreach ($examiner_page_sections as $section): ?>
                        <section class="portal-info-card">
                            <div class="portal-info-card-heading">
                                <span class="portal-info-icon"><i class="fas <?php echo htmlspecialchars($section['icon'] ?? 'fa-circle-info', ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i></span>
                                <h2><?php echo htmlspecialchars($section['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h2>
                            </div>
                            <?php if (!empty($section['description'])): ?>
                                <p><?php echo htmlspecialchars($section['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($section['items']) && is_array($section['items'])): ?>
                                <dl class="portal-info-list">
                                    <?php foreach ($section['items'] as $item): ?>
                                        <div class="portal-info-row">
                                            <dt><?php echo htmlspecialchars($item['label'] ?? '', ENT_QUOTES, 'UTF-8'); ?></dt>
                                            <dd><?php echo htmlspecialchars((string) ($item['value'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></dd>
                                        </div>
                                    <?php endforeach; ?>
                                </dl>
                            <?php endif; ?>
                            <?php if (!empty($section['link']['href']) && !empty($section['link']['label'])): ?>
                                <a class="portal-info-link" href="<?php echo htmlspecialchars($section['link']['href'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($section['link']['label'], ENT_QUOTES, 'UTF-8'); ?>
                                    <i class="fas <?php echo htmlspecialchars($section['link']['icon'] ?? 'fa-arrow-right', ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i>
                                </a>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <section class="portal-info-note"><?php echo $examiner_page_body ?? ''; ?></section>
            <?php endif; ?>
        </div>
        </div>
    </main>
    <?php require __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
