<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Service temporarily unavailable - Kenya EduHub</title>
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            padding: 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #F0F4F9;
            color: #202124;
            font-family: Roboto, "Segoe UI", Arial, sans-serif;
        }
        .error-container {
            width: min(100%, 460px);
            margin: auto;
            padding: 32px 24px;
            border: 1px solid #dadce0;
            border-radius: 16px;
            background: #F0F4F9;
            text-align: center;
        }
        .error-icon { margin-bottom: 12px; color: #FF6B35; font-size: 42px; }
        .error-title { margin: 0 0 12px; font-size: 22px; font-weight: 500; }
        .error-message { margin: 0 0 24px; color: #5f6368; font-size: 15px; line-height: 1.6; }
        .retry-btn {
            display: inline-block;
            padding: 12px 24px;
            border: 0;
            border-radius: 25px;
            background: #FF6B35;
            color: #fff;
            font-size: 15px;
            cursor: pointer;
            text-decoration: none;
        }
        .retry-btn:hover { background: #e55a2b; }
    </style>
</head>
<body class="database-error-page">
    <main class="error-container" role="alert">
        <div class="error-icon" aria-hidden="true">&#9888;</div>
        <h1 class="error-title">Service temporarily unavailable</h1>
        <p class="error-message">We’re having trouble connecting to the database. Please try again in a moment. If the problem continues, contact your system administrator.</p>
        <button class="retry-btn" type="button" onclick="location.reload()">Try again</button>
    </main>
    <?php require_once __DIR__ . '/includes/copywrite.php'; ?>
    <style>
        body.database-error-page > .kenya-eduhub-footer-unique-2026 {
            flex: 0 0 auto;
            margin: 24px -24px -24px !important;
        }
    </style>
</body>
</html>
