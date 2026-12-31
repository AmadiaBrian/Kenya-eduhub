<?php
http_response_code(404);
$requestedPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$scriptDirectory = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/404.php'))), '/');
$portalDirectories = ['admin', 'dashboard', 'schools', 'teachers', 'parents', 'finance', 'finance-managers', 'examiners', 'librarians', 'libraries'];
if (in_array(basename($scriptDirectory), $portalDirectories, true)) {
    $scriptDirectory = rtrim(str_replace('\\', '/', dirname($scriptDirectory)), '/');
}
$homeUrl = ($scriptDirectory === '' ? '' : $scriptDirectory) . '/';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title>Page not found - Kenya EduHub</title>
    <style>
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; padding: 24px; display: flex; flex-direction: column; background: #F0F4F9; color: #202124; font-family: Roboto, "Google Sans", Arial, sans-serif; }
        .not-found-header { width: min(100%, 1080px); margin: 0 auto; }
        .not-found-main { width: min(100%, 560px); margin: auto; padding: 34px 28px; border: 1px solid #dadce0; border-radius: 18px; background: #F0F4F9; text-align: center; }
        .not-found-icon { width: 58px; height: 58px; margin: 0 auto 16px; display: grid; place-items: center; border-radius: 50%; background: #fce8dc; color: #c65314; font-size: 30px; font-weight: 600; }
        h1 { margin: 0 0 10px; font-size: 25px; font-weight: 500; }
        .not-found-copy { margin: 0 auto 22px; max-width: 420px; color: #5f6368; line-height: 1.6; }
        .not-found-actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 10px; }
        .not-found-actions a, .not-found-actions button { min-height: 42px; display: inline-flex; align-items: center; justify-content: center; padding: 10px 18px; border: 1px solid #dadce0; border-radius: 22px; background: transparent; color: #3c4043; font: inherit; font-weight: 500; text-decoration: none; cursor: pointer; }
        .not-found-actions .home-link { border-color: #e87524; background: #e87524; color: #fff; }
        .not-found-actions a:hover, .not-found-actions button:hover { filter: brightness(.96); }
        .not-found-path { margin: 22px 0 0; color: #80868b; font-size: 12px; overflow-wrap: anywhere; }
        .not-found-footer { padding-top: 18px; color: #5f6368; font-size: 12px; text-align: center; }
        @media (max-width: 520px) { body { padding: 18px 14px; } .not-found-main { padding: 28px 18px; } h1 { font-size: 22px; } .not-found-actions { flex-direction: column; } .not-found-actions a, .not-found-actions button { width: 100%; } }
    </style>
</head>
<body>
    <header class="not-found-header">
        <?php require __DIR__ . '/includes/logo.php'; ?>
    </header>
    <main class="not-found-main">
        <div class="not-found-icon" aria-hidden="true">404</div>
        <h1>We can’t find that page</h1>
        <p class="not-found-copy">The link may be outdated, or the page may have moved. Check the address or return to the Kenya EduHub home page.</p>
        <div class="not-found-actions">
            <a class="home-link" href="<?php echo htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>">Go to home page</a>
            <button type="button" onclick="if (history.length > 1) { history.back(); } else { location.href = <?php echo json_encode($homeUrl); ?>; }">Go back</button>
        </div>
        <p class="not-found-path">Requested address: <?php echo htmlspecialchars($requestedPath, ENT_QUOTES, 'UTF-8'); ?></p>
    </main>
    <footer class="not-found-footer">&copy; <?php echo date('Y'); ?> Kenya EduHub. All rights reserved.</footer>
</body>
</html>
