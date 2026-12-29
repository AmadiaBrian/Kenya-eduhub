<?php
$finance_manager_name = $_SESSION['finance_manager_name'] ?? 'Finance Manager';
$school_id = (int) ($_SESSION['school_id'] ?? 0);
if (empty($_SESSION['payroll_csrf_token'])) $_SESSION['payroll_csrf_token'] = bin2hex(random_bytes(32));
$payrollRows = [];
$payrollError = null;
try {
    $stmt = $pdo->prepare("SELECT e.id, e.employee_number, e.full_name, e.employee_type, e.employment_category, e.salary_payer, e.status AS employee_status, p.id AS plan_id, p.pay_frequency, p.rate_basis, p.rate_amount, p.currency, p.effective_from, p.effective_to, p.status AS plan_status, (SELECT COALESCE(SUM(period.amount_due), 0) FROM employee_payroll_periods period WHERE period.payroll_plan_id = p.id AND period.employee_id = e.id AND period.status <> 'cancelled') AS total_due, (SELECT COALESCE(SUM(payment.amount), 0) FROM employee_payroll_payments payment JOIN employee_payroll_periods period ON period.id = payment.payroll_period_id AND period.employee_id = payment.employee_id WHERE period.payroll_plan_id = p.id AND period.employee_id = e.id) AS total_paid FROM employees e LEFT JOIN employee_payroll_plans p ON p.employee_id = e.id AND p.school_id = e.school_id AND p.status = 'active' WHERE e.school_id = ? ORDER BY e.full_name, p.effective_from DESC");
    $stmt->execute([$school_id]);
    $payrollRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Finance payroll overview error: ' . $e->getMessage());
    $payrollError = 'Payroll data is unavailable. Confirm the employee payroll setup has been applied and try again.';
}
$openPeriods = [];
try {
    $stmt = $pdo->prepare("SELECT period.id, period.period_start, period.period_end, period.amount_due, period.status, employee.full_name, employee.phone, employee.bank_account_number, employee.bank_account_name, employee.bank_branch, bank.bank_name, bank.paybill_number, (SELECT COALESCE(SUM(payment.amount),0) FROM employee_payroll_payments payment WHERE payment.payroll_period_id = period.id) AS amount_paid, (SELECT COALESCE(SUM(disbursement.amount),0) FROM employee_payroll_disbursements disbursement WHERE disbursement.payroll_period_id = period.id AND disbursement.status IN ('initiating','pending')) AS amount_pending FROM employee_payroll_periods period JOIN employee_payroll_plans plan ON plan.id = period.payroll_plan_id AND plan.school_id = ? JOIN employees employee ON employee.id = period.employee_id AND employee.school_id = plan.school_id LEFT JOIN banks bank ON bank.id = employee.bank_id WHERE period.status IN ('pending','partially_paid') ORDER BY period.due_date, employee.full_name");
    $stmt->execute([$school_id]);
    $openPeriods = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Finance open payroll periods error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta name="theme-color" content="#FF6B35">
    <title>Payroll - <?php echo htmlspecialchars($finance_manager_name, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .finance-page { padding: 28px 32px; }
        .finance-panel { background: #F0F4F9 !important; border: 1px solid #e1e7ef; border-radius: 12px; padding: 20px; }
        .finance-payroll-table, .finance-payroll-table > :not(caption) > * > * { background-color: #F0F4F9 !important; }
        .finance-page-title { color: #202124; font-size: 24px; font-weight: 400; margin: 0 0 6px; }
        .finance-payroll-table th { color: #5f6368; font-size: 12px; font-weight: 600; white-space: nowrap; }
        .finance-payroll-table td, .finance-payroll-table th { vertical-align: middle; }
        @media (max-width:768px) { .finance-page { padding: 20px 14px; } }
    </style>
</head><body>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/sidebar.php'; ?>
<main class="main-content finance-page" id="mainContent">
    <h1 class="finance-page-title">Payroll</h1>
    <p class="text-muted mb-4">Review employee pay plans, amounts due, and recorded payments for your school.</p>
    <?php if ($payrollError): ?>
        <div class="finance-panel alert alert-warning mb-0"><?php echo htmlspecialchars($payrollError, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php elseif (!$payrollRows): ?>
        <section class="finance-panel"><p class="text-muted mb-0">No employee payroll plans or employees are recorded for this school yet.</p></section>
    <?php else: ?>
        <section class="finance-panel">
            <div class="table-responsive"><table class="table finance-payroll-table mb-0">
                <thead><tr><th>Employee</th><th>Role</th><th>Pay plan</th><th>Rate</th><th>Plan dates</th><th>Total due</th><th>Paid</th><th>Balance</th></tr></thead>
                <tbody><?php foreach ($payrollRows as $row):
                    $due = (float) ($row['total_due'] ?? 0);
                    $paid = (float) ($row['total_paid'] ?? 0);
                    $currency = $row['currency'] ?: 'KES';
                ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($row['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong><div class="small text-muted"><?php echo htmlspecialchars($row['employee_number'] ?: 'No employee number', ENT_QUOTES, 'UTF-8'); ?></div></td>
                        <td><?php echo htmlspecialchars($row['employee_type'] ?: 'Employee', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo $row['plan_id'] ? htmlspecialchars(ucwords(str_replace('_', ' ', $row['pay_frequency'])), ENT_QUOTES, 'UTF-8') : '<span class="text-muted">No active plan</span>'; ?></td>
                        <td><?php echo $row['plan_id'] ? htmlspecialchars($currency, ENT_QUOTES, 'UTF-8') . ' ' . number_format((float) $row['rate_amount'], 2) . ' / ' . htmlspecialchars(str_replace('per_', '', $row['rate_basis']), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                        <td><?php echo $row['plan_id'] ? htmlspecialchars($row['effective_from'] . ($row['effective_to'] ? ' to ' . $row['effective_to'] : ' onward'), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                        <td><?php echo htmlspecialchars($currency, ENT_QUOTES, 'UTF-8'); ?> <?php echo number_format($due, 2); ?></td>
                        <td><?php echo htmlspecialchars($currency, ENT_QUOTES, 'UTF-8'); ?> <?php echo number_format($paid, 2); ?></td>
                        <td><strong><?php echo htmlspecialchars($currency, ENT_QUOTES, 'UTF-8'); ?> <?php echo number_format(max(0, $due - $paid), 2); ?></strong></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table></div>
        </section>
        <section class="finance-panel mt-4">
            <h2 class="h5 mb-3">Pay an open payroll period</h2>
            <?php if (!$openPeriods): ?>
                <p class="text-muted mb-0">There are no unpaid payroll periods to pay.</p>
            <?php else: ?>
                <div class="table-responsive"><table class="table finance-payroll-table mb-0">
                    <thead><tr><th>Employee</th><th>Period</th><th>Remaining</th><th>Payment</th></tr></thead>
                    <tbody><?php foreach ($openPeriods as $period):
                        $remaining = max(0, (float)$period['amount_due'] - (float)$period['amount_paid'] - (float)$period['amount_pending']);
                        if ($remaining <= 0) continue;
                    ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($period['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td><?php echo htmlspecialchars($period['period_start'] . ' – ' . $period['period_end'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>KES <?php echo number_format($remaining, 2); ?></td>
                            <td>
                                <form class="finance-payroll-payment-form d-flex flex-wrap gap-2 align-items-center" data-period-id="<?php echo (int)$period['id']; ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['payroll_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="period_id" value="<?php echo (int)$period['id']; ?>">
                                    <input class="form-control form-control-sm" name="amount" type="number" min="1" max="<?php echo (int)floor($remaining); ?>" step="1" value="<?php echo (int)floor($remaining); ?>" required aria-label="Payment amount">
                                    <select class="form-select form-select-sm" name="payment_method" required aria-label="Payment method"><option value="">Method</option><option value="mpesa_b2c" <?php echo !empty($period['phone']) ? 'selected' : ''; ?>>M-Pesa B2C · Phone</option><option value="mpesa_b2b" <?php echo empty($period['phone']) && !empty($period['bank_account_number']) ? 'selected' : ''; ?>>M-Pesa B2B · Bank</option></select>
                                    <button class="btn btn-primary btn-sm" type="submit">Pay</button>
                                    <span class="small text-muted payment-feedback" aria-live="polite"></span>
                                </form>
                                <div class="small text-muted mt-1">B2C: <?php echo htmlspecialchars($period['phone'] ?: 'Add employee phone', ENT_QUOTES, 'UTF-8'); ?> · B2B: <?php echo htmlspecialchars(trim(($period['bank_name'] ?? '') . ' ' . ($period['bank_account_number'] ?? '')) ?: 'Add bank account and Paybill', ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table></div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
<div id="financePayrollDialog" hidden style="position:fixed;inset:0;background:rgba(32,33,36,.48);z-index:2100;align-items:center;justify-content:center;padding:20px">
    <section style="max-width:420px;width:100%;padding:26px;border-radius:18px;background:#F0F4F9;border:1px solid #d7dce2;text-align:center">
        <span id="financePayrollDialogIcon" class="material-symbols-outlined" style="font-size:42px;color:#ff6b35">progress_activity</span>
        <h2 id="financePayrollDialogTitle" class="h5 mt-2">Processing payroll</h2>
        <p id="financePayrollDialogMessage" class="text-muted mb-0">Waiting for M-Pesa confirmation.</p>
        <button id="financePayrollDialogClose" class="btn btn-primary mt-3" type="button" hidden>Close</button>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
<script>
document.querySelectorAll('.finance-payroll-payment-form').forEach(form => form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    const feedback = form.querySelector('.payment-feedback');
    button.disabled = true;
    feedback.textContent = '';
    const dialog = document.getElementById('financePayrollDialog');
    const title = document.getElementById('financePayrollDialogTitle');
    const message = document.getElementById('financePayrollDialogMessage');
    const icon = document.getElementById('financePayrollDialogIcon');
    const close = document.getElementById('financePayrollDialogClose');
    const show = (heading, detail, symbol, closable) => {
        dialog.hidden = false; dialog.style.display = 'flex'; title.textContent = heading; message.textContent = detail; icon.textContent = symbol; close.hidden = !closable;
    };
    close.onclick = () => { dialog.hidden = true; dialog.style.display = 'none'; };
    show('Starting payroll payment', 'Sending the request to M-Pesa. Keep this page open.', 'progress_activity', false);
    try {
        const response = await fetch('api/initiate_payroll_payment.php', { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Payment could not be started.');
        for (let attempt = 0; attempt < 120; attempt++) {
            await new Promise(resolve => setTimeout(resolve, 3000));
            const statusResponse = await fetch(`api/check_payroll_status.php?disbursement_id=${encodeURIComponent(result.disbursement_id)}`, { cache: 'no-store', headers: { Accept: 'application/json' } });
            const status = await statusResponse.json();
            if (!statusResponse.ok || !status.success) throw new Error(status.message || 'Could not check the payment status.');
            if (status.status === 'completed') {
                const receipt = status.receipt ? ` Receipt: ${status.receipt}.` : '';
                show('Payment successful', `KES ${Number(status.amount).toLocaleString()} was paid to ${status.employee_name}.${receipt}`, 'check_circle', true);
                feedback.textContent = 'Payment confirmed.';
                window.setTimeout(() => window.location.reload(), 2500);
                return;
            }
            if (status.status === 'failed') throw new Error(status.message || 'M-Pesa reported that the payment failed.');
            show('Processing payment', `Waiting for M-Pesa confirmation (${attempt + 1}/120). Do not submit again.`, 'progress_activity', false);
        }
        show('Awaiting confirmation', 'The request is still pending. Check this payroll page again shortly.', 'info', true);
    } catch (error) {
        show('Payment not completed', error.message, 'error', true);
        feedback.textContent = error.message;
        button.disabled = false;
    }
}));
</script>
</body></html>
