<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($examiner_page_title, ENT_QUOTES, 'UTF-8'); ?> - Examiners</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="includes/shell.css">
</head>
<body>
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main-content" id="mainContent">
        <section style="max-width: 760px; padding: 24px; border: 1px solid #dadce0; border-radius: 12px; background: #fff;">
            <h1><?php echo htmlspecialchars($examiner_page_title, ENT_QUOTES, 'UTF-8'); ?></h1>
            <p><?php echo $examiner_page_body; ?></p>
        </section>
    </main>
    <?php require __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
