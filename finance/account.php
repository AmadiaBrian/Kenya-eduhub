<?php
// Finance Manager Account Page
// Authentication is handled by index.php router
$finance_manager_id = $_SESSION['finance_manager_id'];
$finance_manager_name = $_SESSION['finance_manager_name'] ?? 'Finance Manager';
$school_id = $_SESSION['school_id'];
$school_name = $_SESSION['school_name'] ?? 'School';
$success_message = '';
$errors = [];
$destination_labels = [
    'till' => 'Till Number',
    'paybill' => 'Paybill',
    'bank' => 'Bank Account',
    'other' => 'Other Source'
];

if (isset($_GET['success'])) {
    $success_message = trim((string) $_GET['success']);
}

if (isset($_GET['error'])) {
    $errors[] = trim((string) $_GET['error']);
}

// Fetch the active payout destination configured in School Settings.
$saved_payout_account = null;
try {
    $pStmt = $pdo->prepare("SELECT spa.*, b.bank_name as live_bank_name, b.paybill_number as live_paybill, b.account_hint
                           FROM school_payout_accounts spa
                           LEFT JOIN banks b ON spa.bank_id = b.id
                           WHERE spa.school_id = ? AND spa.status = 'active'
                           ORDER BY spa.is_default DESC, spa.id DESC LIMIT 1");
    $pStmt->execute([$school_id]);
    $saved_payout_account = $pStmt->fetch();
} catch (PDOException $e) {
    error_log("Failed to fetch saved payout account: " . $e->getMessage());
}

$active_banks = [];
try {
    $bStmt = $pdo->query("SELECT * FROM banks WHERE status = 'active' ORDER BY bank_name ASC");
    $active_banks = $bStmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch active banks: " . $e->getMessage());
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Get the withdrawal PIN configured for the school.
$school_withdrawal_pin = '';
try {
    $stmt = $pdo->prepare("SELECT withdrawal_pin FROM schools WHERE id = ?");
    $stmt->execute([$school_id]);
    $school_withdrawal_pin = $stmt->fetchColumn() ?: '';
} catch (PDOException $e) {
    error_log("Failed to fetch school withdrawal PIN: " . $e->getMessage());
}

// Get school account balance
$school_balance = 0;
try {
    $stmt = $pdo->prepare("SELECT balance, created_at, updated_at FROM school_balances WHERE school_id = ?");
    $stmt->execute([$school_id]);
    $balance_data = $stmt->fetch();
    
    if ($balance_data) {
        $school_balance = $balance_data['balance'];
        $created_at = $balance_data['created_at'];
        $updated_at = $balance_data['updated_at'];
    }
} catch (PDOException $e) {
    error_log("Failed to fetch school balance: " . $e->getMessage());
}

$pending_withdrawals = 0;
$pending_withdrawal_details = [];
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_withdrawals WHERE school_id = ? AND status = 'pending'");
    $stmt->execute([$school_id]);
    $pending_withdrawals = (float) $stmt->fetchColumn();
    
    // Get details of pending withdrawals for debugging
    $stmt = $pdo->prepare("SELECT id, amount, status, reference_number, created_at FROM school_withdrawals WHERE school_id = ? AND status = 'pending'");
    $stmt->execute([$school_id]);
    $pending_withdrawal_details = $stmt->fetchAll();
    
    // Debug logging
    error_log("Balance Check - School ID: $school_id, Total Balance: $school_balance, Pending Withdrawals: $pending_withdrawals, Available: " . max(0, (float) $school_balance - $pending_withdrawals));
    error_log("Pending Withdrawal Details: " . json_encode($pending_withdrawal_details));
} catch (PDOException $e) {
    error_log("Failed to fetch pending withdrawals: " . $e->getMessage());
}
$available_to_withdraw = max(0, (float) $school_balance - $pending_withdrawals);

// Get recent fee payments that contributed to balance
$recent_payments = [];
try {
    $stmt = $pdo->prepare("SELECT fp.id, fp.receipt_number, fp.amount, fp.payment_date, fp.payment_method, fp.status, fp.term, fp.year, fp.fee_type, s.first_name, s.last_name, s.admission_number 
                          FROM fee_payments fp 
                          JOIN students s ON fp.student_id = s.id 
                          WHERE s.school_id = ? AND fp.status = 'completed'
                          ORDER BY fp.payment_date DESC LIMIT 20");
    $stmt->execute([$school_id]);
    $recent_payments = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch recent payments: " . $e->getMessage());
}

// Get recent withdrawals
$recent_withdrawals = [];
try {
    $stmt = $pdo->prepare("SELECT amount, destination_type, destination_name, destination_account, destination_extra, status, reference_number, result_desc, mpesa_receipt_number, created_at, success_at
                          FROM school_withdrawals
                          WHERE school_id = ?
                          ORDER BY created_at DESC LIMIT 15");
    $stmt->execute([$school_id]);
    $recent_withdrawals = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch recent withdrawals: " . $e->getMessage());
}

$recent_payroll_disbursements = [];
try {
    $stmt = $pdo->prepare("SELECT d.amount, d.payment_method, d.status, d.destination_phone, d.destination_bank_name, d.destination_account_number, d.result_desc, d.mpesa_receipt_number, d.created_at, d.completed_at, e.full_name AS employee_name FROM employee_payroll_disbursements d JOIN employees e ON e.id = d.employee_id AND e.school_id = d.school_id WHERE d.school_id = ? ORDER BY d.created_at DESC LIMIT 15");
    $stmt->execute([$school_id]);
    $recent_payroll_disbursements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Failed to fetch recent payroll disbursements: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Account Balance - <?php echo htmlspecialchars($finance_manager_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <link rel="stylesheet" href="../assets/css/notifications.css">
    <style>
        :root {
            --primary-color: #FF6B35;
            --secondary-color: #5f6368;
            --bg-color: #f8f9fa;
            --card-bg: #ffffff;
            --sidebar-width: 256px;
            --header-height: 64px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: var(--bg-color);
            font-family: 'Google Sans', 'Roboto', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 14px;
            color: #202124;
        }
        
        /* Header */
        .header {
            position: fixed !important;
            top: 0;
            left: 0;
            right: 0;
            height: var(--header-height);
            background: var(--bg-color);
            border-bottom: 1px solid #e8eaed;
            display: flex;
            align-items: center;
            padding: 0 24px;
            z-index: 1000;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        .menu-btn {
            background: none;
            border: none;
            cursor: pointer;
            padding: 12px;
            border-radius: 50%;
            color: #5f6368;
            transition: background 0.2s;
        }
        
        .menu-btn:hover {
            background: #f1f3f4;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 20px;
            font-weight: 400;
            color: #202124;
        }
        
        .logo i {
            color: var(--primary-color);
        }
        
        .header-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            top: var(--header-height);
            left: 0;
            width: var(--sidebar-width);
            height: calc(100vh - var(--header-height));
            background: var(--bg-color);
            overflow-y: auto;
            transition: transform 0.3s ease, margin-left 0.3s ease;
            z-index: 999;
        }
        
        .sidebar.collapsed {
            transform: translateX(-256px);
        }
        
        .sidebar-section {
            padding: 12px 0;
        }
        
        .sidebar-title {
            padding: 8px 24px;
            font-size: 12px;
            font-weight: 500;
            color: #5f6368;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 10px 24px;
            color: #5f6368;
            text-decoration: none;
            transition: background 0.2s;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
            font-size: 14px;
        }
        
        .nav-link:hover {
            background: #f1f3f4;
        }
        
        .nav-link.active {
            background: #e8f0fe;
            color: var(--primary-color);
        }
        
        .nav-link i {
            margin-right: 12px;
            font-size: 18px;
            width: 24px;
            text-align: center;
            color: #FF6B35;
        }
        
        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--header-height);
            padding: 24px;
            transition: margin-left 0.3s ease;
        }
        
        .main-content.expanded {
            margin-left: 0;
        }
        
        .page-title {
            font-size: 22px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 24px;
        }
        
        /* Cards */
        .card {
            background: var(--bg-color);
            border: 1px solid #e8eaed;
            border-radius: 8px;
            padding: 24px;
            margin-bottom: 24px;
        }
        
        .card-title {
            font-size: 18px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 16px;
        }
        
        /* Balance Card */
        .balance-card {
            background: linear-gradient(135deg, #FF6B35 0%, #FF8C42 100%);
            color: white;
            padding: 40px;
            border-radius: 12px;
            margin-bottom: 24px;
        }
        
        .balance-label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 8px;
        }
        
        .balance-amount {
            font-size: 48px;
            font-weight: 600;
            margin-bottom: 16px;
        }
        
        .balance-info {
            font-size: 12px;
            opacity: 0.8;
        }
        
        /* Table */
        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border: 1px solid #000;
            margin: 0;
        }
        
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }
        
        .table thead {
            background: #f0f0f0;
            border-bottom: 2px solid #000;
        }
        
        .table th {
            text-align: left;
            padding: 12px;
            font-size: 13px;
            font-weight: 600;
            color: #000;
            border: 1px solid #000;
            border-bottom: 2px solid #000;
        }
        
        .table td {
            padding: 12px;
            font-size: 13px;
            color: #000;
            border: 1px solid #000;
        }
        
        .table tbody tr:nth-child(even) {
            background: #f9f9f9;
        }
        
        .table tbody tr:hover {
            background: #f0f0f0;
        }

        #recentWithdrawals .withdrawals-table-wrap {
            background: #fff;
            border: 1px solid #d8dee8;
            border-radius: 8px;
        }

        #recentWithdrawals .withdrawals-table {
            min-width: 820px;
            border: 0;
            color: #263445;
            font-size: 13px;
        }

        #recentWithdrawals .withdrawals-table thead th {
            padding: 13px 15px;
            background: #eaf0f7;
            color: #263445;
            border: 1px solid #d8dee8;
            border-bottom: 2px solid #bac7d8;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .045em;
            text-transform: uppercase;
        }

        #recentWithdrawals .withdrawals-table tbody td {
            padding: 12px 15px;
            color: #263445;
            border: 1px solid #e1e6ed;
            vertical-align: middle;
        }

        #recentWithdrawals .withdrawals-table tbody tr:nth-child(even) { background: #f8fafc; }
        #recentWithdrawals .withdrawals-table tbody tr:hover { background: #eef5fc; }
        #recentWithdrawals .withdrawals-table td:nth-child(3),
        #recentWithdrawals .withdrawals-table td:nth-child(5) { min-width: 190px; overflow-wrap: anywhere; }
        #recentWithdrawals .withdrawals-table td:first-child,
        #recentWithdrawals .withdrawals-table td:last-child { white-space: nowrap; }
        
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            color: #000;
            background: #e8eaed;
        }
        
        .badge-success {
            background: #e8f5e9;
            color: #137333;
            border: 1px solid #137333;
        }
        
        .badge-info {
            background: #e8f0fe;
            color: #1967d2;
            border: 1px solid #1967d2;
        }

        .badge-warning {
            background: #fff8e1;
            color: #b06000;
            border: 1px solid #b06000;
        }

        .badge-danger {
            background: #fce8e6;
            color: #c5221f;
            border: 1px solid #c5221f;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .form-grid .full-width {
            grid-column: 1 / -1;
        }

        .form-label {
            font-weight: 500;
            color: #202124;
        }

        .form-control,
        .form-select {
            border: 1px solid #dadce0;
            border-radius: 6px;
            font-size: 14px;
            padding: 10px 12px;
        }

        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 6px;
            font-weight: 500;
            padding: 10px 18px;
        }

        .btn-primary:hover {
            background: #e85f2f;
            border-color: #e85f2f;
        }

        .withdrawal-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-256px);
                z-index: 9999;
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .balance-amount {
                font-size: 36px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <h1 class="page-title">School Account Balance</h1>
        
        <!-- Balance Card -->
        <div class="balance-card">
            <div class="balance-label">Current Balance</div>
            <div class="balance-amount">KES <?php echo number_format($school_balance, 2); ?></div>
            <div class="balance-info">
                <?php if (isset($updated_at)): ?>
                    Last updated: <?php echo date('M d, Y H:i', strtotime($updated_at)); ?>
                <?php else: ?>
                    Account created: <?php echo isset($created_at) ? date('M d, Y H:i', strtotime($created_at)) : 'N/A'; ?>
                <?php endif; ?>
            </div>
            <div class="balance-info" style="margin-top: 12px; padding-top: 12px; border-top: 1px solid rgba(255,255,255,0.3);">
                <strong>Note:</strong> This balance only includes payments received through our system (M-Pesa). Cash payments and other payment methods are not reflected in this balance.
            </div>
            <?php if ($pending_withdrawals > 0): ?>
                <div class="balance-info" style="margin-top: 8px;">
                    Pending withdrawals: KES <?php echo number_format($pending_withdrawals, 2); ?>. Withdrawable now: KES <?php echo number_format($available_to_withdraw, 2); ?>.
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2 class="card-title">Withdraw Funds (M-Pesa B2B)</h2>
            
            <?php if (empty($school_withdrawal_pin)): ?>
                <div class="alert alert-warning" style="border-radius: 16px;">
                    <span class="material-symbols-outlined me-2" style="vertical-align: middle;">warning</span> 
                    <strong>No withdrawal PIN set.</strong> Please set your withdrawal PIN in <a href="settings.php">Finance Settings</a> before making withdrawals.
                </div>
            <?php else: ?>
                <button type="button" class="btn btn-primary" onclick="showPinVerification()" style="margin-bottom: 20px;">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/1/15/M-PESA_LOGO-01.svg" alt="M-PESA" style="height: 24px; margin-right: 8px;">
                    New Withdrawal Request
                </button>
                
                <!-- PIN Verification Section -->
                <div id="pinVerificationSection" style="display: none; background: #ffffff; border: 1px solid #dadce0; border-radius: 16px; padding: 24px; margin-bottom: 24px;">
                    <div class="alert alert-info" style="border-radius: 12px;">
                        <span class="material-symbols-outlined me-2" style="vertical-align: middle;">lock</span> Enter your 4-digit withdrawal PIN to proceed
                    </div>
                    <div style="margin-bottom: 20px; max-width: 280px;">
                        <label for="withdrawalPin" style="display: block; margin-bottom: 8px; color: #202124; font-weight: 500;">Withdrawal PIN</label>
                        <input type="password" id="withdrawalPin" class="form-control" placeholder="••••" maxlength="4" style="width: 100%; padding: 12px 15px; border: 1px solid #dadce0; border-radius: 25px; background: #ffffff; color: #202124; font-size: 18px; letter-spacing: 6px; text-align: center;">
                    </div>
                    <div style="display: flex; gap: 15px;">
                        <button type="button" class="btn btn-primary" onclick="verifyWithdrawalPin()">
                            <span class="material-symbols-outlined" style="vertical-align: middle;">check</span> Verify PIN
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="hidePinVerification()">
                            Cancel
                        </button>
                    </div>
                    <div id="pinError" style="margin-top: 10px; display: none;" class="alert alert-danger"></div>
                </div>
                
                <div id="withdrawalForm" style="display: none;">
                    <form id="withdrawalRequestForm">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="payout_account_id" id="payout_account_id" value="<?php echo !empty($saved_payout_account) ? $saved_payout_account['id'] : ''; ?>">
                    
                        <!-- Saved Destination Card (If school configured a default payout account in Settings) -->
                        <?php if (!empty($saved_payout_account)): ?>
                            <div class="mb-3 p-3" style="background: #e6f4ea; border: 1px solid #ceead6; border-radius: 16px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                    <strong style="color: #137333; font-size: 15px;">
                                        <span class="material-symbols-outlined" style="vertical-align: middle; font-size: 20px;">verified</span> 
                                        Configured Disbursement Destination
                                    </strong>
                                    <a href="settings.php" style="font-size: 13px; color: #1a73e8; text-decoration: none;">Change in Settings &rarr;</a>
                                </div>
                                <div style="font-size: 14px; color: #202124; line-height: 1.6;">
                                    <?php if ($saved_payout_account['account_type'] === 'bank'): ?>
                                        <div><strong>Bank:</strong> <?php echo htmlspecialchars($saved_payout_account['bank_name'] ?: ($saved_payout_account['live_bank_name'] ?? 'Bank')); ?> (M-Pesa Paybill: <strong><?php echo htmlspecialchars($saved_payout_account['bank_paybill'] ?: ($saved_payout_account['live_paybill'] ?? '')); ?></strong>)</div>
                                        <div><strong>Account Number:</strong> <span style="font-family: monospace; font-weight: bold; background: white; padding: 2px 8px; border-radius: 4px; border: 1px solid #dadce0;"><?php echo htmlspecialchars($saved_payout_account['account_number']); ?></span></div>
                                        <div><strong>Account Name:</strong> <?php echo htmlspecialchars($saved_payout_account['account_name']); ?></div>
                                    <?php elseif ($saved_payout_account['account_type'] === 'paybill'): ?>
                                        <div><strong>Paybill:</strong> <?php echo htmlspecialchars($saved_payout_account['business_shortcode']); ?> | <strong>Account Reference:</strong> <?php echo htmlspecialchars($saved_payout_account['account_number']); ?></div>
                                        <div><strong>Business Name:</strong> <?php echo htmlspecialchars($saved_payout_account['account_name']); ?></div>
                                    <?php elseif ($saved_payout_account['account_type'] === 'till'): ?>
                                        <div><strong>Buy Goods Till:</strong> <?php echo htmlspecialchars($saved_payout_account['business_shortcode']); ?> (<?php echo htmlspecialchars($saved_payout_account['account_name']); ?>)</div>
                                    <?php endif; ?>
                                </div>

                                <div class="mt-3 pt-2" style="border-top: 1px solid rgba(0,0,0,0.06); display: flex; gap: 20px; flex-wrap: wrap;">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="destination_mode" id="mode_saved" value="saved" checked onchange="toggleDestinationMode('saved')">
                                        <label class="form-check-label" for="mode_saved" style="font-weight: 500; cursor: pointer;">
                                            Disburse to this configured destination
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="destination_mode" id="mode_custom" value="custom" onchange="toggleDestinationMode('custom')">
                                        <label class="form-check-label" for="mode_custom" style="font-weight: 500; cursor: pointer;">
                                            Send to another destination
                                        </label>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-3" style="border-radius: 16px;">
                                <span class="material-symbols-outlined me-2" style="vertical-align: middle;">info</span>
                                <strong>Tip:</strong> You can save your default school bank account in <a href="settings.php">Finance Settings</a> for quick 1-click withdrawals.
                            </div>
                            <input type="hidden" name="destination_mode" value="custom">
                        <?php endif; ?>

                        <!-- Amount Field -->
                        <div style="margin-bottom: 20px;">
                            <label for="amount" style="display: block; margin-bottom: 8px; color: #202124; font-weight: 500;">Withdrawal Amount (KES) <span class="text-danger">*</span></label>
                            <input type="number" id="amount" name="amount" class="form-control" min="10" max="<?php echo $available_to_withdraw; ?>" required placeholder="Enter amount to withdraw" style="width: 100%; padding: 12px 15px; border: 1px solid #dadce0; border-radius: 25px; background: #ffffff; color: #202124; font-size: 16px;">
                            <small class="text-muted" style="display: block; margin-top: 4px;">
                                Maximum Available: <strong>KES <?php echo number_format($available_to_withdraw, 2); ?></strong>
                                <?php if ($pending_withdrawals > 0): ?>
                                    <span class="text-warning ms-1">(KES <?php echo number_format($pending_withdrawals, 2); ?> pending confirmation)</span>
                                <?php endif; ?>
                            </small>
                        </div>

                        <!-- Custom Destination Section -->
                        <div id="customDestinationSection" style="<?php echo !empty($saved_payout_account) ? 'display: none;' : 'display: block;'; ?>">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                                <div>
                                    <label for="destination_type" style="display: block; margin-bottom: 8px; color: #202124; font-weight: 500;">Send To <span class="text-danger">*</span></label>
                                    <select id="destination_type" name="destination_type" class="form-control" onchange="updateDestinationFields()" style="width: 100%; padding: 12px 15px; border: 1px solid #dadce0; border-radius: 25px; background: #ffffff; color: #202124; font-size: 15px;">
                                        <option value="bank" selected>Commercial Bank Account (via B2B Paybill)</option>
                                        <option value="paybill">School Paybill</option>
                                        <option value="till">Buy Goods Till</option>
                                    </select>
                                </div>
                                <div id="bankSelectWrapper">
                                    <label for="bank_id" style="display: block; margin-bottom: 8px; color: #202124; font-weight: 500;">Select Commercial Bank <span class="text-danger">*</span></label>
                                    <select id="bank_id" name="bank_id" class="form-control" onchange="onAccountBankChange(this)" style="width: 100%; padding: 12px 15px; border: 1px solid #dadce0; border-radius: 25px; background: #ffffff; color: #202124; font-size: 15px;">
                                        <option value="">-- Choose Commercial Bank --</option>
                                        <?php foreach ($active_banks as $b): ?>
                                            <option value="<?php echo $b['id']; ?>"
                                                data-paybill="<?php echo htmlspecialchars($b['paybill_number']); ?>"
                                                data-hint="<?php echo htmlspecialchars($b['account_hint'] ?? ''); ?>">
                                                <?php echo htmlspecialchars($b['bank_name']); ?> (Paybill: <?php echo htmlspecialchars($b['paybill_number']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small id="bankPaybillHint" class="text-muted" style="display: block; margin-top: 4px;"></small>
                                </div>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                                <div>
                                    <label for="destination_name" id="destination_name_label" style="display: block; margin-bottom: 8px; color: #202124; font-weight: 500;">Account Title / School Name</label>
                                    <input type="text" id="destination_name" name="destination_name" class="form-control" value="<?php echo htmlspecialchars($school_name); ?>" placeholder="School name or recipient" style="width: 100%; padding: 12px 15px; border: 1px solid #dadce0; border-radius: 25px; background: #ffffff; color: #202124; font-size: 15px;">
                                </div>
                                <div>
                                    <label for="destination_account" id="destination_account_label" style="display: block; margin-bottom: 8px; color: #202124; font-weight: 500;">Bank Account Number <span class="text-danger">*</span></label>
                                    <input type="text" id="destination_account" name="destination_account" class="form-control" placeholder="Enter bank account number" style="width: 100%; padding: 12px 15px; border: 1px solid #dadce0; border-radius: 25px; background: #ffffff; color: #202124; font-size: 15px;">
                                    <small class="text-muted" id="destination_hint">Credited automatically by the bank via M-Pesa B2B</small>
                                </div>
                            </div>
                            
                            <div style="margin-bottom: 20px;">
                                <label for="destination_extra" id="destination_extra_label" style="display: block; margin-bottom: 8px; color: #202124; font-weight: 500;">Branch / Reference</label>
                                <input type="text" id="destination_extra" name="destination_extra" class="form-control" placeholder="e.g. Branch name (optional)" style="width: 100%; padding: 12px 15px; border: 1px solid #dadce0; border-radius: 25px; background: #ffffff; color: #202124; font-size: 15px;">
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="notes" style="display: block; margin-bottom: 8px; color: #202124; font-weight: 500;">Notes (Optional)</label>
                            <textarea id="notes" name="notes" class="form-control" rows="2" placeholder="Optional withdrawal notes" style="width: 100%; padding: 12px 15px; border: 1px solid #dadce0; border-radius: 16px; background: #ffffff; color: #202124; font-size: 14px;"></textarea>
                        </div>
                        
                        <div class="alert alert-info" style="border-radius: 16px; font-size: 13px;">
                            <strong>M-Pesa B2B Disbursement:</strong> Bank transfers are processed instantly via the bank's M-Pesa B2B Paybill. School Paybills and Tills are routed through Daraja B2B. Balance is updated automatically upon Safaricom confirmation.
                        </div>
                        
                        <div style="display: flex; gap: 15px;">
                            <button type="submit" class="btn btn-primary">
                                <span class="material-symbols-outlined" style="vertical-align: middle;">send</span> Withdraw Money
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="hidePinVerification()">
                                Cancel
                            </button>
                        </div>
                    </form>
                    
                    <div id="withdrawalResult" style="margin-top: 20px;"></div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Recent Withdrawals -->
        <div class="card" id="recentWithdrawals">
            <h2 class="card-title">Recent Withdrawals</h2>
            <div class="table-responsive withdrawals-table-wrap">
                <table class="table withdrawals-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Destination</th>
                            <th>Details</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_withdrawals)): ?>
                            <tr>
                                <td colspan="6" class="text-center">No withdrawals found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_withdrawals as $withdrawal): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($withdrawal['reference_number']); ?></td>
                                    <td><?php echo htmlspecialchars($destination_labels[$withdrawal['destination_type']] ?? ucfirst($withdrawal['destination_type'])); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($withdrawal['destination_account']); ?></strong>
                                        <?php if (!empty($withdrawal['destination_name'])): ?>
                                            <br><span class="text-muted"><?php echo htmlspecialchars($withdrawal['destination_name']); ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($withdrawal['destination_extra'])): ?>
                                            <br><span class="text-muted"><?php echo htmlspecialchars($withdrawal['destination_extra']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong>KES <?php echo number_format($withdrawal['amount'], 2); ?></strong></td>
                                    <?php
                                        $status_badge = in_array($withdrawal['status'], ['success', 'completed'], true) ? 'badge-success' : ($withdrawal['status'] === 'failed' ? 'badge-danger' : 'badge-warning');
                                    ?>
                                    <td>
                                        <span class="badge <?php echo $status_badge; ?>"><?php echo htmlspecialchars(ucfirst($withdrawal['status'])); ?></span>
                                        <?php if (!empty($withdrawal['mpesa_receipt_number'])): ?>
                                            <br><span class="text-muted"><?php echo htmlspecialchars($withdrawal['mpesa_receipt_number']); ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($withdrawal['result_desc']) && !in_array($withdrawal['status'], ['success', 'completed'], true)): ?>
                                            <br><span class="text-muted"><?php echo htmlspecialchars($withdrawal['result_desc']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y H:i', strtotime($withdrawal['success_at'] ?: $withdrawal['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Recent Payroll Transactions -->
        <div class="card" id="recentPayrollTransactions">
            <h2 class="card-title">Recent Payroll Transactions</h2>
            <div class="table-responsive"><table class="table">
                <thead><tr><th>Employee</th><th>Method</th><th>Destination</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                <?php if (empty($recent_payroll_disbursements)): ?>
                    <tr><td colspan="6" class="text-center">No payroll transactions found</td></tr>
                <?php else: ?>
                    <?php foreach ($recent_payroll_disbursements as $payroll_transaction): ?>
                        <?php
                            $payroll_status = strtolower((string)($payroll_transaction['status'] ?? 'pending'));
                            $payroll_badge = $payroll_status === 'completed' ? 'badge-success' : ($payroll_status === 'failed' ? 'badge-danger' : 'badge-warning');
                            $payroll_destination = $payroll_transaction['payment_method'] === 'mpesa_b2c'
                                ? ($payroll_transaction['destination_phone'] ?? '')
                                : trim(($payroll_transaction['destination_bank_name'] ?? '') . ' ' . ($payroll_transaction['destination_account_number'] ?? ''));
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($payroll_transaction['employee_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars(strtoupper(str_replace('_', ' ', $payroll_transaction['payment_method'])), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($payroll_destination ?: 'Not recorded', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><strong>KES <?php echo number_format((float)$payroll_transaction['amount'], 2); ?></strong></td>
                            <td><span class="badge <?php echo $payroll_badge; ?>"><?php echo htmlspecialchars(ucfirst($payroll_status), ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php if (!empty($payroll_transaction['mpesa_receipt_number'])): ?><br><span class="text-muted"><?php echo htmlspecialchars($payroll_transaction['mpesa_receipt_number'], ENT_QUOTES, 'UTF-8'); ?></span><?php elseif ($payroll_status === 'failed' && !empty($payroll_transaction['result_desc'])): ?><br><span class="text-muted"><?php echo htmlspecialchars($payroll_transaction['result_desc'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($payroll_transaction['completed_at'] ?: $payroll_transaction['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table></div>
        </div>

        <!-- Recent Payments -->
        <div class="card">
            <h2 class="card-title">Recent Fee Payments</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Receipt #</th>
                            <th>Student</th>
                            <th>Admission No</th>
                            <th>Amount</th>
                            <th>Term</th>
                            <th>Payment Date</th>
                            <th>Method</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_payments)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No recent payments found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_payments as $payment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($payment['receipt_number']); ?></td>
                                    <td><?php echo htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($payment['admission_number']); ?></td>
                                    <td><strong>KES <?php echo number_format($payment['amount'], 2); ?></strong></td>
                                    <td><?php echo htmlspecialchars($payment['term']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                    <td>
                                        <span class="badge badge-success"><?php echo htmlspecialchars($payment['payment_method']); ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    
    <script>
        // Set CSRF token for JavaScript
        window.currentCSRFToken = '<?php echo $csrf_token; ?>';

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            // Check if we're on mobile
            if (window.innerWidth <= 768) {
                // Mobile: toggle the 'show' class
                sidebar.classList.toggle('show');
            } else {
                // Desktop: toggle the 'collapsed' and 'expanded' classes
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
            }
        }

        // PIN Verification Functions
        function showPinVerification() {
            document.getElementById('pinVerificationSection').style.display = 'block';
            document.getElementById('withdrawalPin').focus();
        }

        function hidePinVerification() {
            document.getElementById('pinVerificationSection').style.display = 'none';
            document.getElementById('withdrawalForm').style.display = 'none';
            document.getElementById('withdrawalPin').value = '';
            document.getElementById('pinError').style.display = 'none';
        }

        function verifyWithdrawalPin() {
            const pin = document.getElementById('withdrawalPin').value;
            const pinError = document.getElementById('pinError');
            
            if (pin.length !== 4 || !/^\d+$/.test(pin)) {
                pinError.textContent = 'Please enter a valid 4-digit PIN';
                pinError.style.display = 'block';
                return;
            }
            
            // Verify PIN via API
            const formData = new FormData();
            formData.append('pin', pin);
            formData.append('csrf_token', window.currentCSRFToken);
            
            fetch('../api/verify_withdrawal_pin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // PIN verified, show withdrawal form
                    document.getElementById('pinVerificationSection').style.display = 'none';
                    document.getElementById('withdrawalForm').style.display = 'block';
                    document.getElementById('pinError').style.display = 'none';
                } else {
                    pinError.textContent = data.error || 'Invalid PIN';
                    pinError.style.display = 'block';
                    document.getElementById('withdrawalPin').value = '';
                }
            })
            .catch(error => {
                console.error('PIN verification error:', error);
                pinError.textContent = 'Failed to verify PIN. Please try again.';
                pinError.style.display = 'block';
            });
        }

        // Withdrawal Modal Functions - Google Material Design Style
        function showWithdrawalModal(title, message, type = 'info') {
            const modal = document.createElement('div');
            modal.id = 'withdrawalModal';
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.4);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 10000;
                font-family: 'Roboto', 'Segoe UI', Arial, sans-serif;
            `;
            
            const modalContent = document.createElement('div');
            modalContent.style.cssText = `
                background: #ffffff;
                padding: 32px;
                border-radius: 24px;
                max-width: 400px;
                width: 90%;
                text-align: center;
                box-shadow: 0 24px 38px 3px rgba(0,0,0,0.14), 0 9px 46px 8px rgba(0,0,0,0.12);
                animation: modalSlideIn 0.3s ease-out;
            `;
            
            let icon = '';
            
            if (type === 'success') {
                icon = '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#34A853"/><path d="M8 12L11 15L16 9" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            } else if (type === 'error') {
                icon = '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#EA4335"/><path d="M15 9L9 15M9 9L15 15" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            } else if (type === 'loading') {
                icon = '<svg class="loading-spinner" width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" stroke="#1a73e8" stroke-width="2" stroke-linecap="round" stroke-dasharray="31.4 31.4"><animateTransform attributeName="transform" type="rotate" from="0 12 12" to="360 12 12" dur="1s" repeatCount="indefinite"/></circle></svg>';
            } else {
                icon = '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#1a73e8"/><path d="M12 16V12M12 8H12.01" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            }
            
            modalContent.innerHTML = `
                <div style="margin-bottom: 20px;">${icon}</div>
                <h2 style="margin: 0 0 12px 0; font-size: 22px; font-weight: 400; color: #202124; line-height: 28px;">${title}</h2>
                <p style="margin: 0; font-size: 14px; color: #5f6368; line-height: 20px;">${message}</p>
                ${type !== 'loading' ? `
                    <div style="display: flex; justify-content: flex-end; margin-top: 24px; padding-top: 24px; border-top: none;">
                        <button onclick="closeWithdrawalModal()" style="padding: 10px 24px; background: #FF6B35; color: white; border: none; border-radius: 25px; cursor: pointer; font-size: 14px; font-weight: 500; letter-spacing: 0.25px; text-transform: uppercase; transition: background 0.2s;">Close</button>
                    </div>
                ` : ''}
            `;
            
            // Add animation keyframes
            const style = document.createElement('style');
            style.textContent = `
                @keyframes modalSlideIn {
                    from {
                        opacity: 0;
                        transform: translateY(-20px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
                .loading-spinner {
                    animation: spin 1s linear infinite;
                }
                @keyframes spin {
                    from { transform: rotate(0deg); }
                    to { transform: rotate(360deg); }
                }
            `;
            document.head.appendChild(style);
            
            modal.appendChild(modalContent);
            document.body.appendChild(modal);
        }

        function closeWithdrawalModal() {
            const modal = document.getElementById('withdrawalModal');
            if (modal) {
                modal.style.opacity = '0';
                modal.style.transition = 'opacity 0.2s ease-out';
                setTimeout(() => modal.remove(), 200);
            }
        }

        function updateWithdrawalModal(title, message, type = 'info') {
            const modal = document.getElementById('withdrawalModal');
            if (modal) {
                const modalContent = modal.querySelector('div');
                
                let icon = '';
                let iconColor = '';
                let headerColor = '';
                
                if (type === 'success') {
                    icon = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#34A853"/><path d="M8 12L11 15L16 9" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                    iconColor = '#34A853';
                    headerColor = '#202124';
                } else if (type === 'error') {
                    icon = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#EA4335"/><path d="M15 9L9 15M9 9L15 15" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                    iconColor = '#EA4335';
                    headerColor = '#202124';
                } else if (type === 'loading') {
                    icon = '<svg class="loading-spinner" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" stroke="#1a73e8" stroke-width="2" stroke-linecap="round" stroke-dasharray="31.4 31.4"><animateTransform attributeName="transform" type="rotate" from="0 12 12" to="360 12 12" dur="1s" repeatCount="indefinite"/></circle></svg>';
                    iconColor = '#1a73e8';
                    headerColor = '#202124';
                } else {
                    icon = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#1a73e8"/><path d="M12 16V12M12 8H12.01" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                    iconColor = '#1a73e8';
                    headerColor = '#202124';
                }
                
                modalContent.innerHTML = `
                    <div style="display: flex; align-items: flex-start; margin-bottom: 16px;">
                        <div style="margin-right: 16px; flex-shrink: 0;">${icon}</div>
                        <div style="flex: 1;">
                            <h2 style="margin: 0 0 8px 0; font-size: 20px; font-weight: 500; color: ${headerColor}; line-height: 28px;">${title}</h2>
                            <p style="margin: 0; font-size: 14px; color: #5f6368; line-height: 20px;">${message}</p>
                        </div>
                    </div>
                    ${type !== 'loading' ? `
                        <div style="display: flex; justify-content: flex-end; margin-top: 16px; padding-top: 16px; border-top: 1px solid #e0e0e0;">
                            <button onclick="closeWithdrawalModal()" style="padding: 8px 16px; background: #1a73e8; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: 500; letter-spacing: 0.25px; text-transform: uppercase; transition: background 0.2s;">Close</button>
                        </div>
                    ` : ''}
                `;
            }
        }

        // Check withdrawal status function (with safe interval termination)
        function checkWithdrawalStatus(withdrawalId) {
            let attempts = 0;
            // Poll B2B withdrawals for up to 10 minutes.
            const maxAttempts = 30;
            const pollInterval = 20000;

            console.log('Starting B2B withdrawal status check for:', withdrawalId);
            
            updateWithdrawalModal('Processing Withdrawal', 'Your withdrawal request is being processed by Safaricom M-Pesa.<br><br><small>Checking transaction status...</small>', 'loading');
            
            const checkInterval = setInterval(() => {
                attempts++;
                console.log(`Withdrawal status check attempt ${attempts}/${maxAttempts}`);
                
                if (attempts > maxAttempts) {
                    clearInterval(checkInterval);
                    console.log('Withdrawal status check timed out');
                    updateWithdrawalModal('Awaiting Safaricom Confirmation', 'Your withdrawal has been submitted to M-Pesa.<br><br>Safaricom is processing it. Please check the <strong>Recent Withdrawals</strong> table below in a few minutes — it will update automatically when confirmed.', 'info');
                    return;
                }
                
                const formData = new FormData();
                formData.append('withdrawal_id', withdrawalId);
                formData.append('attempt', attempts);
                
                // Update modal message to show query status
                const queryNote = attempts >= 5 ? '<br><small style="color:#888">Querying Safaricom for status...</small>' : '';
                
                fetch('../schools/api/check_b2b_status.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.found) {
                        if (data.status === 'success') {
                            clearInterval(checkInterval);
                            console.log('Withdrawal successful:', data);
                            updateWithdrawalModal('Withdrawal Successful!', 'Your disbursement has been processed successfully.<br><br><strong>M-Pesa Receipt:</strong> ' + (data.mpesa_receipt || 'Confirmed') + '<br><strong>Amount:</strong> KES ' + Number(data.amount).toLocaleString(), 'success');
                            setTimeout(() => {
                                window.location.reload();
                            }, 3000);
                        } else if (data.status === 'failed') {
                            clearInterval(checkInterval);
                            console.error('Withdrawal failed:', data);
                            updateWithdrawalModal('Withdrawal Failed', data.error_message || 'Transaction could not be completed.', 'error');
                        } else if (data.status === 'pending') {
                            // Show whether a Safaricom status query was sent
                            if (data.query_sent) {
                                const qMsg = data.query_message ? '<br><small style="color:#34A853">✓ ' + data.query_message + '</small>' : '<br><small style="color:#34A853">✓ Transaction status query sent to Safaricom.</small>';
                                updateWithdrawalModal('Processing Withdrawal', 'Your withdrawal request is being processed by Safaricom M-Pesa.<br><br><small>Attempt ' + attempts + '/' + maxAttempts + ' — checking status...' + qMsg + '</small>', 'loading');
                            }
                        }
                    } else if (data.status === 'not_found') {
                        clearInterval(checkInterval);
                        updateWithdrawalModal('Withdrawal Not Found', data.message || 'The withdrawal record was not found. It may have expired. Please check your Recent Withdrawals table.', 'info');
                    }
                })
                .catch(error => {
                    console.error('Error checking withdrawal status:', error);
                });
            }, pollInterval);
        }

        // Withdrawal Form Handler
        document.getElementById('withdrawalRequestForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const form = this;
            const submitBtn = form.querySelector('button[type="submit"]');
            const amountInput = document.getElementById('amount');
            const amount = parseFloat(amountInput.value);
            const maxAvailable = parseFloat(amountInput.getAttribute('max') || '0');
            
            if (isNaN(amount) || amount < 10) {
                showWithdrawalModal('Invalid Amount', 'Minimum withdrawal amount is KES 10.', 'error');
                return;
            }

            if (maxAvailable > 0 && amount > maxAvailable) {
                showWithdrawalModal('Insufficient Balance', 'Requested amount (KES ' + amount.toLocaleString() + ') exceeds your available balance of KES ' + maxAvailable.toLocaleString() + '.', 'error');
                return;
            }

            const mode = document.querySelector('input[name="destination_mode"]:checked')?.value || 'custom';
            if (mode === 'saved') {
                const savedId = document.getElementById('payout_account_id').value;
                if (!savedId) {
                    showWithdrawalModal('Configuration Required', 'No saved payout destination found. Please select "Send to another destination" or configure your account in Settings.', 'error');
                    return;
                }
            } else {
                document.getElementById('payout_account_id').value = '';
                const destinationType = document.getElementById('destination_type').value;
                const destinationAccount = document.getElementById('destination_account').value.trim();

                if (destinationType === 'bank') {
                    const bankId = document.getElementById('bank_id').value;
                    if (!bankId) {
                        showWithdrawalModal('Bank Selection Required', 'Please select your commercial bank from the dropdown list.', 'error');
                        return;
                    }
                    if (!destinationAccount) {
                        showWithdrawalModal('Account Number Required', 'Please enter your school bank account number.', 'error');
                        return;
                    }
                } else {
                    if (!destinationAccount) {
                        showWithdrawalModal('Destination Required', 'Please enter the recipient Paybill or Till number.', 'error');
                        return;
                    }
                }
            }
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="material-symbols-outlined" style="animation: spin 1s linear infinite;">refresh</span> Processing...';
            showWithdrawalModal('Initiating Withdrawal', 'Please wait while we dispatch your M-Pesa B2B disbursement request...', 'loading');
            
            const formData = new FormData(form);
            
            fetch('../schools/payments/b2b/b2b_process.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('=== B2B Server Response ===', data);
                if (data.success) {
                    updateWithdrawalModal('Withdrawal Initiated', data.message + '<br><br><small>Reference: ' + data.reference_number + '</small>', 'info');
                    if (data.withdrawal_id) {
                        checkWithdrawalStatus(data.withdrawal_id);
                    }
                    form.reset();
                } else {
                    updateWithdrawalModal('Withdrawal Failed', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('=== B2B Network Error ===', error);
                updateWithdrawalModal('Network Error', 'Failed to connect to withdrawal server: ' + error.message + '. Please check your connection and try again.', 'error');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span class="material-symbols-outlined">send</span> Withdraw Money';
            });
        });

        function toggleDestinationMode(mode) {
            const customSec = document.getElementById('customDestinationSection');
            if (customSec) {
                customSec.style.display = (mode === 'custom') ? 'block' : 'none';
            }
            if (mode === 'saved') {
                document.getElementById('payout_account_id').value = '<?php echo !empty($saved_payout_account) ? $saved_payout_account['id'] : ''; ?>';
            } else {
                document.getElementById('payout_account_id').value = '';
            }
        }

        function onAccountBankChange(selectEl) {
            const selected = selectEl.options[selectEl.selectedIndex];
            const paybill = selected.getAttribute('data-paybill') || '';
            const hint = selected.getAttribute('data-hint') || '';
            const bankPaybillHint = document.getElementById('bankPaybillHint');
            const destinationHint = document.getElementById('destination_hint');

            if (paybill) {
                bankPaybillHint.innerHTML = 'M-Pesa B2B Paybill: <span class="badge bg-success" style="font-size: 11px;">' + paybill + '</span>';
            } else {
                bankPaybillHint.textContent = '';
            }

            if (hint) {
                destinationHint.textContent = hint;
            } else {
                destinationHint.textContent = 'Credited automatically by the bank via M-Pesa B2B';
            }
        }

        function updateDestinationFields() {
            const type = document.getElementById('destination_type').value;
            const bankWrapper = document.getElementById('bankSelectWrapper');
            const nameLabel = document.getElementById('destination_name_label');
            const accountLabel = document.getElementById('destination_account_label');
            const extraLabel = document.getElementById('destination_extra_label');
            const nameInput = document.getElementById('destination_name');
            const accountInput = document.getElementById('destination_account');
            const extraInput = document.getElementById('destination_extra');
            const destinationHint = document.getElementById('destination_hint');
            const schoolName = <?php echo json_encode($school_name ?? ''); ?>;

            if (type === 'bank') {
                if (bankWrapper) bankWrapper.style.display = 'block';
                nameLabel.textContent = 'Account Title / School Registered Name';
                accountLabel.textContent = 'Bank Account Number';
                extraLabel.textContent = 'Branch Name (Optional)';
                nameInput.placeholder = 'e.g. ' + schoolName;
                accountInput.placeholder = 'Enter bank account number';
                extraInput.placeholder = 'e.g. Branch name';
                destinationHint.textContent = 'Credited automatically by the bank via M-Pesa B2B';
                accountInput.value = '';
                nameInput.value = schoolName;
            } else if (type === 'paybill') {
                if (bankWrapper) bankWrapper.style.display = 'none';
                nameLabel.textContent = 'Registered Business Name';
                accountLabel.textContent = 'School Paybill Number';
                extraLabel.textContent = 'Account Reference (e.g. FEES or School Code)';
                nameInput.placeholder = 'Business name on Paybill';
                accountInput.placeholder = 'e.g. 522123';
                extraInput.placeholder = 'e.g. FEES';
                destinationHint.textContent = 'PartyB for B2B Paybill transfer';
                accountInput.value = '';
                nameInput.value = schoolName;
            } else if (type === 'till') {
                if (bankWrapper) bankWrapper.style.display = 'none';
                nameLabel.textContent = 'Store / Merchant Name';
                accountLabel.textContent = 'Buy Goods Till Number';
                extraLabel.textContent = 'Extra Details (Optional)';
                nameInput.placeholder = 'Store name on Till';
                accountInput.placeholder = 'e.g. 123456';
                extraInput.placeholder = 'Optional note';
                destinationHint.textContent = 'PartyB for B2B Buy Goods transfer';
                accountInput.value = '';
                nameInput.value = schoolName;
            }
        }

        // Initialize destination fields on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateDestinationFields();
        });
    </script>
    <script src="../assets/js/notifications.js"></script>
</body>
</html>
