<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($pdo)) {
    require_once __DIR__ . '/../config.php';
}
if (!isset($_SESSION['school_id'], $_SESSION['school_token'])) {
    header('Location: login');
    exit;
}

$schoolId = (int)$_SESSION['school_id'];
if (empty($_SESSION['payroll_csrf_token'])) {
    $_SESSION['payroll_csrf_token'] = bin2hex(random_bytes(32));
}
$payrollFlash = $_SESSION['payroll_flash'] ?? null;
unset($_SESSION['payroll_flash']);

function payrollPostedDate($value, $label) {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        throw new InvalidArgumentException("Enter a valid $label.");
    }
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException("Enter a valid $label.");
    }
    return $value;
}

function payrollPostedAmount($value, $label, $allowZero = false) {
    if (!is_string($value) && !is_numeric($value)) {
        throw new InvalidArgumentException("Enter a valid $label.");
    }
    $value = (string)$value;
    if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $value) || (!$allowZero && (float)$value <= 0)) {
        throw new InvalidArgumentException("Enter a valid $label.");
    }
    return $value;
}

$payrollActions = ['create_plan', 'create_period', 'end_plan', 'delete_plan', 'delete_period', 'delete_payment'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', $payrollActions, true)) {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($_SESSION['payroll_csrf_token'], $submittedToken)) {
        $_SESSION['payroll_flash'] = ['type' => 'danger', 'message' => 'Your session expired. Refresh the page and try again.'];
        header('Location: payroll');
        exit;
    }

    $action = $_POST['action'];
    try {
        if ($action === 'create_plan') {
            $employeeId = filter_var($_POST['employee_id'] ?? null, FILTER_VALIDATE_INT);
            $frequency = $_POST['pay_frequency'] ?? '';
            $rateBasis = $_POST['rate_basis'] ?? '';
            $allowedBases = [
                'daily' => ['per_day'],
                'weekly' => ['per_day', 'per_week'],
                'monthly' => ['per_month'],
                'end_of_contract' => ['contract_total']
            ];
            if ($employeeId === false || $employeeId < 1 || !isset($allowedBases[$frequency])
                || !in_array($rateBasis, $allowedBases[$frequency], true)) {
                throw new InvalidArgumentException('Choose a valid employee, pay timing, and rate basis.');
            }
            $rateAmount = payrollPostedAmount($_POST['rate_amount'] ?? '', 'pay rate');
            $effectiveFrom = payrollPostedDate($_POST['effective_from'] ?? '', 'plan start date');
            $effectiveTo = ($_POST['effective_to'] ?? '') === '' ? null : payrollPostedDate($_POST['effective_to'], 'plan end date');
            if ($effectiveTo !== null && $effectiveTo < $effectiveFrom) {
                throw new InvalidArgumentException('Plan end date must be on or after its start date.');
            }
            if ($frequency === 'end_of_contract' && $effectiveTo === null) {
                throw new InvalidArgumentException('Set the contract completion date for an end-of-contract plan.');
            }
            if ($frequency === 'end_of_contract') {
                $stmt = $pdo->query(
                    "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_payroll_plans' AND COLUMN_NAME = 'pay_frequency'"
                );
                if (strpos((string)$stmt->fetchColumn(), 'end_of_contract') === false) {
                    throw new InvalidArgumentException('Run database/new/setup_employee_payroll.sql in users_db to enable contract-completion plans.');
                }
            }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "SELECT id, salary_payer, employment_category FROM employees
                 WHERE id = ? AND school_id = ? AND status = 'active' LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$employeeId, $schoolId]);
            $employee = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$employee) throw new InvalidArgumentException('The selected active employee was not found.');
            if ($employee['salary_payer'] === 'government' || $employee['employment_category'] === 'government') {
                throw new InvalidArgumentException('Government-paid employees cannot be enrolled in school payroll.');
            }
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM employee_payroll_plans
                 WHERE employee_id = ? AND status = 'active'"
            );
            $stmt->execute([$employeeId]);
            if ((int)$stmt->fetchColumn() > 0) {
                throw new InvalidArgumentException('This employee already has an active payroll plan. End that plan before adding another.');
            }

            $stmt = $pdo->prepare(
                "INSERT INTO employee_payroll_plans
                    (school_id, employee_id, pay_frequency, rate_basis, rate_amount, currency,
                     effective_from, effective_to, status, pay_day_of_week, pay_day_of_month)
                 VALUES (?, ?, ?, ?, ?, 'KES', ?, ?, 'active', NULL, NULL)"
            );
            $stmt->execute([$schoolId, $employeeId, $frequency, $rateBasis, $rateAmount, $effectiveFrom, $effectiveTo]);
            $pdo->commit();
            $_SESSION['payroll_flash'] = ['type' => 'success', 'message' => 'Payroll plan added. Create pay periods from this plan as work is completed.'];
        } elseif ($action === 'create_period') {
            $planId = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT);
            if ($planId === false || $planId < 1) throw new InvalidArgumentException('Choose a payroll plan.');
            $stmt = $pdo->prepare(
                "SELECT id, employee_id, pay_frequency, rate_basis, rate_amount, effective_from, effective_to, status
                 FROM employee_payroll_plans WHERE id = ? AND school_id = ? LIMIT 1"
            );
            $stmt->execute([$planId, $schoolId]);
            $plan = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$plan || $plan['status'] !== 'active') throw new InvalidArgumentException('Choose an active payroll plan.');

            $periodStart = payrollPostedDate($_POST['period_start'] ?? '', 'period start');
            $periodEnd = payrollPostedDate($_POST['period_end'] ?? '', 'period end');
            $dueDate = ($_POST['due_date'] ?? '') === '' ? $periodEnd : payrollPostedDate($_POST['due_date'], 'due date');
            if ($periodEnd < $periodStart || $periodStart < $plan['effective_from']
                || ($plan['effective_to'] !== null && $periodEnd > $plan['effective_to'])) {
                throw new InvalidArgumentException('Pay period dates must fit within the active plan dates.');
            }
            if ($plan['pay_frequency'] === 'daily' && $periodStart !== $periodEnd) {
                throw new InvalidArgumentException('A daily payroll period must cover one date.');
            }
            if ($plan['pay_frequency'] === 'end_of_contract'
                && ($plan['effective_to'] === null || $periodStart !== $plan['effective_to'] || $periodEnd !== $plan['effective_to'])) {
                throw new InvalidArgumentException('An end-of-contract period must use the contract completion date.');
            }
            $units = filter_var($_POST['units_worked'] ?? '1', FILTER_VALIDATE_INT);
            if ($units === false || $units < 1) {
                throw new InvalidArgumentException('Units worked must be a whole number of at least 1.');
            }
            if (in_array($plan['rate_basis'], ['per_week', 'per_month', 'contract_total'], true)) $units = '1';
            $amountDue = number_format((float)$plan['rate_amount'] * (float)$units, 2, '.', '');

            $stmt = $pdo->prepare(
                "INSERT INTO employee_payroll_periods
                    (payroll_plan_id, employee_id, period_start, period_end, due_date,
                     units_worked, rate_amount, amount_due, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
            );
            $stmt->execute([$planId, (int)$plan['employee_id'], $periodStart, $periodEnd, $dueDate, $units, $plan['rate_amount'], $amountDue]);
            $_SESSION['payroll_flash'] = ['type' => 'success', 'message' => 'Payroll period created as pending. No payment has been recorded yet.'];
        } elseif ($action === 'disabled_legacy_record_payment') {
            $periodId = filter_var($_POST['period_id'] ?? null, FILTER_VALIDATE_INT);
            if ($periodId === false || $periodId < 1) throw new InvalidArgumentException('Choose a payroll period.');
            $amount = payrollPostedAmount($_POST['amount'] ?? '', 'payment amount');
            $paidOn = payrollPostedDate($_POST['paid_on'] ?? '', 'payment date');
            $method = $_POST['payment_method'] ?? 'other';
            if (!in_array($method, ['mpesa_b2b','mpesa_b2c'], true)) {
                throw new InvalidArgumentException('Choose a valid payment method.');
            }
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "SELECT pp.id, pp.employee_id, pp.amount_due, pp.status
                 FROM employee_payroll_periods pp JOIN employees e ON e.id = pp.employee_id
                 WHERE pp.id = ? AND e.school_id = ? FOR UPDATE"
            );
            $stmt->execute([$periodId, $schoolId]);
            $period = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$period || $period['status'] === 'cancelled') throw new InvalidArgumentException('Choose an open payroll period.');
            $stmt = $pdo->prepare(
                "SELECT e.bank_account_name, e.bank_account_number, e.bank_branch, e.phone, b.bank_name
                 FROM employees e LEFT JOIN banks b ON b.id = e.bank_id
                 WHERE e.id = ? AND e.school_id = ? LIMIT 1"
            );
            $stmt->execute([(int)$period['employee_id'], $schoolId]);
            $destination = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $hasDestinationColumns = (int)$pdo->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_payroll_payments'
                   AND COLUMN_NAME IN ('destination_phone','destination_bank_name','destination_bank_branch','destination_account_name','destination_account_number')"
            )->fetchColumn() === 5;
            if ($method === 'mpesa_b2b' && empty($destination['bank_account_number'])) {
                throw new InvalidArgumentException('This employee has no saved bank account. Add bank details in Employees before using M-Pesa B2B.');
            }
            if ($method === 'mpesa_b2c' && empty($destination['phone'])) {
                throw new InvalidArgumentException('This employee has no saved phone number. Add a phone number in Employees before using M-Pesa B2C.');
            }
            if (in_array($method, ['mpesa_b2b', 'mpesa_b2c'], true) && !$hasDestinationColumns) {
                throw new InvalidArgumentException('Run database/new/setup_employee_payroll.sql in users_db before recording bank or M-Pesa destination details.');
            }
            $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM employee_payroll_payments WHERE payroll_period_id = ?');
            $stmt->execute([$periodId]);
            $paidBefore = (float)$stmt->fetchColumn();
            if ($paidBefore + (float)$amount > (float)$period['amount_due'] + 0.001) {
                throw new InvalidArgumentException('Payment exceeds the remaining amount due.');
            }
            $paymentValues = [
                $periodId,
                (int)$period['employee_id'],
                $amount,
                $paidOn . ' ' . date('H:i:s'),
                $method
            ];
            if ($hasDestinationColumns) {
                $stmt = $pdo->prepare(
                    "INSERT INTO employee_payroll_payments
                        (payroll_period_id, employee_id, amount, paid_on, payment_method,
                         destination_phone,
                         destination_bank_name, destination_bank_branch, destination_account_name, destination_account_number,
                         reference, notes)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute(array_merge($paymentValues, [
                    $method === 'mpesa_b2c' ? ($destination['phone'] ?? null) : null,
                    $method === 'mpesa_b2b' ? ($destination['bank_name'] ?? null) : null,
                    $method === 'mpesa_b2b' ? ($destination['bank_branch'] ?? null) : null,
                    $method === 'mpesa_b2b' ? ($destination['bank_account_name'] ?? null) : null,
                    $method === 'mpesa_b2b' ? ($destination['bank_account_number'] ?? null) : null,
                    null,
                    trim((string)($_POST['notes'] ?? '')) ?: null
                ]));
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO employee_payroll_payments
                        (payroll_period_id, employee_id, amount, paid_on, payment_method, reference, notes)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute(array_merge($paymentValues, [
                    null,
                    trim((string)($_POST['notes'] ?? '')) ?: null
                ]));
            }
            $totalPaid = $paidBefore + (float)$amount;
            $newStatus = $totalPaid + 0.001 >= (float)$period['amount_due'] ? 'paid' : 'partially_paid';
            $stmt = $pdo->prepare('UPDATE employee_payroll_periods SET status = ?, settled_at = ? WHERE id = ?');
            $stmt->execute([$newStatus, $newStatus === 'paid' ? date('Y-m-d H:i:s') : null, $periodId]);
            $pdo->commit();
            $_SESSION['payroll_flash'] = ['type' => 'success', 'message' => 'Payment recorded.'];
        } elseif ($action === 'end_plan') {
            $planId = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT);
            if ($planId === false || $planId < 1) throw new InvalidArgumentException('Choose a payroll plan.');
            $endDate = payrollPostedDate($_POST['end_date'] ?? '', 'plan end date');
            $stmt = $pdo->prepare('SELECT effective_from, status FROM employee_payroll_plans WHERE id = ? AND school_id = ?');
            $stmt->execute([$planId, $schoolId]);
            $plan = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$plan || $plan['status'] !== 'active') throw new InvalidArgumentException('Active payroll plan not found.');
            if ($endDate < $plan['effective_from']) throw new InvalidArgumentException('Plan end date must be on or after its start date.');
            $stmt = $pdo->prepare(
                "UPDATE employee_payroll_plans SET status = 'ended', effective_to = ?, status_reason = ?
                 WHERE id = ? AND school_id = ?"
            );
            $stmt->execute([$endDate, trim((string)($_POST['status_reason'] ?? '')) ?: 'Employment or payroll arrangement ended', $planId, $schoolId]);
            $_SESSION['payroll_flash'] = ['type' => 'success', 'message' => 'Payroll plan ended. Its payroll history was kept.'];
        } elseif ($action === 'delete_plan') {
            $planId = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT);
            if ($planId === false || $planId < 1) throw new InvalidArgumentException('Choose a payroll plan.');
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM employee_payroll_periods WHERE payroll_plan_id = ?');
            $stmt->execute([$planId]);
            if ((int)$stmt->fetchColumn() > 0) throw new InvalidArgumentException('This plan has payroll history. End the plan instead of deleting it.');
            $stmt = $pdo->prepare('DELETE FROM employee_payroll_plans WHERE id = ? AND school_id = ?');
            $stmt->execute([$planId, $schoolId]);
            if ($stmt->rowCount() !== 1) throw new InvalidArgumentException('Payroll plan not found.');
            $_SESSION['payroll_flash'] = ['type' => 'success', 'message' => 'Payroll plan deleted.'];
        } elseif ($action === 'delete_period') {
            $periodId = filter_var($_POST['period_id'] ?? null, FILTER_VALIDATE_INT);
            if ($periodId === false || $periodId < 1) throw new InvalidArgumentException('Choose a payroll period.');
            $stmt = $pdo->prepare(
                "SELECT pp.status FROM employee_payroll_periods pp JOIN employees e ON e.id = pp.employee_id
                 WHERE pp.id = ? AND e.school_id = ?"
            );
            $stmt->execute([$periodId, $schoolId]);
            $periodStatus = $stmt->fetchColumn();
            if ($periodStatus === false) throw new InvalidArgumentException('Payroll period not found.');
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM employee_payroll_payments WHERE payroll_period_id = ?');
            $stmt->execute([$periodId]);
            if ((int)$stmt->fetchColumn() > 0) throw new InvalidArgumentException('This period has payments. Delete its payment records first.');
            $stmt = $pdo->prepare('DELETE pp FROM employee_payroll_periods pp JOIN employees e ON e.id = pp.employee_id WHERE pp.id = ? AND e.school_id = ?');
            $stmt->execute([$periodId, $schoolId]);
            $_SESSION['payroll_flash'] = ['type' => 'success', 'message' => 'Payroll period deleted.'];
        } elseif ($action === 'delete_payment') {
            $paymentId = filter_var($_POST['payment_id'] ?? null, FILTER_VALIDATE_INT);
            if ($paymentId === false || $paymentId < 1) throw new InvalidArgumentException('Choose a payment record.');
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "SELECT payment.payroll_period_id, payment.amount
                 FROM employee_payroll_payments payment
                 JOIN employees e ON e.id = payment.employee_id
                 WHERE payment.id = ? AND e.school_id = ? FOR UPDATE"
            );
            $stmt->execute([$paymentId, $schoolId]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$payment) throw new InvalidArgumentException('Payment record not found.');
            $stmt = $pdo->prepare('DELETE FROM employee_payroll_payments WHERE id = ?');
            $stmt->execute([$paymentId]);
            $stmt = $pdo->prepare(
                "SELECT pp.amount_due, COALESCE(SUM(payment.amount), 0) AS amount_paid
                 FROM employee_payroll_periods pp
                 LEFT JOIN employee_payroll_payments payment ON payment.payroll_period_id = pp.id
                 WHERE pp.id = ? GROUP BY pp.id"
            );
            $stmt->execute([(int)$payment['payroll_period_id']]);
            $totals = $stmt->fetch(PDO::FETCH_ASSOC);
            $paid = (float)$totals['amount_paid'];
            $due = (float)$totals['amount_due'];
            $newStatus = $paid <= 0 ? 'pending' : ($paid + 0.001 >= $due ? 'paid' : 'partially_paid');
            $stmt = $pdo->prepare('UPDATE employee_payroll_periods SET status = ?, settled_at = ? WHERE id = ?');
            $stmt->execute([$newStatus, $newStatus === 'paid' ? date('Y-m-d H:i:s') : null, (int)$payment['payroll_period_id']]);
            $pdo->commit();
            $_SESSION['payroll_flash'] = ['type' => 'success', 'message' => 'Payment record deleted and period balance recalculated.'];
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('School payroll action failed: ' . $e->getMessage());
        $message = $e instanceof InvalidArgumentException ? $e->getMessage() : 'Could not save this payroll action. Check the database migration and try again.';
        $_SESSION['payroll_flash'] = ['type' => 'danger', 'message' => $message];
    }
    header('Location: payroll');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'prepare_monthly_payroll') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($_SESSION['payroll_csrf_token'], $submittedToken)) {
        $_SESSION['payroll_flash'] = ['type' => 'danger', 'message' => 'Your session expired. Refresh the page and try again.'];
        header('Location: payroll');
        exit;
    }

    $monthStart = date('Y-m-01');
    $monthEnd = date('Y-m-t');
    $plansCreated = 0;
    $periodsCreated = 0;
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "SELECT id, salary_amount, salary_currency
             FROM employees
             WHERE school_id = ? AND status = 'active'
               AND employment_category = 'school_board' AND salary_payer = 'school'
               AND LOWER(salary_period) = 'monthly' AND salary_amount > 0
             ORDER BY id
             FOR UPDATE"
        );
        $stmt->execute([$schoolId]);
        $eligibleEmployees = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($eligibleEmployees as $employee) {
            $employeeId = (int)$employee['id'];
            $stmt = $pdo->prepare(
                "SELECT id, pay_frequency, rate_amount, effective_from, effective_to, status
                 FROM employee_payroll_plans
                 WHERE school_id = ? AND employee_id = ? AND status = 'active'
                 ORDER BY effective_from DESC, id DESC LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$schoolId, $employeeId]);
            $plan = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$plan) {
                $stmt = $pdo->prepare(
                    "INSERT INTO employee_payroll_plans
                        (school_id, employee_id, pay_frequency, rate_basis, rate_amount, currency,
                         effective_from, status, pay_day_of_month)
                     VALUES (?, ?, 'monthly', 'per_month', ?, ?, ?, 'active', 31)"
                );
                $stmt->execute([
                    $schoolId,
                    $employeeId,
                    $employee['salary_amount'],
                    $employee['salary_currency'] ?: 'KES',
                    $monthStart
                ]);
                $planId = (int)$pdo->lastInsertId();
                $plansCreated++;
            } elseif ($plan['pay_frequency'] === 'monthly') {
                $planId = (int)$plan['id'];
                $periodRate = $plan['rate_amount'];
                if ($plan['effective_from'] > $monthEnd
                    || ($plan['effective_to'] !== null && $plan['effective_to'] < $monthStart)) {
                    continue;
                }
            } else {
                continue;
            }
            if (!$plan) {
                $periodRate = $employee['salary_amount'];
            }

            $stmt = $pdo->prepare(
                "INSERT IGNORE INTO employee_payroll_periods
                    (payroll_plan_id, employee_id, period_start, period_end, due_date,
                     units_worked, rate_amount, amount_due, status)
                 VALUES (?, ?, ?, ?, ?, 1.00, ?, ?, 'pending')"
            );
            $stmt->execute([
                $planId,
                $employeeId,
                $monthStart,
                $monthEnd,
                $monthEnd,
                $periodRate,
                $periodRate
            ]);
            $periodsCreated += $stmt->rowCount();
        }
        $pdo->commit();
        $_SESSION['payroll_flash'] = [
            'type' => 'success',
            'message' => "Prepared this month's payroll: $plansCreated plan(s) added and $periodsCreated pending period(s) created."
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Could not prepare monthly payroll: ' . $e->getMessage());
        $_SESSION['payroll_flash'] = ['type' => 'danger', 'message' => 'Could not prepare this monthâ€™s payroll. Check the employee payroll setup and try again.'];
    }
    header('Location: payroll');
    exit;
}

$payrollReady = false;
$activePlanCount = 0;
$payrollPeriods = [];
$payrollPlans = [];
$payrollEmployees = [];
$payrollPayments = [];
$payrollDisbursements = [];
$periodsThisMonth = 0;
$eligibleMonthlyEmployeeCount = 0;
$payrollLoadError = null;
$payrollSetupMessage = 'Run database/new/setup_employee_payroll.sql in users_db to create or update the payroll tables.';

try {
    $disbursementTableExists = $pdo->query("SHOW TABLES LIKE 'employee_payroll_disbursements'")->fetchColumn();
    if (!$disbursementTableExists) {
        $payrollSetupMessage = 'Run database/new/setup_employee_payroll.sql in users_db to create or update the payroll tables.';
        throw new RuntimeException('Payroll disbursement tracking table is missing.');
    }
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM employees
         WHERE school_id = ? AND status = 'active'
           AND employment_category = 'school_board' AND salary_payer = 'school'
           AND LOWER(salary_period) = 'monthly' AND salary_amount > 0"
    );
    $stmt->execute([$schoolId]);
    $eligibleMonthlyEmployeeCount = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM employee_payroll_plans
         WHERE school_id = ? AND status = 'active' AND effective_from <= CURDATE()
           AND (effective_to IS NULL OR effective_to >= CURDATE())"
    );
    $stmt->execute([$schoolId]);
    $activePlanCount = (int)$stmt->fetchColumn();

    $hasRateBasis = (int)$pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'salary_rate_basis'"
    )->fetchColumn() > 0;
    $hasContractEndDate = (int)$pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'contract_end_date'"
    )->fetchColumn() > 0;
    $rateBasisSql = $hasRateBasis ? 'salary_rate_basis' : "'per_month' AS salary_rate_basis";
    $contractEndSql = $hasContractEndDate ? 'contract_end_date' : 'NULL AS contract_end_date';
    $stmt = $pdo->prepare(
        "SELECT id, full_name, employee_number, salary_amount, salary_period, $rateBasisSql, $contractEndSql, employment_type
         FROM employees
         WHERE school_id = ? AND status = 'active'
           AND employment_category <> 'government' AND salary_payer <> 'government'
         ORDER BY full_name, id"
    );
    $stmt->execute([$schoolId]);
    $payrollEmployees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare(
        "SELECT plan.id, plan.employee_id, plan.pay_frequency, plan.rate_basis, plan.rate_amount,
                plan.currency, plan.effective_from, plan.effective_to, plan.status,
                e.full_name, e.employee_number,
                (SELECT COUNT(*) FROM employee_payroll_periods pp WHERE pp.payroll_plan_id = plan.id) AS period_count
         FROM employee_payroll_plans plan
         JOIN employees e ON e.id = plan.employee_id AND e.school_id = plan.school_id
         WHERE plan.school_id = ?
         ORDER BY (plan.status = 'active') DESC, e.full_name, plan.id DESC"
    );
    $stmt->execute([$schoolId]);
    $payrollPlans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare(
        "SELECT pp.id, pp.period_start, pp.period_end, pp.due_date, pp.amount_due,
                pp.status, pp.units_worked, pp.rate_amount, e.full_name, e.employee_number, e.phone,
                e.bank_account_name, e.bank_account_number, e.bank_branch, bank.bank_name,
                plan.pay_frequency, plan.rate_basis,
                COALESCE((SELECT SUM(payment.amount) FROM employee_payroll_payments payment
                          WHERE payment.payroll_period_id = pp.id), 0) AS amount_paid
         FROM employee_payroll_periods pp
         JOIN employees e ON e.id = pp.employee_id AND e.school_id = ?
         LEFT JOIN banks bank ON bank.id = e.bank_id
         JOIN employee_payroll_plans plan ON plan.id = pp.payroll_plan_id
         ORDER BY pp.period_start DESC, e.full_name
         LIMIT 100"
    );
    $stmt->execute([$schoolId]);
    $payrollPeriods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $periodsThisMonth = count(array_filter($payrollPeriods, static function ($period) {
        return substr($period['period_start'], 0, 7) === date('Y-m');
    }));

    $hasPaymentDestinationColumns = (int)$pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_payroll_payments'
           AND COLUMN_NAME IN ('destination_phone','destination_bank_name','destination_account_number')"
    )->fetchColumn() === 3;
    $paymentPhoneSql = $hasPaymentDestinationColumns ? 'payment.destination_phone' : 'NULL AS destination_phone';
    $paymentBankSql = $hasPaymentDestinationColumns ? 'payment.destination_bank_name' : 'NULL AS destination_bank_name';
    $paymentAccountSql = $hasPaymentDestinationColumns ? 'payment.destination_account_number' : 'NULL AS destination_account_number';
    $stmt = $pdo->prepare(
        "SELECT payment.id, payment.payroll_period_id, payment.amount, payment.paid_on,
                payment.payment_method, $paymentPhoneSql, $paymentBankSql, $paymentAccountSql,
                e.full_name, pp.period_start, pp.period_end
         FROM employee_payroll_payments payment
         JOIN employee_payroll_periods pp ON pp.id = payment.payroll_period_id
         JOIN employees e ON e.id = payment.employee_id AND e.school_id = ?
         ORDER BY payment.paid_on DESC, payment.id DESC LIMIT 50"
    );
    $stmt->execute([$schoolId]);
    $payrollPayments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare(
        "SELECT d.id, d.payment_method, d.amount, d.status, d.created_at, d.result_desc,
                d.mpesa_receipt_number, d.destination_phone, d.destination_bank_name,
                d.destination_account_number, e.full_name
         FROM employee_payroll_disbursements d
         JOIN employees e ON e.id = d.employee_id AND e.school_id = d.school_id
         WHERE d.school_id = ? ORDER BY d.id DESC LIMIT 50"
    );
    $stmt->execute([$schoolId]);
    $payrollDisbursements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $payrollReady = true;
} catch (Throwable $e) {
    $payrollLoadError = $e->getMessage();
    error_log('Could not load school payroll overview: ' . $e->getMessage());
}

$schoolName = $_SESSION['school_name'] ?? 'School';
$payrollEndpointBase = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/schools/index.php')), '/') . '/payroll';
$payrollStatusUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/schools/index.php')), '/') . '/api/check_payroll_status.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Payroll - <?php echo htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --form-field-bg: #F0F4F9; }
        body { background: #F0F4F9; color: #202124; font-family: Arial, sans-serif; font-size: 14px; }
        .payroll-card { background: transparent; border: 1px solid #e1e7ef; border-radius: 12px; box-shadow: none; padding: 20px; margin-bottom: 28px; }
        .form-control, .form-select { background-color: #F0F4F9; }
        #mainContent .form-control, #mainContent .form-select,
        #mainContent input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        #mainContent select, #mainContent textarea {
            background-color: #F0F4F9 !important;
        }
        .payroll-stat { font-size: 28px; font-weight: 600; color: #202124; }
        .payroll-label { color: #5f6368; font-size: 13px; }
        .table th, .table td { vertical-align: middle; }
    </style>
</head>
<body class="dashboard-page">
    <?php require_once __DIR__ . '/includes/header.php'; ?>
    <?php $active_page = 'payroll'; require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <div class="mb-4">
            <h1 class="page-title mb-1">Payroll</h1>
            <p class="text-muted mb-0">Review school payroll plans and payment records.</p>
        </div>

        <?php if ($payrollFlash): ?>
            <div class="alert alert-<?php echo htmlspecialchars($payrollFlash['type'], ENT_QUOTES, 'UTF-8'); ?>" role="alert">
                <?php echo htmlspecialchars($payrollFlash['message'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if (!$payrollReady): ?>
            <section class="payroll-card">
                <div class="d-flex align-items-start gap-3">
                    <span class="material-symbols-outlined text-primary" aria-hidden="true">database</span>
                    <div>
                        <h2 class="h5 mb-2">Payroll database setup is needed</h2>
                        <p class="text-muted mb-2"><?php echo htmlspecialchars($payrollSetupMessage, ENT_QUOTES, 'UTF-8'); ?> This page does not run SQL automatically.</p>
                        <p class="small text-muted mb-0">Government employees and employees paid by the government are excluded from school payroll.</p>
                    </div>
                </div>
            </section>
        <?php else: ?>
            <section class="payroll-card d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h2 class="h5 mb-1">Prepare payroll for <?php echo htmlspecialchars(date('F Y'), ENT_QUOTES, 'UTF-8'); ?></h2>
                    <p class="text-muted mb-0">
                        <?php echo number_format($eligibleMonthlyEmployeeCount); ?> active school-paid employee(s) have a monthly salary configured.
                        Preparation creates pending period records and does not mark anyone as paid.
                    </p>
                </div>
                <?php if ($eligibleMonthlyEmployeeCount > 0): ?>
                    <form method="post" action="payroll" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['payroll_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="action" value="prepare_monthly_payroll">
                        <button type="submit" class="btn btn-primary">Prepare this monthâ€™s payroll</button>
                    </form>
                <?php endif; ?>
            </section>
            <div class="row g-3 mt-1">
                <div class="col-xl-4">
                    <section class="payroll-card h-100">
                        <h2 class="h5 mb-3">Add payroll plan</h2>
                        <form method="post" action="payroll" class="row g-3">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['payroll_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="action" value="create_plan">
                            <div class="col-12">
                                <label class="form-label" for="payrollPlanEmployee">Employee</label>
                                <select class="form-select" id="payrollPlanEmployee" name="employee_id" required>
                                    <option value="">Select employee</option>
                                    <?php foreach ($payrollEmployees as $employee): ?>
                                        <option value="<?php echo (int)$employee['id']; ?>"
                                            data-frequency="<?php echo htmlspecialchars($employee['salary_period'] ?? 'monthly', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-rate-basis="<?php echo htmlspecialchars($employee['salary_rate_basis'] ?? 'per_month', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-rate="<?php echo htmlspecialchars((string)($employee['salary_amount'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                            data-contract-end="<?php echo htmlspecialchars($employee['contract_end_date'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars($employee['full_name'] . ($employee['employee_number'] ? ' - ' . $employee['employee_number'] : ''), ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="payrollPlanFrequency">Pay timing</label>
                                <select class="form-select" id="payrollPlanFrequency" name="pay_frequency" required>
                                    <option value="daily">Daily</option><option value="weekly">Weekly</option>
                                    <option value="monthly">Monthly</option><option value="end_of_contract">At contract completion</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="payrollPlanBasis">Rate basis</label>
                                <select class="form-select" id="payrollPlanBasis" name="rate_basis" required>
                                    <option value="per_day">Per day</option><option value="per_week">Per week</option>
                                    <option value="per_month">Per month</option><option value="contract_total">Contract total</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="payrollPlanRate">Rate / amount (KES)</label>
                                <input class="form-control" id="payrollPlanRate" name="rate_amount" type="number" min="0.01" step="0.01" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="payrollPlanStart">Starts</label>
                                <input class="form-control" id="payrollPlanStart" name="effective_from" type="date" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="payrollPlanEnd">Ends / contract completion</label>
                                <input class="form-control" id="payrollPlanEnd" name="effective_to" type="date">
                                <div class="form-text">Required for pay due at contract completion. Leave blank for an ongoing plan.</div>
                            </div>
                            <div class="col-12"><button class="btn btn-primary" type="submit">Add plan</button></div>
                        </form>
                    </section>
                </div>
                <div class="col-xl-4">
                    <section class="payroll-card h-100">
                        <h2 class="h5 mb-3">Create a pay period</h2>
                        <form method="post" action="payroll" class="row g-3">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['payroll_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="action" value="create_period">
                            <div class="col-12">
                                <label class="form-label" for="payrollPeriodPlan">Active plan</label>
                                <select class="form-select" id="payrollPeriodPlan" name="plan_id" required>
                                    <option value="">Select plan</option>
                                    <?php foreach ($payrollPlans as $plan): if ($plan['status'] !== 'active') continue; ?>
                                        <option value="<?php echo (int)$plan['id']; ?>" data-rate-basis="<?php echo htmlspecialchars($plan['rate_basis'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($plan['full_name'] . ' - ' . ucwords(str_replace('_', ' ', $plan['pay_frequency'])) . ' - KES ' . number_format((float)$plan['rate_amount'], 2), ENT_QUOTES, 'UTF-8'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6"><label class="form-label" for="payrollPeriodStart">Period starts</label><input class="form-control" id="payrollPeriodStart" name="period_start" type="date" value="<?php echo date('Y-m-d'); ?>" required></div>
                            <div class="col-6"><label class="form-label" for="payrollPeriodEnd">Period ends</label><input class="form-control" id="payrollPeriodEnd" name="period_end" type="date" value="<?php echo date('Y-m-d'); ?>" required></div>
                            <div class="col-6"><label class="form-label" for="payrollPeriodDue">Due date</label><input class="form-control" id="payrollPeriodDue" name="due_date" type="date" value="<?php echo date('Y-m-d'); ?>"></div>
                            <div class="col-6"><label class="form-label" for="payrollPeriodUnits">Units worked</label><input class="form-control" id="payrollPeriodUnits" name="units_worked" type="number" min="1" step="1" value="1"></div>
                            <div class="col-12"><div class="form-text">For a daily rate, this auto-counts calendar days between the dates, inclusive. Adjust it if some dates were not worked. Fixed amount plans use one unit.</div></div>
                            <div class="col-12"><button class="btn btn-primary" type="submit"<?php echo !$payrollPlans ? ' disabled' : ''; ?>>Create pending period</button></div>
                        </form>
                    </section>
                </div>
                <div class="col-xl-4">
                    <section class="payroll-card h-100">
                        <h2 class="h5 mb-3">Pay employee</h2>
                        <form method="post" action="payroll" id="payrollPaymentForm" data-payroll-endpoint-base="<?php echo htmlspecialchars($payrollEndpointBase, ENT_QUOTES, 'UTF-8'); ?>" data-payroll-status-url="<?php echo htmlspecialchars($payrollStatusUrl, ENT_QUOTES, 'UTF-8'); ?>" class="row g-3">
                            <div class="col-12"><div id="payrollPayFeedback" class="alert d-none mb-0" role="status"></div></div>
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['payroll_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="col-12">
                                <label class="form-label" for="payrollPaymentPeriod">Payroll period</label>
                                <select class="form-select" id="payrollPaymentPeriod" name="period_id" required>
                                    <option value="">Select open period</option>
                                    <?php foreach ($payrollPeriods as $period): if ($period['status'] === 'paid' || $period['status'] === 'cancelled') continue; ?>
                                        <option value="<?php echo (int)$period['id']; ?>"
                                            data-bank-name="<?php echo htmlspecialchars($period['bank_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-bank-branch="<?php echo htmlspecialchars($period['bank_branch'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-account-name="<?php echo htmlspecialchars($period['bank_account_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-account-number="<?php echo htmlspecialchars($period['bank_account_number'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-phone="<?php echo htmlspecialchars($period['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-remaining="<?php echo number_format((float)$period['amount_due'] - (float)$period['amount_paid'], 2, '.', ''); ?>">
                                            <?php echo htmlspecialchars($period['full_name'] . ' - ' . $period['period_start'] . ' - KES ' . number_format((float)$period['amount_due'] - (float)$period['amount_paid'], 2), ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12" id="payrollSavedAccount" hidden>
                                <div class="alert alert-info mb-0">
                                    <strong>M-Pesa B2B bank destination</strong>
                                    <div id="payrollSavedAccountText" class="small mt-1"></div>
                                    <div class="small mt-1">This saved bank account will be captured as the B2B destination.</div>
                                </div>
                            </div>
                            <div class="col-12" id="payrollSavedPhone" hidden>
                                <div class="alert alert-info mb-0">
                                    <strong>M-Pesa B2C phone destination</strong>
                                    <div id="payrollSavedPhoneText" class="small mt-1"></div>
                                    <div class="small mt-1">The employeeâ€™s saved phone number will be captured as the B2C destination.</div>
                                </div>
                            </div>
                            <div class="col-6"><label class="form-label" for="payrollPaymentAmount">Amount to be paid (KES)</label><input class="form-control" id="payrollPaymentAmount" name="amount" type="number" min="1" step="1" required></div>
                            <div class="col-6"><label class="form-label" for="payrollPaymentDate">Payment date</label><input class="form-control" id="payrollPaymentDate" name="paid_on" type="date" value="<?php echo date('Y-m-d'); ?>" required></div>
                            <div class="col-12"><label class="form-label" for="payrollPaymentMethod">Method</label><select class="form-select" id="payrollPaymentMethod" name="payment_method" required><option value="">Select payment method</option><option value="mpesa_b2b">M-Pesa B2B (bank account)</option><option value="mpesa_b2c">M-Pesa B2C (phone number)</option></select></div>
                            <div class="col-12"><label class="form-label" for="payrollPaymentNotes">Notes</label><input class="form-control" id="payrollPaymentNotes" name="notes" maxlength="1000"></div>
                            <div class="col-12"><button class="btn btn-primary" type="submit"<?php echo !$payrollPeriods ? ' disabled' : ''; ?>>Pay</button></div>
                        </form>
                    </section>
                </div>
            </div>

            <section class="payroll-card mt-3">
                <h2 class="h5 mb-3">Payroll plans</h2>
                <?php if (!$payrollPlans): ?><p class="text-muted mb-0">No payroll plans yet. Add a plan above.</p><?php else: ?>
                    <div class="table-responsive"><table class="table table-hover mb-0">
                        <thead><tr><th>Employee</th><th>Pay timing</th><th>Rate</th><th>Dates</th><th>Status</th><th></th></tr></thead>
                        <tbody><?php foreach ($payrollPlans as $plan): ?><tr>
                            <td><?php echo htmlspecialchars($plan['full_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $plan['pay_frequency'])) . ' Â· ' . str_replace('_', ' ', $plan['rate_basis']), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($plan['currency'], ENT_QUOTES, 'UTF-8'); ?> <?php echo number_format((float)$plan['rate_amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($plan['effective_from'] . ($plan['effective_to'] ? ' to ' . $plan['effective_to'] : ' onward'), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($plan['status']), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="d-flex gap-2">
                                <?php if ($plan['status'] === 'active'): ?>
                                    <form method="post" action="payroll" onsubmit="return confirm('End this payroll plan and keep its history?')">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['payroll_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="end_plan"><input type="hidden" name="plan_id" value="<?php echo (int)$plan['id']; ?>">
                                        <input type="hidden" name="end_date" value="<?php echo date('Y-m-d'); ?>"><button class="btn btn-sm btn-outline-secondary" type="submit">End plan</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ((int)$plan['period_count'] === 0): ?>
                                    <form method="post" action="payroll" onsubmit="return confirm('Delete this payroll plan?')">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['payroll_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="delete_plan"><input type="hidden" name="plan_id" value="<?php echo (int)$plan['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                <?php else: ?><span class="small text-muted align-self-center">History kept</span><?php endif; ?>
                            </td>
                        </tr><?php endforeach; ?></tbody>
                    </table></div>
                <?php endif; ?>
            </section>
            <div class="row g-3 mb-2">
                <div class="col-sm-6 col-xl-3">
                    <section class="payroll-card h-100 mb-0">
                        <div class="payroll-label">Active payroll plans</div>
                        <div class="payroll-stat"><?php echo number_format($activePlanCount); ?></div>
                    </section>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <section class="payroll-card h-100 mb-0">
                        <div class="payroll-label">Periods this month</div>
            <div class="payroll-stat"><?php echo number_format($periodsThisMonth); ?></div>
                    </section>
                </div>
            </div>

            <section class="payroll-card mt-3">
                <h2 class="h5 mb-3">Recent payroll periods</h2>
                <?php if (!$payrollPeriods): ?>
                    <p class="text-muted mb-0">No payroll periods have been recorded yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Employee</th><th>Frequency</th><th>Period</th><th>Amount due</th><th>Paid</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($payrollPeriods as $period): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($period['full_name'], ENT_QUOTES, 'UTF-8'); ?><div class="small text-muted"><?php echo htmlspecialchars($period['employee_number'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div></td>
                                        <td><?php echo htmlspecialchars(ucfirst($period['pay_frequency']), ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($period['period_start'] . ' â€“ ' . $period['period_end'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>KES <?php echo number_format((float)$period['amount_due'], 2); ?></td>
                                        <td>KES <?php echo number_format((float)$period['amount_paid'], 2); ?></td>
                                        <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $period['status'])), ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php if ((float)$period['amount_paid'] <= 0): ?><form method="post" action="payroll" onsubmit="return confirm('Delete this unpaid payroll period?')"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['payroll_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="action" value="delete_period"><input type="hidden" name="period_id" value="<?php echo (int)$period['id']; ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form><?php else: ?><span class="small text-muted">Payment recorded</span><?php endif; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
            <section class="payroll-card mt-3">
                <h2 class="h5 mb-3">M-Pesa payment requests</h2>
                <?php if (!$payrollDisbursements): ?><p class="text-muted mb-0">No M-Pesa payroll requests yet.</p><?php else: ?>
                    <div class="table-responsive"><table class="table table-hover mb-0">
                        <thead><tr><th>Employee</th><th>Method</th><th>Destination</th><th>Amount</th><th>Status</th><th>Receipt / response</th><th>Requested</th></tr></thead>
                        <tbody><?php foreach ($payrollDisbursements as $disbursement): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($disbursement['full_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars(strtoupper(str_replace('_', ' ', $disbursement['payment_method'])), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($disbursement['payment_method'] === 'mpesa_b2c' ? ($disbursement['destination_phone'] ?? '') : trim(($disbursement['destination_bank_name'] ?? '') . ' ' . ($disbursement['destination_account_number'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>KES <?php echo number_format((float)$disbursement['amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($disbursement['status']), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($disbursement['mpesa_receipt_number'] ?: ($disbursement['result_desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($disbursement['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                <?php endif; ?>
            </section>
            <section class="payroll-card mt-3">
                <h2 class="h5 mb-3">Recent payments</h2>
                <?php if (!$payrollPayments): ?><p class="text-muted mb-0">No payroll payments have been recorded.</p><?php else: ?>
                    <div class="table-responsive"><table class="table table-hover mb-0">
                        <thead><tr><th>Employee</th><th>Period</th><th>Paid on</th><th>Amount</th><th>Method</th><th>Destination</th><th></th></tr></thead>
                        <tbody><?php foreach ($payrollPayments as $payment):
                            $paymentDestination = in_array($payment['payment_method'], ['mpesa_b2c','mobile_money'], true)
                                ? ($payment['destination_phone'] ?? 'Phone not saved')
                                : (in_array($payment['payment_method'], ['mpesa_b2b','bank_transfer'], true)
                                    ? trim(($payment['destination_bank_name'] ?? '') . ' ' . ($payment['destination_account_number'] ?? ''))
                                    : '');
                        ?><tr>
                            <td><?php echo htmlspecialchars($payment['full_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($payment['period_start'] . ' - ' . $payment['period_end'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($payment['paid_on'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>KES <?php echo number_format((float)$payment['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $payment['payment_method'])), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($paymentDestination !== '' ? $paymentDestination : 'â€”', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><form method="post" action="payroll" onsubmit="return confirm('Delete this payment record? The period balance will be recalculated.')"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['payroll_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="action" value="delete_payment"><input type="hidden" name="payment_id" value="<?php echo (int)$payment['id']; ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form></td>
                        </tr><?php endforeach; ?></tbody>
                    </table></div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
    <?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
<script>
    const planFrequency = document.getElementById('payrollPlanFrequency');
    const planBasis = document.getElementById('payrollPlanBasis');
    function syncPlanRateBasis() {
        const permitted = {
            daily: ['per_day'],
            weekly: ['per_day', 'per_week'],
            monthly: ['per_month'],
            end_of_contract: ['contract_total']
        }[planFrequency.value] || [];
        Array.from(planBasis.options).forEach(option => {
            option.disabled = !permitted.includes(option.value);
        });
        if (!permitted.includes(planBasis.value)) planBasis.value = permitted[0] || '';
    }
    if (planFrequency && planBasis) {
        planFrequency.addEventListener('change', syncPlanRateBasis);
        syncPlanRateBasis();
    }
    const planEmployee = document.getElementById('payrollPlanEmployee');
    if (planEmployee) {
        planEmployee.addEventListener('change', () => {
            const selected = planEmployee.options[planEmployee.selectedIndex];
            if (!selected || !selected.value) return;
            const frequency = selected.dataset.frequency || 'monthly';
            const knownFrequency = Array.from(planFrequency.options).some(option => option.value === frequency);
            planFrequency.value = knownFrequency ? frequency : 'monthly';
            syncPlanRateBasis();
            const allowedBases = {
                daily: ['per_day'], weekly: ['per_day', 'per_week'],
                monthly: ['per_month'], end_of_contract: ['contract_total']
            }[planFrequency.value] || ['per_month'];
            const savedBasis = selected.dataset.rateBasis || 'per_month';
            planBasis.value = allowedBases.includes(savedBasis) ? savedBasis : allowedBases[0];
            document.getElementById('payrollPlanRate').value = selected.dataset.rate || '';
            document.getElementById('payrollPlanEnd').value = selected.dataset.contractEnd || '';
        });
    }
    const periodPlan = document.getElementById('payrollPeriodPlan');
    const periodStart = document.getElementById('payrollPeriodStart');
    const periodEnd = document.getElementById('payrollPeriodEnd');
    const periodUnits = document.getElementById('payrollPeriodUnits');
    function syncPeriodUnits() {
        if (!periodPlan || !periodUnits) return;
        const selected = periodPlan.options[periodPlan.selectedIndex];
        const isDailyRate = selected && selected.dataset.rateBasis === 'per_day';
        periodUnits.readOnly = !isDailyRate;
        if (!isDailyRate) {
            periodUnits.value = '1';
            return;
        }
        if (!periodStart.value || !periodEnd.value) return;
        const start = new Date(`${periodStart.value}T00:00:00`);
        const end = new Date(`${periodEnd.value}T00:00:00`);
        const dayCount = Math.round((end - start) / 86400000) + 1;
        periodUnits.value = dayCount > 0 ? String(dayCount) : '';
    }
    if (periodPlan && periodStart && periodEnd && periodUnits) {
        [periodPlan, periodStart, periodEnd].forEach(field => field.addEventListener('change', syncPeriodUnits));
        syncPeriodUnits();
    }
    const paymentPeriod = document.getElementById('payrollPaymentPeriod');
    const paymentMethod = document.getElementById('payrollPaymentMethod');
    const savedAccount = document.getElementById('payrollSavedAccount');
    const savedAccountText = document.getElementById('payrollSavedAccountText');
    const savedPhone = document.getElementById('payrollSavedPhone');
    const savedPhoneText = document.getElementById('payrollSavedPhoneText');
    const paymentAmount = document.getElementById('payrollPaymentAmount');
    function syncPaymentDestination(chooseDefault = false) {
        if (!paymentPeriod || !paymentMethod || !savedAccount || !savedAccountText || !savedPhone || !savedPhoneText) return;
        const selected = paymentPeriod.options[paymentPeriod.selectedIndex];
        const accountNumber = selected ? (selected.dataset.accountNumber || '') : '';
        const phone = selected ? (selected.dataset.phone || '') : '';
        if (chooseDefault) {
            paymentMethod.value = accountNumber ? 'mpesa_b2b' : (phone ? 'mpesa_b2c' : '');
            if (paymentAmount) paymentAmount.value = selected ? (selected.dataset.remaining || '') : '';
        }
        const useBank = paymentMethod.value === 'mpesa_b2b';
        const useMpesa = paymentMethod.value === 'mpesa_b2c';
        const bankName = selected ? (selected.dataset.bankName || 'Bank not specified') : '';
        const branch = selected ? (selected.dataset.bankBranch || '') : '';
        const accountName = selected ? (selected.dataset.accountName || '') : '';
        savedAccountText.textContent = accountNumber
            ? [bankName, branch, accountName, accountNumber].filter(Boolean).join(' Â· ')
            : 'No bank account is saved for this employee.';
        savedAccount.hidden = !useBank;
        savedPhoneText.textContent = phone || 'No phone number is saved for this employee.';
        savedPhone.hidden = !useMpesa;
    }
    if (paymentPeriod) paymentPeriod.addEventListener('change', () => syncPaymentDestination(true));
    if (paymentMethod) paymentMethod.addEventListener('change', () => syncPaymentDestination(false));
    const paymentForm = document.getElementById('payrollPaymentForm');
    function closePayrollDialog() {
        document.getElementById('payrollProgressDialog')?.remove();
    }
    function confirmPayrollPayment(message) {
        return new Promise(resolve => {
            document.getElementById('payrollConfirmDialog')?.remove();
            const overlay = document.createElement('div');
            overlay.id = 'payrollConfirmDialog';
            overlay.style.cssText = 'position:fixed;inset:0;z-index:2000;background:rgba(32,33,36,.48);display:flex;align-items:center;justify-content:center;padding:20px;';
            overlay.innerHTML = '<section style="background:#fff;border-radius:24px;padding:32px;max-width:420px;width:100%;text-align:center;box-shadow:0 24px 38px rgba(0,0,0,.18);animation:payrollDialogIn .2s ease-out"><div style="margin-bottom:18px"><span class="material-symbols-outlined" style="font-size:48px;color:#1a73e8">payments</span></div><h2 style="margin:0 0 10px;font-size:22px;font-weight:500;color:#202124">Confirm payroll payment</h2><p data-confirm-message style="margin:0;color:#5f6368;font-size:14px;line-height:1.6"></p><div style="display:flex;justify-content:flex-end;gap:10px;margin-top:26px"><button type="button" data-payroll-cancel style="padding:10px 18px;border:1px solid #dadce0;border-radius:22px;background:#fff;color:#3c4043;font-weight:600;cursor:pointer">Cancel</button><button type="button" data-payroll-confirm style="padding:10px 20px;border:0;border-radius:22px;background:#1a73e8;color:#fff;font-weight:600;cursor:pointer">Confirm payment</button></div></section>';
            overlay.querySelector('[data-confirm-message]').textContent = message;
            const onEscape = event => {
                if (event.key === 'Escape' && document.body.contains(overlay)) finish(false);
            };
            const finish = accepted => {
                document.removeEventListener('keydown', onEscape);
                overlay.remove();
                resolve(accepted);
            };
            overlay.querySelector('[data-payroll-cancel]').addEventListener('click', () => finish(false));
            overlay.querySelector('[data-payroll-confirm]').addEventListener('click', () => finish(true));
            overlay.addEventListener('click', event => {
                if (event.target === overlay) finish(false);
            });
            document.addEventListener('keydown', onEscape);
            document.body.appendChild(overlay);
        });
    }
    function updatePayrollDialog(title, message, state = 'loading') {
        let dialog = document.getElementById('payrollProgressDialog');
        if (!dialog) {
            dialog = document.createElement('div');
            dialog.id = 'payrollProgressDialog';
            dialog.style.cssText = 'position:fixed;inset:0;z-index:2000;background:rgba(32,33,36,.48);display:flex;align-items:center;justify-content:center;padding:20px;';
            dialog.innerHTML = '<section style="background:#fff;border-radius:24px;padding:32px;max-width:420px;width:100%;text-align:center;box-shadow:0 24px 38px rgba(0,0,0,.18)"><div id="payrollDialogIcon" style="margin-bottom:18px"></div><h2 id="payrollDialogTitle" style="margin:0 0 10px;font-size:22px;font-weight:500;color:#202124"></h2><p id="payrollDialogMessage" style="margin:0;color:#5f6368;font-size:14px;line-height:1.6"></p><button id="payrollDialogClose" type="button" style="display:none;margin-top:24px;padding:10px 22px;border:0;border-radius:22px;background:#1a73e8;color:#fff;font-weight:600">Close</button></section>';
            document.body.appendChild(dialog);
        }
        const icons = {
            loading: '<span class="material-symbols-outlined" style="font-size:48px;color:#1a73e8;animation:payrollSpin 1s linear infinite">progress_activity</span>',
            success: '<span class="material-symbols-outlined" style="font-size:48px;color:#34a853">check_circle</span>',
            error: '<span class="material-symbols-outlined" style="font-size:48px;color:#ea4335">error</span>',
            info: '<span class="material-symbols-outlined" style="font-size:48px;color:#1a73e8">info</span>'
        };
        dialog.querySelector('#payrollDialogIcon').innerHTML = icons[state] || icons.info;
        dialog.querySelector('#payrollDialogTitle').textContent = title;
        dialog.querySelector('#payrollDialogMessage').textContent = message;
        const closeButton = dialog.querySelector('#payrollDialogClose');
        closeButton.style.display = state === 'loading' ? 'none' : 'inline-flex';
        closeButton.onclick = closePayrollDialog;
    }
    if (!document.getElementById('payrollDialogAnimation')) {
        const style = document.createElement('style');
        style.id = 'payrollDialogAnimation';
        style.textContent = '@keyframes payrollSpin{to{transform:rotate(360deg)}}@keyframes payrollDialogIn{from{opacity:0;transform:translateY(-12px)}to{opacity:1;transform:translateY(0)}}';
        document.head.appendChild(style);
    }
    async function monitorPayrollPayment(disbursementId, feedback, button) {
        const statusUrl = paymentForm.dataset.payrollStatusUrl;
        for (let attempt = 1; attempt <= 120; attempt++) {
            try {
                const response = await fetch(`${statusUrl}?disbursement_id=${encodeURIComponent(disbursementId)}`, {
                    headers: { Accept: 'application/json' }, cache: 'no-store'
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Could not check payroll payment status.');
                if (result.status === 'completed') {
                    const receipt = result.receipt ? ` M-Pesa receipt: ${result.receipt}.` : '';
                    updatePayrollDialog('Payment successful', `KES ${Number(result.amount).toLocaleString()} was paid to ${result.employee_name}.${receipt}`, 'success');
                    feedback.className = 'alert alert-success mb-0';
                    feedback.textContent = 'Payment confirmed by Safaricom.';
                    window.setTimeout(() => window.location.reload(), 2500);
                    return;
                }
                if (result.status === 'failed') {
                    updatePayrollDialog('Payment failed', result.message || 'Safaricom did not complete this payment.', 'error');
                    feedback.className = 'alert alert-danger mb-0';
                    feedback.textContent = result.message || 'Safaricom did not complete this payment.';
                    button.disabled = false;
                    return;
                }
                updatePayrollDialog('Processing payment', `Safaricom is processing this payment. Checking status (${attempt}/120). Do not submit it again.`, 'loading');
            } catch (error) {
                updatePayrollDialog('Checking payment status', 'The request was accepted. Waiting to reconnect to the status service. Do not submit it again.', 'loading');
            }
            await new Promise(resolve => window.setTimeout(resolve, 3000));
        }
        updatePayrollDialog('Awaiting Safaricom confirmation', 'The payment is still pending. Check payroll payment records in a few minutes. Do not submit it again.', 'info');
    }
    if (paymentForm) paymentForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (!paymentPeriod.value || !paymentMethod.value) return;
        const selected = paymentPeriod.options[paymentPeriod.selectedIndex];
        const methodLabel = paymentMethod.options[paymentMethod.selectedIndex].text;
        const destination = paymentMethod.value === 'mpesa_b2b'
            ? [selected.dataset.bankName, selected.dataset.accountNumber].filter(Boolean).join(' ')
            : (selected.dataset.phone || 'No employee phone saved');
        const amount = paymentAmount.value;
        const confirmed = await confirmPayrollPayment(`Send KES ${Number(amount).toLocaleString()} via ${methodLabel} to ${destination}?`);
        if (!confirmed) return;

        const button = paymentForm.querySelector('button[type="submit"]');
        const feedback = document.getElementById('payrollPayFeedback');
        const originalText = button.textContent;
        button.disabled = true;
        button.textContent = 'Sendingâ€¦';
        feedback.className = 'alert alert-info mb-0';
        feedback.textContent = 'Submitting the M-Pesa payment requestâ€¦';
        updatePayrollDialog('Initiating payment', 'Submitting the payroll payment to Safaricom M-Pesa. Please wait.', 'loading');
        try {
            const channel = paymentMethod.value === 'mpesa_b2b' ? 'b2b' : 'b2c';
            const endpoint = `${paymentForm.dataset.payrollEndpointBase}/${channel}/process.php`;
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(paymentForm)
            });
            const responseBody = await response.text();
            let result;
            try {
                result = JSON.parse(responseBody);
            } catch (parseError) {
                const readableError = responseBody.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
                throw new Error(readableError || 'The server returned an invalid response. Check the PHP error log.');
            }
            if (!response.ok || !result.success) throw new Error(result.message || 'M-Pesa payment request failed.');
            feedback.className = 'alert alert-info mb-0';
            feedback.textContent = result.message || 'M-Pesa accepted the payment request. Waiting for confirmation.';
            updatePayrollDialog('Payment request accepted', 'Safaricom accepted the request. Waiting for the result callback.', 'loading');
            if (result.disbursement_id) {
                await monitorPayrollPayment(result.disbursement_id, feedback, button);
            } else {
                throw new Error('Payment tracking ID was missing. Check payroll payment records before trying again.');
            }
        } catch (error) {
            updatePayrollDialog('Payment request failed', error.message || 'Could not send the payment request.', 'error');
            feedback.className = 'alert alert-danger mb-0';
            feedback.textContent = error.message || 'Could not send the payment request.';
            button.disabled = false;
            button.textContent = originalText;
        }
    });
</script>
</body>
</html>
