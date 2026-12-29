<?php
$examinerMessages = [];
$examinerMessageLoadFailed = false;
$examinerFinancialPattern = '/\b(fee|fees|balance|invoice|payment|paid|payroll|salary|financial|mpesa|m-pesa)\b/i';

try {
    $stmt = $pdo->prepare("SELECT recipient_name, recipient_type, message, message_type, status, sent_at
        FROM sms_logs
        WHERE school_id = ?
          AND LOWER(COALESCE(message_type, '')) NOT REGEXP 'fee|payment|invoice|payroll|balance|financial|salary'
        ORDER BY sent_at DESC
        LIMIT 300");
    $stmt->execute([(int) ($_SESSION['examiner_school_id'] ?? 0)]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $messageRow) {
        if (preg_match($examinerFinancialPattern, (string) ($messageRow['message'] ?? ''))) {
            continue;
        }
        $examinerMessages[] = $messageRow;
    }
} catch (Throwable $e) {
    $examinerMessageLoadFailed = true;
    error_log('Failed to load examiner education messages: ' . $e->getMessage());
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Education Messages - Examiners</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="includes/shell.css">
    <style>
        .messages-wrap { max-width: 1100px; margin: 0 auto; }
        .messages-heading { margin: 0 0 6px; color: #202124; font-size: 24px; font-weight: 500; }
        .messages-intro { margin: 0 0 20px; color: #5f6368; }
        .message-list { overflow: hidden; border: 1px solid #dadce0; border-radius: 12px; background: #fff; }
        .message-item { padding: 18px 20px; border-bottom: 1px solid #e8eaed; }
        .message-item:last-child { border-bottom: 0; }
        .message-meta { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 8px; color: #5f6368; font-size: 12px; }
        .message-type { color: #1a73e8; font-weight: 600; }
        .message-body { margin: 0; color: #202124; line-height: 1.55; white-space: pre-wrap; overflow-wrap: anywhere; }
        .message-empty { padding: 42px 20px; text-align: center; color: #5f6368; }
        .message-empty i { display: block; margin-bottom: 12px; color: #1a73e8; font-size: 28px; }
        @media (max-width: 560px) { .message-meta { flex-direction: column; gap: 4px; } }
    </style>
</head>
<body>
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main-content" id="mainContent">
        <div class="messages-wrap">
            <h1 class="messages-heading">Education messages</h1>
            <p class="messages-intro">School messages about learning, exams, attendance, and other education updates.</p>
            <section class="message-list" aria-label="Education messages">
                <?php if ($examinerMessageLoadFailed): ?>
                    <div class="message-empty"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>Messages could not be loaded right now.</div>
                <?php elseif (!$examinerMessages): ?>
                    <div class="message-empty"><i class="fas fa-bell-slash" aria-hidden="true"></i>No education messages yet.</div>
                <?php else: ?>
                    <?php foreach ($examinerMessages as $messageRow): ?>
                        <article class="message-item">
                            <div class="message-meta">
                                <span class="message-type"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $messageRow['message_type'] ?: 'School update')), ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($messageRow['recipient_type'] ?: 'recipient', ENT_QUOTES, 'UTF-8'); ?></span>
                                <time><?php echo htmlspecialchars($messageRow['sent_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></time>
                            </div>
                            <p class="message-body"><?php echo htmlspecialchars($messageRow['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </div>
    </main>
    <?php require __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
