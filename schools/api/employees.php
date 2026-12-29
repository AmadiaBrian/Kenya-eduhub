<?php
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_school_auth();

$school_id = (int)get_current_school_id();

$employeeRoleTables = [
    'teacher' => ['table' => 'teachers', 'label' => 'Teacher'],
    'finance_manager' => ['table' => 'finance_managers', 'label' => 'Finance manager'],
    'librarian' => ['table' => 'librarians', 'label' => 'Librarian']
];

function employeeHasColumn($pdo, $columnName) {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = ?"
    );
    $stmt->execute([$columnName]);
    return (int)$stmt->fetchColumn() > 0;
}

function employeeText($value, $maxLength, $fieldName, $required = false) {
    if (!is_string($value) && !is_numeric($value)) {
        error_response("Invalid value for $fieldName.");
    }

    $value = trim((string)$value);
    if ($required && $value === '') {
        error_response("$fieldName is required.");
    }
    if (strlen($value) > $maxLength) {
        error_response("$fieldName must be $maxLength characters or fewer.");
    }

    return $value === '' ? null : $value;
}

function employeeDate($value, $fieldName) {
    if ($value === null || $value === '') {
        return null;
    }
    if (!is_string($value)) {
        error_response("Invalid $fieldName.");
    }

    $date = DateTime::createFromFormat('!Y-m-d', $value);
    $errors = DateTime::getLastErrors();
    if (
        $date === false
        || $date->format('Y-m-d') !== $value
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
    ) {
        error_response("Enter a valid $fieldName.");
    }

    return $value;
}

function employeeProfileOptions($pdo, $school_id, $roleTables) {
    $profiles = [];

    foreach ($roleTables as $roleType => $role) {
        $table = $role['table'];
        $nameExpression = $roleType === 'teacher' || $roleType === 'finance_manager' || $roleType === 'librarian'
            ? "CONCAT_WS(' ', first_name, last_name)"
            : "''";
        $stmt = $pdo->prepare(
            "SELECT id, employee_id, $nameExpression AS full_name, email, phone
             FROM `$table`
             WHERE school_id = ?
             ORDER BY full_name, id"
        );
        $stmt->execute([$school_id]);
        foreach ($stmt->fetchAll() as $profile) {
            $profiles[] = [
                'role_type' => $roleType,
                'label' => $role['label'],
                'profile_id' => (int)$profile['id'],
                'full_name' => $profile['full_name'],
                'email' => $profile['email'],
                'phone' => $profile['phone'],
                'employee_id' => $profile['employee_id'] === null ? null : (int)$profile['employee_id']
            ];
        }
    }

    return $profiles;
}

function employeeProfileTypes($roleTables) {
    $types = [];
    foreach ($roleTables as $type => $role) {
        $types[] = ['type' => $type, 'label' => $role['label']];
    }
    return $types;
}

function employeeRoleLinkIds($pdo, $school_id, $employee_id, $roleTables) {
    $links = [];
    foreach ($roleTables as $roleType => $role) {
        $table = $role['table'];
        $stmt = $pdo->prepare("SELECT id FROM `$table` WHERE school_id = ? AND employee_id = ?");
        $stmt->execute([$school_id, $employee_id]);
        $profileId = $stmt->fetchColumn();
        $links[$roleType] = $profileId ? (int)$profileId : null;
    }
    return $links;
}

function employeeBankOptions($pdo, $activeOnly) {
    $query = "SELECT id, bank_name, status FROM banks";
    if ($activeOnly) {
        $query .= " WHERE status = 'active'";
    }
    $query .= " ORDER BY bank_name";

    $stmt = $pdo->query($query);
    $banks = $stmt->fetchAll();
    foreach ($banks as &$bank) {
        $bank['id'] = (int)$bank['id'];
    }
    unset($bank);

    return $banks;
}

function employeePayload($input) {
    $fullName = employeeText($input['full_name'] ?? null, 200, 'Full name', true);
    $employeeType = employeeText($input['employee_type'] ?? null, 100, 'Employee type', true);

    $email = employeeText($input['email'] ?? '', 255, 'Email');
    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        error_response('Enter a valid email address.');
    }

    $salaryAmount = $input['salary_amount'] ?? '';
    if ($salaryAmount === '' || $salaryAmount === null) {
        $salaryAmount = null;
    } elseif (
        (!is_string($salaryAmount) && !is_numeric($salaryAmount))
        || !preg_match('/^\d{1,10}(\.\d{1,2})?$/', (string)$salaryAmount)
    ) {
        error_response('Monthly salary must be a non-negative amount with up to two decimal places.');
    }

    $salaryPayer = $input['salary_payer'] ?? 'unknown';
    if (!in_array($salaryPayer, ['school', 'government', 'other', 'unknown'], true)) {
        error_response('Select a valid salary payer.');
    }

    $status = $input['status'] ?? 'active';
    if (!in_array($status, ['active', 'on_leave', 'inactive', 'terminated'], true)) {
        error_response('Select a valid employment status.');
    }

    $employmentCategory = $input['employment_category'] ?? 'school_board';
    if (!in_array($employmentCategory, ['government', 'school_board'], true)) {
        error_response('Select a valid employee category.');
    }

    $employmentArrangement = employeeText($input['employment_type'] ?? '', 50, 'Employment arrangement');
    if ($employmentArrangement !== null && !in_array($employmentArrangement, ['Permanent', 'Contract', 'Casual'], true)) {
        error_response('Select a valid employment arrangement.');
    }
    $salaryPeriod = $input['salary_period'] ?? 'monthly';
    if (!in_array($salaryPeriod, ['daily', 'weekly', 'monthly', 'end_of_contract'], true)) {
        error_response('Select a valid pay timing.');
    }
    $salaryRateBasis = $input['salary_rate_basis'] ?? 'per_month';
    $allowedRateBases = [
        'daily' => ['per_day'],
        'weekly' => ['per_day', 'per_week'],
        'monthly' => ['per_month'],
        'end_of_contract' => ['contract_total']
    ];
    if (!in_array($salaryRateBasis, $allowedRateBases[$salaryPeriod], true)) {
        error_response('The pay rate basis does not match the selected pay timing.');
    }
    $contractEndDate = employeeDate($input['contract_end_date'] ?? '', 'contract end date');
    if ($salaryPeriod === 'end_of_contract' && ($employmentArrangement !== 'Contract' || $contractEndDate === null)) {
        error_response('At contract completion requires a contract arrangement and a contract end date.');
    }
    if ($salaryPeriod === 'end_of_contract' && ($salaryAmount === null || (float)$salaryAmount <= 0)) {
        error_response('Enter the total contract amount due at completion.');
    }

    $gender = employeeText($input['gender'] ?? '', 30, 'Gender');
    if ($gender !== null && !in_array($gender, ['Female', 'Male', 'Other', 'Prefer not to say'], true)) {
        error_response('Select a valid gender.');
    }

    $employeeNumber = employeeText($input['employee_number'] ?? '', 40, 'Employee number');
    if ($employeeNumber !== null && !preg_match('/^[A-Za-z0-9._\/-]+$/', $employeeNumber)) {
        error_response('Employee number may contain only letters, numbers, dots, underscores, slashes, and hyphens.');
    }

    $bankValue = $input['bank_id'] ?? '';
    $bankId = null;
    if ($bankValue !== null && $bankValue !== '') {
        $bankId = filter_var($bankValue, FILTER_VALIDATE_INT);
        if ($bankId === false || $bankId < 1) {
            error_response('Select a valid bank.');
        }
        $bankId = (int)$bankId;
    }

    return [
        'employee_number' => $employeeNumber,
        'full_name' => $fullName,
        'employee_type' => $employeeType,
        'gender' => $gender,
        'date_of_birth' => employeeDate($input['date_of_birth'] ?? '', 'date of birth'),
        'national_id' => employeeText($input['national_id'] ?? '', 40, 'National ID'),
        'email' => $email,
        'phone' => employeeText($input['phone'] ?? '', 30, 'Phone number'),
        'address' => employeeText($input['address'] ?? '', 5000, 'Address'),
        'department' => employeeText($input['department'] ?? '', 100, 'Department'),
        'employment_category' => $employmentCategory,
        'employment_type' => $employmentArrangement,
        'hire_date' => employeeDate($input['hire_date'] ?? '', 'hire date'),
        'contract_end_date' => $contractEndDate,
        'salary_amount' => $salaryAmount,
        'salary_period' => $salaryPeriod,
        'salary_rate_basis' => $salaryRateBasis,
        'salary_payer' => $salaryPayer,
        'bank_id' => $bankId,
        'bank_branch' => employeeText($input['bank_branch'] ?? '', 120, 'Bank branch'),
        'bank_account_name' => employeeText($input['bank_account_name'] ?? '', 200, 'Bank account name'),
        'bank_account_number' => employeeText($input['bank_account_number'] ?? '', 100, 'Bank account number'),
        'emergency_contact_name' => employeeText($input['emergency_contact_name'] ?? '', 200, 'Emergency contact name'),
        'emergency_contact_phone' => employeeText($input['emergency_contact_phone'] ?? '', 30, 'Emergency contact phone'),
        'notes' => employeeText($input['notes'] ?? '', 5000, 'Notes'),
        'status' => $status
    ];
}

function employeeRequestedLinks($input, $roleTables) {
    $inputLinks = $input['role_links'] ?? [];
    if (!is_array($inputLinks)) {
        error_response('Invalid linked staff profiles.');
    }

    $links = [];
    foreach ($roleTables as $roleType => $role) {
        $value = $inputLinks[$roleType] ?? null;
        if ($value === null || $value === '') {
            $links[$roleType] = null;
            continue;
        }
        $profileId = filter_var($value, FILTER_VALIDATE_INT);
        if ($profileId === false || $profileId < 1) {
            error_response('Select a valid linked staff profile.');
        }
        $links[$roleType] = (int)$profileId;
    }
    return $links;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $profiles = employeeProfileOptions($pdo, $school_id, $employeeRoleTables);
        $activeBanks = employeeBankOptions($pdo, true);
        $employeeId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

        if (isset($_GET['id'])) {
            if ($employeeId === false || $employeeId < 1) {
                error_response('A valid employee ID is required.');
            }
            $stmt = $pdo->prepare(
                "SELECT e.*, b.bank_name AS bank_display_name
                 FROM employees e
                 LEFT JOIN banks b ON b.id = e.bank_id
                 WHERE e.id = ? AND e.school_id = ?"
            );
            $stmt->execute([$employeeId, $school_id]);
            $employee = $stmt->fetch();
            if (!$employee) {
                error_response('Employee not found.', 404);
            }
            $employee['role_links'] = employeeRoleLinkIds($pdo, $school_id, $employeeId, $employeeRoleTables);
            $employee['bank_id'] = $employee['bank_id'] === null ? null : (int)$employee['bank_id'];
            success_response([
                'employee' => $employee,
                'role_profiles' => $profiles,
                'profile_types' => employeeProfileTypes($employeeRoleTables),
                'banks' => employeeBankOptions($pdo, false)
            ], 'Employee loaded.');
        }

        $salaryRateBasisColumn = employeeHasColumn($pdo, 'salary_rate_basis')
            ? 'e.salary_rate_basis'
            : "'per_month' AS salary_rate_basis";
        $stmt = $pdo->prepare(
            "SELECT e.id, e.employee_number, e.full_name, e.employee_type, e.email, e.phone, e.department, e.employment_category,
                    e.salary_amount, e.salary_currency, e.salary_period, $salaryRateBasisColumn, e.salary_payer, e.status,
                    e.created_at, e.bank_id, b.bank_name
             FROM employees e
             LEFT JOIN banks b ON b.id = e.bank_id
             WHERE e.school_id = ?
             ORDER BY e.full_name, e.id"
        );
        $stmt->execute([$school_id]);
        $employees = $stmt->fetchAll();

        $linksByEmployee = [];
        foreach ($profiles as $profile) {
            if ($profile['employee_id'] !== null) {
                $linksByEmployee[$profile['employee_id']][] = [
                    'role_type' => $profile['role_type'],
                    'label' => $profile['label'],
                    'profile_id' => $profile['profile_id'],
                    'full_name' => $profile['full_name']
                ];
            }
        }
        foreach ($employees as &$employee) {
            $employee['id'] = (int)$employee['id'];
            $employee['salary_amount'] = $employee['salary_amount'] === null
                ? null
                : (float)$employee['salary_amount'];
            $employee['bank_id'] = $employee['bank_id'] === null ? null : (int)$employee['bank_id'];
            $employee['role_profiles'] = $linksByEmployee[$employee['id']] ?? [];
        }
        unset($employee);

        success_response([
            'employees' => $employees,
            'role_profiles' => $profiles,
            'profile_types' => employeeProfileTypes($employeeRoleTables),
            'banks' => $activeBanks
        ], 'Employees loaded.');
    } catch (PDOException $e) {
        error_log('Failed to load employees: ' . $e->getMessage());
        error_response('Could not load employee records. Ensure the employee migration has been run.', 500);
    }
}

if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT'], true)) {
    error_response('Invalid request method.', 405);
}

$missingPayColumns = [];
foreach (['salary_rate_basis', 'contract_end_date'] as $payColumn) {
    if (!employeeHasColumn($pdo, $payColumn)) {
        $missingPayColumns[] = $payColumn;
    }
}
if ($missingPayColumns) {
    $databaseName = $pdo->query('SELECT DATABASE()')->fetchColumn();
    error_response(
        'Database ' . $databaseName . ' is missing employee columns: ' . implode(', ', $missingPayColumns)
        . '. Select this database in phpMyAdmin and run database/new/setup_employee_payroll.sql.',
        409
    );
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    error_response('Invalid employee data.');
}

$csrfToken = $input['csrf_token'] ?? '';
if (
    empty($_SESSION['employees_csrf_token'])
    || !is_string($csrfToken)
    || !hash_equals($_SESSION['employees_csrf_token'], $csrfToken)
) {
    error_response('Your session expired. Refresh the page and try again.', 403);
}

$employee = employeePayload($input);
$roleLinks = employeeRequestedLinks($input, $employeeRoleTables);
$hasExistingProfile = ($input['has_existing_profile'] ?? false) === true;
$existingProfileIds = array_filter($roleLinks, static function ($id) { return $id !== null; });
if ($hasExistingProfile && count($existingProfileIds) !== 1) {
    error_response('Choose the existing profile to link.');
}
if (!$hasExistingProfile && count($existingProfileIds) !== 0) {
    error_response('Choose whether to link an existing profile.');
}
if (count($existingProfileIds) > 1) {
    error_response('Link one existing profile at a time.');
}
$employeeId = null;
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $employeeId = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    if ($employeeId === false || $employeeId < 1) {
        error_response('A valid employee ID is required.');
    }
}

try {
    if ($employeeId !== null) {
        $stmt = $pdo->prepare("SELECT employee_number, bank_id, salary_payer, employment_category FROM employees WHERE id = ? AND school_id = ?");
        $stmt->execute([$employeeId, $school_id]);
        $existingEmployee = $stmt->fetch();
        if (!$existingEmployee) {
            error_response('Employee not found.', 404);
        }
        if ($employee['employee_number'] === null) {
            $employee['employee_number'] = $existingEmployee['employee_number'];
        }
    } else {
        $existingEmployee = null;
    }

    if ($employee['bank_id'] !== null) {
        $stmt = $pdo->prepare("SELECT status FROM banks WHERE id = ?");
        $stmt->execute([$employee['bank_id']]);
        $bankStatus = $stmt->fetchColumn();
        if ($bankStatus === false) {
            error_response('The selected bank is not available.');
        }
        $isCurrentInactiveBank = $employeeId !== null
            && $existingEmployee['bank_id'] !== null
            && (int)$existingEmployee['bank_id'] === $employee['bank_id'];
        if ($bankStatus !== 'active' && !$isCurrentInactiveBank) {
            error_response('Select an active bank from the admin Settings bank list.');
        }
    }

    foreach ($employeeRoleTables as $roleType => $role) {
        if ($roleLinks[$roleType] === null) {
            continue;
        }
        $table = $role['table'];
        $stmt = $pdo->prepare("SELECT employee_id FROM `$table` WHERE id = ? AND school_id = ?");
        $stmt->execute([$roleLinks[$roleType], $school_id]);
        $linkedEmployeeId = $stmt->fetchColumn();
        if ($linkedEmployeeId === false) {
            error_response('A linked staff profile does not belong to this school.', 422);
        }
        if ($linkedEmployeeId !== null && (int)$linkedEmployeeId !== $employeeId) {
            error_response('A selected staff profile is already linked to another employee.', 409);
        }
    }

    $pdo->beginTransaction();
    if ($employeeId !== null) {
        $stmt = $pdo->prepare('SELECT id FROM employees WHERE id = ? AND school_id = ? FOR UPDATE');
        $stmt->execute([$employeeId, $school_id]);
        if (!$stmt->fetchColumn()) {
            throw new RuntimeException('Employee not found. Reload the employee list and try again.');
        }
        if ($employee['salary_payer'] === 'government' || $employee['employment_category'] === 'government') {
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM employee_payroll_plans
                 WHERE employee_id = ? AND status = 'active'"
            );
            $stmt->execute([$employeeId]);
            if ((int)$stmt->fetchColumn() > 0) {
                throw new RuntimeException('End the active school payroll plan before changing this employee to government-paid.');
            }
        }
    }
    if ($employeeId === null) {
        $columns = array_keys($employee);
        $columnSql = implode(', ', array_map(function ($column) {
            return "`$column`";
        }, $columns));
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $stmt = $pdo->prepare(
            "INSERT INTO employees (school_id, $columnSql)
             VALUES (?, $placeholders)"
        );
        $stmt->execute(array_merge([$school_id], array_values($employee)));
        $employeeId = (int)$pdo->lastInsertId();

        if ($employee['employee_number'] === null) {
            $employeeNumber = 'EMP-' . date('Y') . '-' . str_pad((string)$employeeId, 5, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare("UPDATE employees SET employee_number = ? WHERE id = ? AND school_id = ?");
            $stmt->execute([$employeeNumber, $employeeId, $school_id]);
        }
    } else {
        $updates = [];
        foreach (array_keys($employee) as $column) {
            $updates[] = "`$column` = ?";
        }
        $stmt = $pdo->prepare(
            "UPDATE employees SET " . implode(', ', $updates) . "
             WHERE id = ? AND school_id = ?"
        );
        $stmt->execute(array_merge(array_values($employee), [$employeeId, $school_id]));
    }

    foreach ($employeeRoleTables as $roleType => $role) {
        $table = $role['table'];
        $stmt = $pdo->prepare("UPDATE `$table` SET employee_id = NULL WHERE school_id = ? AND employee_id = ?");
        $stmt->execute([$school_id, $employeeId]);

        if ($roleLinks[$roleType] !== null) {
            $stmt = $pdo->prepare(
                "UPDATE `$table`
                 SET employee_id = ?
                 WHERE id = ? AND school_id = ? AND employee_id IS NULL"
            );
            $stmt->execute([$employeeId, $roleLinks[$roleType], $school_id]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('A selected staff profile could not be linked. Reload the page and try again.');
            }
        }
    }

    $pdo->commit();
    success_response(['id' => $employeeId], $_SERVER['REQUEST_METHOD'] === 'POST'
        ? 'Employee added successfully.'
        : 'Employee updated successfully.');
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_response($e->getMessage(), 409);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Failed to save employee: ' . $e->getMessage());
    if ($e->getCode() === '23000') {
        error_response('Employee number or linked staff profile is already in use.', 409);
    }
    error_response('Could not save this employee.', 500);
}
?>
