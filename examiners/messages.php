<?php
$examinerMessages = [];
$examinerMessageLoadFailed = false;
$examinerFinancialPattern = '/\b(fee|fees|balance|invoice|payment|paid|payroll|salary|financial|mpesa|m-pesa)\b/i';

try {
    $stmt = $pdo->prepare("SELECT id, recipient_name, recipient_type, message, message_type, status, sent_at
        FROM sms_logs
        WHERE school_id = ?
          AND LOWER(COALESCE(message_type, '')) <> 'custom'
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

// Opening this examiner's inbox marks the education messages currently shown as read.
if (!$examinerMessageLoadFailed && $examinerMessages) {
    $latestVisibleMessageId = max(array_map(static fn($row) => (int) ($row['id'] ?? 0), $examinerMessages));
    if ($latestVisibleMessageId > 0) {
        try {
            $readStateStmt = $pdo->prepare('INSERT INTO examiner_message_read_state (examiner_id, last_seen_sms_log_id, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP) ON DUPLICATE KEY UPDATE last_seen_sms_log_id = GREATEST(last_seen_sms_log_id, VALUES(last_seen_sms_log_id)), updated_at = CURRENT_TIMESTAMP');
            $readStateStmt->execute([(int) ($_SESSION['examiner_id'] ?? 0), $latestVisibleMessageId]);
        } catch (Throwable $e) {
            error_log('Failed to mark examiner messages read: ' . $e->getMessage());
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Education Messages - Examiners</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
        body.examiner-messages-page .main-content .message-list,
        body.examiner-messages-page .main-content .message-item,
        body.examiner-messages-page .main-content .message-empty {
            background: #F0F4F9 !important;
            background-color: #F0F4F9 !important;
        }
        body.examiner-messages-page .main-content .message-list { border-color: #dadce0 !important; }
        @media (max-width: 560px) { .message-meta { flex-direction: column; gap: 4px; } }
    </style>
</head>
<body class="examiner-messages-page">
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
