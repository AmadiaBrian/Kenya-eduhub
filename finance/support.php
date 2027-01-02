<?php $finance_manager_name = $_SESSION['finance_manager_name'] ?? 'Finance Manager'; ?>
<!DOCTYPE html>
<html lang="en"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta name="theme-color" content="#FF6B35">
    <title>Support - <?php echo htmlspecialchars($finance_manager_name, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>.finance-page{padding:28px 32px}.finance-panel{max-width:760px;background:var(--card-bg,#fff);border:1px solid #e1e7ef;border-radius:12px;padding:24px}.finance-page-title{font-size:24px;font-weight:400}@media(max-width:768px){.finance-page{padding:20px 14px}}@media(max-width:480px){.finance-page + .kenya-eduhub-footer-unique-2026 .kenya-eduhub-footer-text-unique-2026{flex-direction:row!important;flex-wrap:nowrap!important;justify-content:center;gap:2px!important;white-space:nowrap;font-size:clamp(9px,2.6vw,12px)}}</style>
</head><body>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/sidebar.php'; ?>
<main class="main-content finance-page" id="mainContent">
    <h1 class="finance-page-title">Support</h1>
    <section class="finance-panel">
        <span class="material-symbols-outlined text-warning" aria-hidden="true">support_agent</span>
        <h2 class="h5 mt-2">Finance portal support</h2>
        <p class="text-muted mb-0">For help with fees, payment records, payroll, or your account, contact your school administrator or Kenya EduHub support team.</p>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
</body></html>
