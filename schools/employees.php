<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($pdo)) {
    require_once __DIR__ . '/../config.php';
}
if (!isset($_SESSION['school_id'], $_SESSION['school_token'])) {
    header('Location: index.php?route=login');
    exit;
}
if (empty($_SESSION['employees_csrf_token'])) {
    $_SESSION['employees_csrf_token'] = bin2hex(random_bytes(32));
}
$school_name = $_SESSION['school_name'] ?? 'School';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Employees - <?php echo htmlspecialchars($school_name, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/notifications.css">
    <style>
        :root { --form-field-bg: #F0F4F9; }
        body { background: #F0F4F9; color: #202124; font-family: Arial, sans-serif; font-size: 14px; }
        .card { border: 1px solid #e8eaed; border-radius: 12px; margin-bottom: 20px; padding: 20px; }
        .main-content .employee-table-card { background: transparent !important; border: 1px solid #e1e7ef !important; border-radius: 12px !important; box-shadow: none !important; padding: 20px !important; }
        .form-control, .form-select { background-color: #F0F4F9; }
        #mainContent .form-control, #mainContent .form-select,
        #mainContent input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        #mainContent select, #mainContent textarea,
        #employeeModal .form-control, #employeeModal .form-select {
            background-color: #F0F4F9 !important;
        }
        .table th, .table td { vertical-align: middle; }
        .employee-name { min-width: 190px; }
        .employee-links { min-width: 180px; }
        .sensitive-note { font-size: 12px; color: #5f6368; }
        .employee-page-header { margin-bottom: 20px !important; }
        .employee-page-header .btn { min-height: 42px; white-space: nowrap; }
        .modal-section-title { font-size: 15px; font-weight: 600; margin: 20px 0 12px; }
        .modal-section-title:first-child { margin-top: 0; }
        .profile-choice-panel { border: 1px solid #dadce0; border-radius: 10px; padding: 16px; background: #fff; }
        .profile-choice-panel[hidden] { display: none !important; }
        #employeeModal .modal-dialog-scrollable { height: calc(100% - var(--bs-modal-margin) * 2); }
        #employeeModal .modal-dialog-scrollable .modal-content {
            max-height: 100%;
            overflow: hidden;
        }
        #employeeModal #employeeForm {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            min-height: 0;
            overflow: hidden;
        }
        #employeeModal .modal-header,
        #employeeModal .modal-footer { flex: 0 0 auto; }
        #employeeModal .modal-dialog-scrollable .modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
        }
        @media (max-width: 768px) {
            main.main-content { margin-top: calc(var(--header-height, 64px) + 12px); padding: 20px 16px 24px; }
            .employee-page-header { align-items: flex-start !important; gap: 14px !important; }
            .employee-page-header .btn { align-self: flex-start; }
            .employee-actions { width: 100%; }
            .employee-actions .btn { flex: 1; }
        }
    </style>
</head>
<body class="dashboard-page">
    <?php require_once 'includes/header.php'; ?>
    <?php $active_page = 'employees'; require_once 'includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <div class="employee-page-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="page-title mb-1">School Employees</h1>
                <p class="text-muted mb-0">Manage staff profiles, employment details, monthly salary responsibility, and bank information.</p>
            </div>
            <button type="button" class="btn btn-primary" id="addEmployeeButton">Add Employee</button>
        </div>

        <div class="alert alert-info">
            Set pay timing separately from the rate basis. For example, a daily rate can accumulate into a weekly payment, while a contract total can be due at contract completion. Government-paid employees are excluded from school payroll.
        </div>
        <div id="employeeFeedback" class="alert d-none" role="alert"></div>

        <section class="card employee-table-card">
            <div class="row g-3 align-items-center mb-3">
                <div class="col-md-6">
                    <label class="form-label" for="employeeSearch">Search employees</label>
                    <input type="search" class="form-control" id="employeeSearch" placeholder="Name, employee number, type, or phone">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="employeeStatusFilter">Status</label>
                    <select class="form-select" id="employeeStatusFilter">
                        <option value="">All statuses</option>
                        <option value="active">Active</option>
                        <option value="on_leave">On leave</option>
                        <option value="inactive">Inactive</option>
                        <option value="terminated">Terminated</option>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th class="employee-name">Employee</th>
                            <th>Type / Department</th>
                            <th>Contact</th>
                            <th>Salary</th>
                            <th>Salary paid by</th>
                            <th>Bank</th>
                            <th>Status</th>
                            <th class="employee-links">Linked staff profile</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="employeesTableBody">
                        <tr><td colspan="9" class="text-center text-muted">Loading employees...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <div class="modal fade" id="employeeModal" tabindex="-1" aria-labelledby="employeeModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <form id="employeeForm">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="employeeModalTitle">Add Employee</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="employeeId">
                        <div class="profile-choice-panel mb-3">
                            <div class="modal-section-title">Does this employee already have a profile in the system?</div>
                            <div class="d-flex gap-4">
                                <label class="form-check"><input class="form-check-input" type="radio" name="hasExistingProfile" value="no" checked> <span class="form-check-label">No, add a new person</span></label>
                                <label class="form-check"><input class="form-check-input" type="radio" name="hasExistingProfile" value="yes"> <span class="form-check-label">Yes, link an existing profile</span></label>
                            </div>
                            <div id="existingProfilePicker" class="row g-3 mt-1" hidden>
                                <div class="col-md-6">
                                    <label class="form-label" for="existingProfileType">Profile type</label>
                                    <select class="form-select" id="existingProfileType">
                                        <option value="">Choose a profile type</option>
                                        <option value="teacher">Teacher</option>
                                        <option value="finance_manager">Finance manager</option>
                                        <option value="librarian">Librarian</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="existingProfileId">Existing profile</label>
                                    <select class="form-select" id="existingProfileId" disabled><option value="">Choose a profile type first</option></select>
                                </div>
                                <div class="col-12 small text-muted">Only profiles belonging to this school are listed. New profile types can be added to the staff profile registry.</div>
                            </div>
                        </div>
                        <div id="employeeDetailsSection">
                        <div class="modal-section-title">Personal and employment details</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="employeeFullName">Full name <span class="text-danger">*</span></label>
                                <input class="form-control" id="employeeFullName" maxlength="200" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="employeeNumber">Employee number</label>
                                <input class="form-control" id="employeeNumber" maxlength="40" placeholder="Assigned when saved">
                                <div class="form-text">Leave blank to generate one automatically.</div>
                            </div>
                            <div class="col-md-3" id="employeeTypeField">
                                <label class="form-label" for="employeeType">Job title / employee type <span class="text-danger">*</span></label>
                                <input class="form-control" id="employeeType" list="employeeTypeOptions" maxlength="100" required>
                                <datalist id="employeeTypeOptions">
                                    <option value="Teacher"></option>
                                    <option value="Head Teacher"></option>
                                    <option value="Administrator"></option>
                                    <option value="Finance Manager"></option>
                                    <option value="Librarian"></option>
                                    <option value="Examination Department Head"></option>
                                    <option value="Support Staff"></option>
                                    <option value="Security"></option>
                                    <option value="Transport"></option>
                                    <option value="Kitchen"></option>
                                    <option value="Maintenance"></option>
                                </datalist>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="employeeGender">Gender</label>
                                <select class="form-select" id="employeeGender">
                                    <option value="">Not specified</option>
                                    <option value="Female">Female</option>
                                    <option value="Male">Male</option>
                                    <option value="Other">Other</option>
                                    <option value="Prefer not to say">Prefer not to say</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="employeeDateOfBirth">Date of birth</label>
                                <input type="date" class="form-control" id="employeeDateOfBirth">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="employeeNationalId">National ID / Passport</label>
                                <input class="form-control" id="employeeNationalId" maxlength="40">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="employeeStatus">Employment status</label>
                                <select class="form-select" id="employeeStatus">
                                    <option value="active">Active</option>
                                    <option value="on_leave">On leave</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="terminated">Terminated</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="employeePhone">Phone number</label>
                                <input type="tel" class="form-control" id="employeePhone" maxlength="30">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="employeeEmail">Email</label>
                                <input type="email" class="form-control" id="employeeEmail" maxlength="255">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="employeeDepartment">Department</label>
                                <input class="form-control" id="employeeDepartment" maxlength="100" placeholder="e.g. Mathematics, Administration">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="employeeAddress">Address</label>
                                <textarea class="form-control" id="employeeAddress" rows="2" maxlength="5000"></textarea>
                            </div>
                        </div>

                        <div class="modal-section-title">Employment and salary</div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="employeeCategory">Employee category <span class="text-danger">*</span></label>
                                <select class="form-select" id="employeeCategory" required>
                                    <option value="school_board">School board employee</option>
                                    <option value="government">Government employee</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="employeeEmploymentType">Employment arrangement</label>
                                <select class="form-select" id="employeeEmploymentType">
                                    <option value="">Select arrangement</option>
                                    <option value="Permanent">Permanent</option>
                                    <option value="Contract">Contract</option>
                                    <option value="Casual">Casual</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="employeeHireDate">Hire date</label>
                                <input type="date" class="form-control" id="employeeHireDate">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="employeeSalaryPeriod">Pay timing</label>
                                <select class="form-select" id="employeeSalaryPeriod">
                                    <option value="monthly">Monthly</option>
                                    <option value="weekly">Weekly</option>
                                    <option value="daily">Daily</option>
                                    <option value="end_of_contract">At contract completion</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="employeeSalaryRateBasis">Rate basis</label>
                                <select class="form-select" id="employeeSalaryRateBasis">
                                    <option value="per_month">Monthly amount</option>
                                    <option value="per_week">Weekly amount</option>
                                    <option value="per_day">Daily rate</option>
                                    <option value="contract_total">Total contract amount</option>
                                </select>
                                <div class="form-text">For weekly pay based on attendance, choose a daily rate.</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="employeeSalary">Pay rate / amount (KES)</label>
                                <input type="number" class="form-control" id="employeeSalary" min="0" max="9999999999.99" step="0.01" placeholder="Optional">
                            </div>
                            <div class="col-md-4" id="employeeContractEndDateWrap" hidden>
                                <label class="form-label" for="employeeContractEndDate">Contract end date</label>
                                <input type="date" class="form-control" id="employeeContractEndDate">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="employeeSalaryPayer">Salary paid by</label>
                                <select class="form-select" id="employeeSalaryPayer">
                                    <option value="unknown">Not specified</option>
                                    <option value="school">School</option>
                                    <option value="government">Government</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="modal-section-title">Bank and emergency contact</div>
                        <p class="sensitive-note">Bank details are omitted from the employee list and only loaded when an authorized school account opens this employee’s record.</p>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label" for="employeeBankId">Bank</label>
                                <select class="form-select" id="employeeBankId">
                                    <option value="">Select a bank</option>
                                </select>
                                <div class="form-text">Bank choices are managed in Admin Settings.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="employeeBankBranch">Branch</label>
                                <input class="form-control" id="employeeBankBranch" maxlength="120">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="employeeBankAccountName">Account name</label>
                                <input class="form-control" id="employeeBankAccountName" maxlength="200">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="employeeBankAccountNumber">Account number</label>
                                <input class="form-control" id="employeeBankAccountNumber" maxlength="100" autocomplete="off">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="employeeEmergencyName">Emergency contact name</label>
                                <input class="form-control" id="employeeEmergencyName" maxlength="200">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="employeeEmergencyPhone">Emergency contact phone</label>
                                <input type="tel" class="form-control" id="employeeEmergencyPhone" maxlength="30">
                            </div>
                        </div>

                        <div class="modal-section-title">System profile details</div>
                        <p class="sensitive-note">Linking an existing profile does not create or change that person’s login credentials.</p>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="employeeNotes">Notes</label>
                                <textarea class="form-control" id="employeeNotes" rows="2" maxlength="5000"></textarea>
                            </div>
                        </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="saveEmployeeButton">Save Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const employeesCsrfToken = <?php echo json_encode($_SESSION['employees_csrf_token']); ?>;
        const employeeModal = new bootstrap.Modal(document.getElementById('employeeModal'));
        const employeeForm = document.getElementById('employeeForm');
        const employeesTableBody = document.getElementById('employeesTableBody');
        const employeeFeedback = document.getElementById('employeeFeedback');
        let profileTypes = [];
        let profileLabels = {};
        let employees = [];
        let roleProfiles = [];
        let bankOptions = [];

        function showEmployeeFeedback(message, isSuccess) {
            employeeFeedback.className = `alert ${isSuccess ? 'alert-success' : 'alert-danger'}`;
            employeeFeedback.textContent = message;
        }

        function employeeStatusLabel(status) {
            return {
                active: 'Active',
                on_leave: 'On leave',
                inactive: 'Inactive',
                terminated: 'Terminated'
            }[status] || status;
        }

        function salaryPayerLabel(payer) {
            return {
                school: 'School',
                government: 'Government',
                other: 'Other',
                unknown: 'Not specified'
            }[payer] || 'Not specified';
        }

        function updateExistingProfileOptions(selectedId = '') {
            const roleType = document.getElementById('existingProfileType').value;
            const select = document.getElementById('existingProfileId');
            const employeeId = Number(document.getElementById('employeeId').value || 0);
            select.replaceChildren();
            const empty = document.createElement('option');
            empty.value = '';
            empty.textContent = roleType ? `Choose a ${profileLabels[roleType] || 'profile'}` : 'Choose a profile type first';
            select.appendChild(empty);
            select.disabled = !roleType;
            roleProfiles.filter(profile => profile.role_type === roleType).forEach(profile => {
                const option = document.createElement('option');
                option.value = profile.profile_id;
                const contact = profile.email || profile.phone;
                const alreadyLinked = profile.employee_id !== null && profile.employee_id !== employeeId;
                option.textContent = `${profile.full_name || profile.label}${contact ? ' - ' + contact : ''}${alreadyLinked ? ' (already in employee list)' : ''}`;
                select.appendChild(option);
            });
            select.value = selectedId ? String(selectedId) : '';
        }

        function setProfileTypes(types) {
            profileTypes = Array.isArray(types) ? types : [];
            profileLabels = Object.fromEntries(profileTypes.map(profile => [profile.type, profile.label]));
            const select = document.getElementById('existingProfileType');
            const current = select.value;
            select.replaceChildren(new Option('Choose a profile type', ''));
            profileTypes.forEach(profile => select.appendChild(new Option(profile.label, profile.type)));
            select.value = profileTypes.some(profile => profile.type === current) ? current : '';
        }

        function setExistingProfileMode(isExisting) {
            document.getElementById('existingProfilePicker').hidden = !isExisting;
            const typeInput = document.getElementById('employeeType');
            const typeField = document.getElementById('employeeTypeField');
            const profileType = document.getElementById('existingProfileType').value;
            typeField.hidden = isExisting;
            typeInput.required = !isExisting;
            if (isExisting && profileType) typeInput.value = profileLabels[profileType] || 'Other';
            if (!isExisting) {
                document.getElementById('existingProfileType').value = '';
                updateExistingProfileOptions();
            }
        }

        function syncEmployeePaySettings() {
            const frequency = document.getElementById('employeeSalaryPeriod').value;
            const basisSelect = document.getElementById('employeeSalaryRateBasis');
            const allowed = {
                daily: ['per_day'],
                weekly: ['per_day', 'per_week'],
                monthly: ['per_month'],
                end_of_contract: ['contract_total']
            }[frequency] || ['per_month'];
            Array.from(basisSelect.options).forEach(option => {
                option.disabled = !allowed.includes(option.value);
            });
            if (!allowed.includes(basisSelect.value)) basisSelect.value = allowed[0];
            const basisLabels = {
                per_day: 'Daily rate (KES)',
                per_week: 'Weekly amount (KES)',
                per_month: 'Monthly amount (KES)',
                contract_total: 'Total contract amount (KES)'
            };
            document.querySelector('label[for="employeeSalary"]').textContent = basisLabels[basisSelect.value] || 'Pay rate / amount (KES)';
            const isContract = document.getElementById('employeeEmploymentType').value === 'Contract';
            const hasContractEnd = isContract || frequency === 'end_of_contract';
            document.getElementById('employeeContractEndDateWrap').hidden = !hasContractEnd;
            document.getElementById('employeeContractEndDate').required = frequency === 'end_of_contract';
        }

        function setBankOptions(selectedBankId) {
            const select = document.getElementById('employeeBankId');
            select.replaceChildren();
            const empty = document.createElement('option');
            empty.value = '';
            empty.textContent = 'Select a bank';
            select.appendChild(empty);

            bankOptions.forEach(bank => {
                const option = document.createElement('option');
                option.value = bank.id;
                option.textContent = bank.status === 'active'
                    ? bank.bank_name
                    : `${bank.bank_name} (inactive)`;
                option.disabled = bank.status !== 'active'
                    && Number(bank.id) !== Number(selectedBankId);
                select.appendChild(option);
            });
            select.value = selectedBankId ? String(selectedBankId) : '';
        }

        function renderEmployees() {
            const search = document.getElementById('employeeSearch').value.trim().toLowerCase();
            const status = document.getElementById('employeeStatusFilter').value;
            const filtered = employees.filter(employee => {
                const searchable = [
                    employee.full_name,
                    employee.employee_number,
                    employee.employee_type,
                    employee.department,
                    employee.phone
                ].join(' ').toLowerCase();
                return (!search || searchable.includes(search))
                    && (!status || employee.status === status);
            });

            employeesTableBody.replaceChildren();
            if (!filtered.length) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 9;
                cell.className = 'text-center text-muted';
                cell.textContent = employees.length
                    ? 'No employees match your search.'
                    : 'No employee profiles found. Add an employee to get started.';
                row.appendChild(cell);
                employeesTableBody.appendChild(row);
                return;
            }

            filtered.forEach(employee => {
                const row = document.createElement('tr');
                const nameCell = document.createElement('td');
                nameCell.className = 'employee-name';
                const name = document.createElement('strong');
                name.textContent = employee.full_name;
                const number = document.createElement('div');
                number.className = 'small text-muted';
                number.textContent = employee.employee_number || 'No employee number';
                nameCell.append(name, number);

                const typeCell = document.createElement('td');
                const categoryLabel = employee.employment_category === 'government' ? 'Government' : 'School board';
                typeCell.textContent = [employee.employee_type, employee.department, categoryLabel].filter(Boolean).join(' · ');

                const contactCell = document.createElement('td');
                contactCell.textContent = [employee.phone, employee.email].filter(Boolean).join('\n') || '—';
                contactCell.style.whiteSpace = 'pre-line';

                const salaryCell = document.createElement('td');
                const salaryBasisLabel = {
                    per_day: 'per day',
                    per_week: 'per week',
                    per_month: 'per month',
                    contract_total: 'at contract completion'
                }[employee.salary_rate_basis || 'per_month'] || 'per month';
                salaryCell.textContent = employee.salary_amount === null
                    ? 'Not recorded'
                    : `KES ${Number(employee.salary_amount).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${salaryBasisLabel}`;

                const payerCell = document.createElement('td');
                payerCell.textContent = salaryPayerLabel(employee.salary_payer);

                const bankCell = document.createElement('td');
                bankCell.textContent = employee.bank_name || '—';

                const statusCell = document.createElement('td');
                const statusBadge = document.createElement('span');
                statusBadge.className = `badge ${employee.status === 'active' ? 'text-bg-success' : 'text-bg-secondary'}`;
                statusBadge.textContent = employeeStatusLabel(employee.status);
                statusCell.appendChild(statusBadge);

                const linksCell = document.createElement('td');
                linksCell.className = 'employee-links';
                const linkedRoles = employee.role_profiles || [];
                linksCell.textContent = linkedRoles.length
                    ? linkedRoles.map(link => link.label).join(', ')
                    : 'No linked profile';

                const actionsCell = document.createElement('td');
                const editButton = document.createElement('button');
                editButton.type = 'button';
                editButton.className = 'btn btn-sm btn-outline-primary';
                editButton.textContent = 'Edit';
                editButton.addEventListener('click', () => editEmployee(employee.id));
                actionsCell.appendChild(editButton);

                row.append(nameCell, typeCell, contactCell, salaryCell, payerCell, bankCell, statusCell, linksCell, actionsCell);
                employeesTableBody.appendChild(row);
            });
        }

        async function loadEmployees() {
            try {
                const response = await fetch('api/employees.php', { cache: 'no-store' });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.error || 'Could not load employees.');
                }
                employees = result.data.employees;
                roleProfiles = result.data.role_profiles;
                setProfileTypes(result.data.profile_types);
                bankOptions = result.data.banks;
                renderEmployees();
                employeeFeedback.classList.add('d-none');
            } catch (error) {
                console.error('Employee list load failed:', error);
                employeesTableBody.replaceChildren();
                showEmployeeFeedback(error.message, false);
            }
        }

        function setEmployeeForm(employee) {
            const values = {
                employeeId: employee ? employee.id : '',
                employeeFullName: employee ? employee.full_name : '',
                employeeNumber: employee ? employee.employee_number : '',
                employeeType: employee ? employee.employee_type : '',
                employeeCategory: employee && employee.employment_category ? employee.employment_category : 'school_board',
                employeeGender: employee ? employee.gender : '',
                employeeDateOfBirth: employee ? employee.date_of_birth : '',
                employeeNationalId: employee ? employee.national_id : '',
                employeeStatus: employee ? employee.status : 'active',
                employeePhone: employee ? employee.phone : '',
                employeeEmail: employee ? employee.email : '',
                employeeDepartment: employee ? employee.department : '',
                employeeAddress: employee ? employee.address : '',
                employeeEmploymentType: employee ? employee.employment_type : '',
                employeeHireDate: employee ? employee.hire_date : '',
                employeeContractEndDate: employee ? employee.contract_end_date : '',
                employeeSalary: employee && employee.salary_amount !== null ? employee.salary_amount : '',
                employeeSalaryPeriod: employee && employee.salary_period ? employee.salary_period : 'monthly',
                employeeSalaryRateBasis: employee && employee.salary_rate_basis ? employee.salary_rate_basis : 'per_month',
                employeeSalaryPayer: employee ? employee.salary_payer : 'unknown',
                employeeBankId: employee ? employee.bank_id : '',
                employeeBankBranch: employee ? employee.bank_branch : '',
                employeeBankAccountName: employee ? employee.bank_account_name : '',
                employeeBankAccountNumber: employee ? employee.bank_account_number : '',
                employeeEmergencyName: employee ? employee.emergency_contact_name : '',
                employeeEmergencyPhone: employee ? employee.emergency_contact_phone : '',
                employeeNotes: employee ? employee.notes : ''
            };
            Object.keys(values).forEach(id => {
                document.getElementById(id).value = values[id] || '';
            });
            document.getElementById('employeeStatus').value = employee ? employee.status : 'active';
            syncEmployeePaySettings();
            setBankOptions(employee ? employee.bank_id : null);
            const linked = employee && employee.role_links
                ? Object.entries(employee.role_links).find(([, id]) => id)
                : null;
            document.querySelector(`input[name="hasExistingProfile"][value="${linked ? 'yes' : 'no'}"]`).checked = true;
            document.getElementById('existingProfileType').value = linked ? linked[0] : '';
            updateExistingProfileOptions(linked ? linked[1] : '');
            setExistingProfileMode(Boolean(linked));
            document.getElementById('employeeModalTitle').textContent = employee ? 'Edit Employee' : 'Add Employee';
        }

        function employeeFormPayload() {
            return {
                csrf_token: employeesCsrfToken,
                id: document.getElementById('employeeId').value || undefined,
                full_name: document.getElementById('employeeFullName').value,
                employee_number: document.getElementById('employeeNumber').value,
                employee_type: document.getElementById('employeeType').value,
                has_existing_profile: document.querySelector('input[name="hasExistingProfile"]:checked').value === 'yes',
                employment_category: document.getElementById('employeeCategory').value,
                gender: document.getElementById('employeeGender').value,
                date_of_birth: document.getElementById('employeeDateOfBirth').value,
                national_id: document.getElementById('employeeNationalId').value,
                status: document.getElementById('employeeStatus').value,
                phone: document.getElementById('employeePhone').value,
                email: document.getElementById('employeeEmail').value,
                department: document.getElementById('employeeDepartment').value,
                address: document.getElementById('employeeAddress').value,
                employment_type: document.getElementById('employeeEmploymentType').value,
                hire_date: document.getElementById('employeeHireDate').value,
                contract_end_date: document.getElementById('employeeContractEndDate').value,
                salary_amount: document.getElementById('employeeSalary').value,
                salary_period: document.getElementById('employeeSalaryPeriod').value,
                salary_rate_basis: document.getElementById('employeeSalaryRateBasis').value,
                salary_payer: document.getElementById('employeeSalaryPayer').value,
                bank_id: document.getElementById('employeeBankId').value || null,
                bank_branch: document.getElementById('employeeBankBranch').value,
                bank_account_name: document.getElementById('employeeBankAccountName').value,
                bank_account_number: document.getElementById('employeeBankAccountNumber').value,
                emergency_contact_name: document.getElementById('employeeEmergencyName').value,
                emergency_contact_phone: document.getElementById('employeeEmergencyPhone').value,
                notes: document.getElementById('employeeNotes').value,
                role_links: (() => {
                    const links = Object.fromEntries(profileTypes.map(profile => [profile.type, null]));
                    if (document.querySelector('input[name="hasExistingProfile"]:checked').value === 'yes') {
                        links[document.getElementById('existingProfileType').value] = document.getElementById('existingProfileId').value || null;
                    }
                    return links;
                })()
            };
        }

        async function editEmployee(employeeId) {
            try {
                const response = await fetch(`api/employees.php?id=${encodeURIComponent(employeeId)}`, { cache: 'no-store' });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.error || 'Could not load employee details.');
                }
                roleProfiles = result.data.role_profiles;
                setProfileTypes(result.data.profile_types);
                bankOptions = result.data.banks;
                setEmployeeForm(result.data.employee);
                employeeModal.show();
            } catch (error) {
                console.error('Employee details load failed:', error);
                showEmployeeFeedback(error.message, false);
            }
        }

        document.getElementById('addEmployeeButton').addEventListener('click', () => {
            employeeForm.reset();
            setEmployeeForm(null);
            employeeModal.show();
        });
        document.getElementById('employeeSearch').addEventListener('input', renderEmployees);
        document.getElementById('employeeStatusFilter').addEventListener('change', renderEmployees);
        document.getElementById('employeeSalaryPeriod').addEventListener('change', syncEmployeePaySettings);
        document.getElementById('employeeSalaryRateBasis').addEventListener('change', syncEmployeePaySettings);
        document.getElementById('employeeEmploymentType').addEventListener('change', syncEmployeePaySettings);
        document.querySelectorAll('input[name="hasExistingProfile"]').forEach(input => input.addEventListener('change', () => setExistingProfileMode(input.value === 'yes')));
        document.getElementById('existingProfileType').addEventListener('change', () => {
            updateExistingProfileOptions();
            const type = document.getElementById('existingProfileType').value;
            if (type) document.getElementById('employeeType').value = profileLabels[type] || 'Other';
        });
        document.getElementById('existingProfileId').addEventListener('change', async () => {
            const roleType = document.getElementById('existingProfileType').value;
            const selected = roleProfiles.find(profile => profile.role_type === roleType
                && String(profile.profile_id) === document.getElementById('existingProfileId').value);
            if (!selected) return;
            const currentEmployeeId = Number(document.getElementById('employeeId').value || 0);
            if (selected.employee_id !== null && selected.employee_id !== currentEmployeeId) {
                try {
                    const response = await fetch(`api/employees.php?id=${encodeURIComponent(selected.employee_id)}`, { cache: 'no-store' });
                    const result = await response.json();
                    if (!response.ok || !result.success) throw new Error(result.error || 'Could not load the employee linked to this profile.');
                    roleProfiles = result.data.role_profiles;
                    setProfileTypes(result.data.profile_types);
                    bankOptions = result.data.banks;
                    setEmployeeForm(result.data.employee);
                } catch (error) {
                    console.error('Linked employee load failed:', error);
                    showEmployeeFeedback(error.message, false);
                }
                return;
            }
            document.getElementById('employeeFullName').value = selected.full_name || '';
            document.getElementById('employeeEmail').value = selected.email || '';
            document.getElementById('employeePhone').value = selected.phone || '';
            document.getElementById('employeeType').value = profileLabels[roleType] || 'Other';
        });

        employeeForm.addEventListener('submit', async event => {
            event.preventDefault();
            const employeeId = document.getElementById('employeeId').value;
            const saveButton = document.getElementById('saveEmployeeButton');
            saveButton.disabled = true;
            try {
                const response = await fetch('api/employees.php', {
                    method: employeeId ? 'PUT' : 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(employeeFormPayload())
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.error || 'Could not save this employee.');
                }
                employeeModal.hide();
                showEmployeeFeedback(result.message, true);
                await loadEmployees();
            } catch (error) {
                console.error('Employee save failed:', error);
                showEmployeeFeedback(error.message, false);
            } finally {
                saveButton.disabled = false;
            }
        });

        loadEmployees();
    </script>
    <?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
