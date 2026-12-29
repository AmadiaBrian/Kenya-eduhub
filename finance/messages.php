<?php
$finance_manager_name = $_SESSION['finance_manager_name'] ?? 'Finance Manager';
$school_id = (int) ($_SESSION['school_id'] ?? 0);
$messageRows = [];
$messageError = false;
try {
    $stmt = $pdo->prepare("SELECT recipient_name, recipient_phone, recipient_type, message, message_type, status, sent_at FROM sms_logs WHERE school_id = ? AND (LOWER(COALESCE(message_type, '')) LIKE '%fee%' OR LOWER(COALESCE(message_type, '')) LIKE '%payment%' OR LOWER(COALESCE(message_type, '')) LIKE '%invoice%' OR LOWER(COALESCE(message_type, '')) LIKE '%payroll%' OR LOWER(COALESCE(message_type, '')) LIKE '%balance%') ORDER BY sent_at DESC LIMIT 300");
    $stmt->execute([$school_id]);
    $messageRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Finance message history error: ' . $e->getMessage());
    $messageError = true;
}
?>
<!DOCTYPE html>
<html lang="en"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta name="theme-color" content="#FF6B35">
    <title>Messages - <?php echo htmlspecialchars($finance_manager_name, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .finance-page { padding: 28px 32px; }
        .finance-panel { background: #F0F4F9 !important; border: 1px solid #e1e7ef; border-radius: 12px; padding: 20px; }
        .finance-page-title { color: #202124; font-size: 24px; font-weight: 400; margin: 0 0 6px; }
        .finance-message-table th { color: #5f6368; font-size: 12px; font-weight: 600; white-space: nowrap; }
        .finance-message-table, .finance-message-table > :not(caption) > * > * { background-color: #F0F4F9 !important; }
        .finance-message-table td, .finance-message-table th { vertical-align: top; }
        .finance-message-content { min-width: 250px; max-width: 560px; white-space: pre-wrap; overflow-wrap: anywhere; }
        @media (max-width:768px) { .finance-page { padding: 20px 14px; } }
    </style>
</head><body>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/sidebar.php'; ?>
<main class="main-content finance-page" id="mainContent">
    <h1 class="finance-page-title">Messages</h1>
    <p class="text-muted mb-4">Fee, payment, invoice, and payroll notifications for your school.</p>
    <section class="finance-panel">
        <?php if ($messageError): ?>
            <div class="alert alert-warning mb-0">Message history is unavailable. Check that the school SMS log table is installed.</div>
        <?php elseif (!$messageRows): ?>
            <p class="text-muted mb-0">No messages have been recorded yet.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table finance-message-table mb-0">
                <thead><tr><th>Sent</th><th>Recipient</th><th>Type</th><th>Message</th><th>Status</th></tr></thead>
                <tbody><?php foreach ($messageRows as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['sent_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars(($row['recipient_name'] ?: $row['recipient_phone'] ?: 'Unknown') . ' · ' . ($row['recipient_type'] ?: 'recipient'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $row['message_type'] ?: 'message')), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><div class="finance-message-content"><?php echo htmlspecialchars($row['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div></td>
                        <td><span class="badge <?php echo strtolower($row['status'] ?? '') === 'failed' ? 'text-bg-danger' : 'text-bg-success'; ?>"><?php echo htmlspecialchars(ucfirst($row['status'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php endif; ?>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
</body></html>
