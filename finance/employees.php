<?php
$finance_manager_name = $_SESSION['finance_manager_name'] ?? 'Finance Manager';
$school_id = (int) ($_SESSION['school_id'] ?? 0);
$employeeRows = [];
$employeeError = false;
try {
    $stmt = $pdo->prepare("SELECT e.employee_number, e.full_name, e.employee_type, e.employment_category, e.employment_type, e.salary_payer, e.salary_amount, e.salary_currency, e.salary_rate_basis, e.phone, e.status, bank.bank_name, e.bank_branch, e.bank_account_name, e.bank_account_number, plan.pay_frequency, plan.rate_basis AS plan_rate_basis, plan.rate_amount, plan.currency AS plan_currency, plan.effective_from, plan.effective_to FROM employees e LEFT JOIN banks bank ON bank.id = e.bank_id LEFT JOIN employee_payroll_plans plan ON plan.employee_id = e.id AND plan.school_id = e.school_id AND plan.status = 'active' WHERE e.school_id = ? ORDER BY e.full_name, plan.effective_from DESC");
    $stmt->execute([$school_id]);
    $employeeRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Finance employee list error: ' . $e->getMessage());
    $employeeError = true;
}
?>
<!DOCTYPE html>
<html lang="en"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta name="theme-color" content="#FF6B35">
    <title>Employees - <?php echo htmlspecialchars($finance_manager_name, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .finance-page { padding: 28px 32px; }
        .finance-panel { background: #F0F4F9; border: 1px solid #e1e7ef; border-radius: 12px; padding: 20px; }
        .finance-page-title { color: #202124; font-size: 24px; font-weight: 400; margin: 0 0 6px; }
        .finance-employee-table, .finance-employee-table > :not(caption) > * > * { background-color: #F0F4F9 !important; }
        .finance-employee-table th { color: #5f6368; font-size: 12px; font-weight: 600; white-space: nowrap; }
        .finance-employee-table td, .finance-employee-table th { vertical-align: top; }
        .employee-detail { min-width: 180px; }
        @media (max-width:768px) { .finance-page { padding: 20px 14px; } }
    </style>
</head><body>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/sidebar.php'; ?>
<main class="main-content finance-page" id="mainContent">
    <h1 class="finance-page-title">Employees</h1>
    <p class="text-muted mb-4">Employee and pay destination details for your school. Employee records are managed by the School portal.</p>
    <section class="finance-panel">
        <?php if ($employeeError): ?>
            <div class="alert alert-warning mb-0">Employee and pay details are unavailable. Confirm the employee and payroll database setup has been applied.</div>
        <?php elseif (!$employeeRows): ?>
            <p class="text-muted mb-0">No employees are recorded for this school.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table finance-employee-table mb-0">
                <thead><tr><th>Employee</th><th>Employment</th><th>Pay plan</th><th>Rate</th><th>M-Pesa phone</th><th>Bank destination</th><th>Status</th></tr></thead>
                <tbody><?php foreach ($employeeRows as $employee):
                    $rate = $employee['rate_amount'] ?? $employee['salary_amount'];
                    $basis = $employee['plan_rate_basis'] ?? $employee['salary_rate_basis'];
                    $currency = $employee['plan_currency'] ?? ($employee['salary_currency'] ?: 'KES');
                    $bankDetail = trim(implode(' · ', array_filter([$employee['bank_name'] ?? '', $employee['bank_branch'] ?? '', $employee['bank_account_number'] ?? ''])));
                ?>
                    <tr>
                        <td class="employee-detail"><strong><?php echo htmlspecialchars($employee['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong><div class="small text-muted"><?php echo htmlspecialchars($employee['employee_number'] ?: 'No employee number', ENT_QUOTES, 'UTF-8'); ?></div><div class="small text-muted"><?php echo htmlspecialchars($employee['employee_type'] ?: 'Employee', ENT_QUOTES, 'UTF-8'); ?></div></td>
                        <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $employee['employment_category'] ?: 'school_board')), ENT_QUOTES, 'UTF-8'); ?><div class="small text-muted"><?php echo htmlspecialchars($employee['employment_type'] ?: '', ENT_QUOTES, 'UTF-8'); ?></div><div class="small text-muted">Payer: <?php echo htmlspecialchars(ucfirst($employee['salary_payer'] ?: 'unknown'), ENT_QUOTES, 'UTF-8'); ?></div></td>
                        <td><?php echo htmlspecialchars($employee['pay_frequency'] ? ucwords(str_replace('_', ' ', $employee['pay_frequency'])) : 'No active payroll plan', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo $rate !== null ? htmlspecialchars($currency, ENT_QUOTES, 'UTF-8') . ' ' . number_format((float)$rate, 2) . ' / ' . htmlspecialchars(str_replace('per_', '', (string)$basis), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                        <td><?php echo htmlspecialchars($employee['phone'] ?: 'Not provided', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="employee-detail"><?php echo htmlspecialchars($bankDetail ?: 'No bank destination saved', ENT_QUOTES, 'UTF-8'); ?><?php if (!empty($employee['bank_account_name'])): ?><div class="small text-muted"><?php echo htmlspecialchars($employee['bank_account_name'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?></td>
                        <td><?php echo htmlspecialchars(ucfirst($employee['status'] ?: 'unknown'), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php endif; ?>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
</body></html>
