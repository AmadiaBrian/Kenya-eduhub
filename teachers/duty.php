<?php
// Teacher Duty View - Weekly Management System
// Authentication is handled by index.php router
$teacher_id = $_SESSION['teacher_id'];
$teacher_name = $_SESSION['teacher_name'] ?? 'Teacher';
$school_id = $_SESSION['school_id'];

// Get teacher details
try {
    $stmt = $pdo->prepare("SELECT t.*, s.school_name FROM teachers t JOIN schools s ON t.school_id = s.id WHERE t.id = ?");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Failed to fetch teacher details: " . $e->getMessage());
    $teacher = null;
}

// Handle leaveout chit creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_leaveout'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO leaveout_chits (school_id, teacher_id, student_id, reason, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $school_id,
            $teacher_id,
            $_POST['student_id'],
            $_POST['reason'],
            $teacher_id
        ]);
        $success = "Leaveout chit created successfully!";
    } catch (PDOException $e) {
        $error = "Failed to create leaveout chit.";
    }
}

// Handle incident reporting
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_incident'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO incident_reports (school_id, teacher_id, incident_type, description, severity, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $school_id,
            $teacher_id,
            $_POST['incident_type'],
            $_POST['description'],
            $_POST['severity'],
            $teacher_id
        ]);
        $success = "Incident reported successfully!";
    } catch (PDOException $e) {
        $error = "Failed to report incident.";
    }
}

// Handle cleanliness check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_cleanliness'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO cleanliness_checks (school_id, teacher_id, area, status, notes, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $school_id,
            $teacher_id,
            $_POST['area'],
            $_POST['status'],
            $_POST['notes'],
            $teacher_id
        ]);
        $success = "Cleanliness check recorded!";
    } catch (PDOException $e) {
        $error = "Failed to record cleanliness check.";
    }
}

// Get teacher's current weekly duty
try {
    $current_date = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT da.* 
        FROM duty_assignments da 
        WHERE da.teacher_id = ? AND da.school_id = ? 
        AND da.week_start <= ? AND da.week_end >= ?
        AND da.duty_type = 'weekly'
    ");
    $stmt->execute([$teacher_id, $school_id, $current_date, $current_date]);
    $current_duty = $stmt->fetch();
} catch (PDOException $e) {
    $current_duty = null;
}

// Get all students for leaveout chit dropdown
try {
    $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM students WHERE school_id = ? AND status = 'active' ORDER BY first_name, last_name");
    $stmt->execute([$school_id]);
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    $students = [];
}

// Get recent leaveout chits
try {
    $stmt = $pdo->prepare("
        SELECT lc.*, s.first_name, s.last_name 
        FROM leaveout_chits lc 
        JOIN students s ON lc.student_id = s.id 
        WHERE lc.school_id = ? AND lc.teacher_id = ?
        ORDER BY lc.created_at DESC LIMIT 10
    ");
    $stmt->execute([$school_id, $teacher_id]);
    $leaveout_chits = $stmt->fetchAll();
} catch (PDOException $e) {
    $leaveout_chits = [];
}

// Get recent incident reports
try {
    $stmt = $pdo->prepare("
        SELECT * FROM incident_reports 
        WHERE school_id = ? AND teacher_id = ?
        ORDER BY created_at DESC LIMIT 10
    ");
    $stmt->execute([$school_id, $teacher_id]);
    $incidents = $stmt->fetchAll();
} catch (PDOException $e) {
    $incidents = [];
}

// Get recent cleanliness checks
try {
    $stmt = $pdo->prepare("
        SELECT * FROM cleanliness_checks 
        WHERE school_id = ? AND teacher_id = ?
        ORDER BY created_at DESC LIMIT 10
    ");
    $stmt->execute([$school_id, $teacher_id]);
    $cleanliness_checks = $stmt->fetchAll();
} catch (PDOException $e) {
    $cleanliness_checks = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>My Duties - <?php echo htmlspecialchars($teacher_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <link rel="stylesheet" href="../assets/css/notifications.css">
    <style>
        :root {
            --primary-color: #FF6B35;
            --secondary-color: #5f6368;
            --bg-color: #F0F4F9;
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
            background: #F0F4F9;
            font-family: 'Google Sans', 'Roboto', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 14px;
            color: #202124;
        }
        
        .page-title {
            font-size: 22px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 24px;
            text-align: center;
        }
        
        .card {
            background: #F0F4F9;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 24px;
            margin-bottom: 24px;
        }
        
        .card-title {
            font-size: 18px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 16px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 256px;
            margin-top: 64px;
            padding: 24px;
            padding-bottom: 80px;
            transition: margin-left 0.3s ease;
        }
        
        .main-content.expanded {
            margin-left: 0;
        }
        
        .sidebar.collapsed {
            transform: translateX(-256px);
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 24px;
            color: #202124;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.2s;
            border-bottom: 1px solid #f1f3f4;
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
        
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--header-height);
            padding: 24px;
            padding-bottom: 80px;
            transition: margin-left 0.3s ease;
        }
        
        .main-content.expanded {
            margin-left: 0;
        }
        
        .card h4 {
            font-size: 18px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .card h5 {
            font-size: 16px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 12px;
        }
        
        .card-text {
            color: #5f6368;
            margin-bottom: 8px;
        }
        
        .btn-primary {
            background: var(--primary-color);
            border: none;
            padding: 10px 24px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background: #e55a2b;
        }
        
        .btn-success {
            background: #28a745;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 500;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .badge {
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 12px;
        }
        
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        
        .duty-card {
            border-left: 4px solid var(--primary-color);
            background: #F0F4F9;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: box-shadow 0.2s;
        }
        
        .duty-card:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        .duty-card.completed {
            border-left-color: #28a745;
            opacity: 0.7;
        }

        .duty-status-card {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            border-left: 4px solid #FF6B35;
        }

        .duty-status-card--active { border-left-color: #188038; }
        .duty-status-icon {
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #fce8dc;
            color: #c65314;
        }
        .duty-status-card--active .duty-status-icon { background: #e6f4ea; color: #188038; }
        .duty-status-icon .material-symbols-outlined { font-size: 23px; color: inherit; }
        .duty-status-copy { min-width: 0; flex: 1; }
        .duty-status-copy h4 { margin: 0 0 7px; text-align: left; }
        .duty-status-copy p { margin-bottom: 6px; overflow-wrap: anywhere; }
        
        .alert-info {
            background: #e8f0fe;
            border: 1px solid #d2e3fc;
            color: #1967d2;
            padding: 16px;
            border-radius: 8px;
        }
        
        .bg-light {
            background: #F0F4F9;
            border: 1px solid #e8eaed;
        }
        
        .text-center h3 {
            font-size: 32px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 8px;
        }
        
        .text-center p {
            font-size: 14px;
            color: #5f6368;
            margin-bottom: 0;
        }
        
        .footer {
            background: transparent;
            color: white;
            padding: 2rem;
            text-align: center;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 40px;
        }
        
        .chit-preview {
            display: none;
            border: 2px solid #000;
            padding: 15px;
            margin: 20px auto;
            background: white;
            font-family: 'Courier New', monospace;
            width: 300px;
            font-size: 12px;
        }
        
        .chit-preview.show {
            display: block;
        }
        
        .chit-header {
            text-align: center;
            border-bottom: 2px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        
        .chit-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .chit-header h4 {
            margin: 5px 0 0;
            font-size: 14px;
            color: #FF6B35;
            font-weight: bold;
        }
        
        .chit-body {
            margin: 15px 0;
        }
        
        .chit-row {
            display: flex;
            margin-bottom: 10px;
            font-size: 11px;
        }
        
        .chit-label {
            width: 80px;
            font-weight: bold;
        }
        
        .chit-value {
            flex: 1;
            border-bottom: 1px dotted #000;
        }
        
        .chit-footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px dashed #000;
            font-size: 10px;
        }
        
        .chit-signature {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
        }
        
        .signature-line {
            width: 100px;
            border-top: 1px solid #000;
            text-align: center;
            font-size: 9px;
        }
        
        .printer-select {
            margin-bottom: 15px;
            padding: 10px;
            background: #F0F4F9;
            border-radius: 4px;
        }
        
        .printer-select label {
            margin-right: 15px;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            body.teacher-duty-page {
                overflow-x: hidden;
            }

            #mainContent {
                width: 100%;
                margin-left: 0;
                margin-top: calc(var(--header-height, 64px) + 8px);
                padding: 18px 12px 24px;
            }

            .page-title {
                margin-bottom: 16px;
                font-size: 20px;
                text-align: left;
            }

            .card {
                padding: 16px 13px;
                margin-bottom: 14px;
                border-radius: 12px;
            }

            .card h4 {
                margin-bottom: 14px;
                font-size: 17px;
                line-height: 1.4;
                text-align: left;
            }

            .card h5 {
                font-size: 15px;
                line-height: 1.4;
            }

            .duty-status-card {
                display: grid;
                grid-template-columns: 38px minmax(0, 1fr);
                align-items: start;
                gap: 11px;
                padding: 14px 12px;
                background: #F0F4F9 !important;
                border: 1px solid #dadce0;
                border-left: 4px solid #FF6B35;
                border-radius: 12px;
            }

            .duty-status-card--active { border-left-color: #188038; }
            .duty-status-icon { width: 38px; height: 38px; }
            .duty-status-icon .material-symbols-outlined { font-size: 21px; }
            .duty-status-copy h4 { margin: 1px 0 5px; font-size: 16px; }
            .duty-status-copy p { margin: 0 0 5px; font-size: 13px; line-height: 1.45; }
            .duty-status-copy p:last-child { margin-bottom: 0; }

            .card .row {
                --bs-gutter-x: .75rem;
            }

            .card .row > [class*="col-"] {
                min-width: 0;
            }

            .card .form-control,
            .card .form-select {
                width: 100%;
                min-height: 44px;
                font-size: 16px;
            }

            .card .btn {
                min-height: 44px;
                padding: 10px 14px;
                white-space: normal;
                line-height: 1.3;
            }

            .card .d-flex,
            .card [style*="display: flex"] {
                flex-wrap: wrap;
            }

            .card [style*="justify-content: space-between"] {
                gap: 8px;
            }

            .card .bg-light {
                overflow-wrap: anywhere;
            }

            .chit-preview {
                width: min(100%, 300px);
                max-width: 100%;
                overflow-wrap: anywhere;
            }

            body.teacher-duty-page > .kenya-eduhub-footer-unique-2026 {
                position: static !important;
                margin: 16px 0 0 !important;
                padding: 16px 12px !important;
                font-size: 12px !important;
            }
        }

        @media (max-width: 420px) {
            #mainContent {
                padding-right: 10px;
                padding-left: 10px;
            }

            .card {
                padding-right: 11px;
                padding-left: 11px;
            }

            .card .badge {
                white-space: normal;
            }
        }
        
        @media print {
            body, html {
                margin: 0;
                padding: 0;
                background: white;
            }
            header, aside, footer, main {
                display: none !important;
            }
            .chit-preview {
                display: block !important;
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                background: white;
                box-sizing: border-box;
                font-family: 'Courier New', monospace;
            }
            .chit-preview .no-print {
                display: none !important;
            }
            .printer-select {
                display: none !important;
            }
            
            /* Thermal Printer Style */
            .chit-preview.thermal {
                max-width: 300px;
                margin: 0 auto;
                padding: 10px;
                border: none;
                font-size: 12px;
            }
            .chit-preview.thermal .chit-header {
                margin-bottom: 15px;
                text-align: center;
                border-bottom: 2px dashed #000;
                padding-bottom: 10px;
            }
            .chit-preview.thermal .chit-header h3 {
                font-size: 16px;
                margin: 0;
                font-weight: bold;
                text-transform: uppercase;
            }
            .chit-preview.thermal .chit-header h4 {
                font-size: 14px;
                margin: 5px 0 0;
                color: #FF6B35;
                font-weight: bold;
            }
            .chit-preview.thermal .chit-row {
                margin-bottom: 10px;
                font-size: 11px;
            }
            .chit-preview.thermal .chit-label {
                width: 80px;
                font-size: 11px;
                font-weight: bold;
            }
            .chit-preview.thermal .chit-value {
                font-size: 11px;
                border-bottom: 1px dotted #000;
            }
            .chit-preview.thermal .chit-footer {
                font-size: 10px;
                text-align: center;
                margin-top: 20px;
                padding-top: 10px;
                border-top: 1px dashed #000;
            }
            .chit-preview.thermal .chit-signature {
                margin-top: 25px;
            }
            .chit-preview.thermal .signature-line {
                width: 100px;
                border-top: 1px solid #000;
                text-align: center;
                font-size: 9px;
            }
            .chit-preview.thermal @page {
                size: 80mm auto;
                margin: 0;
            }
            
            /* A4 Printer Style */
            .chit-preview.a4 {
                max-width: 600px;
                margin: 0 auto;
                padding: 40px;
                border: 3px solid #000;
                font-size: 16px;
            }
            .chit-preview.a4 .chit-header {
                margin-bottom: 30px;
                text-align: center;
                border-bottom: 3px solid #000;
                padding-bottom: 20px;
            }
            .chit-preview.a4 .chit-header h3 {
                font-size: 32px;
                margin: 0;
                font-weight: bold;
                text-transform: uppercase;
            }
            .chit-preview.a4 .chit-header h4 {
                font-size: 24px;
                margin: 10px 0 0;
                color: #FF6B35;
                font-weight: bold;
            }
            .chit-preview.a4 .chit-row {
                margin-bottom: 20px;
                font-size: 16px;
            }
            .chit-preview.a4 .chit-label {
                width: 150px;
                font-size: 16px;
                font-weight: bold;
            }
            .chit-preview.a4 .chit-value {
                font-size: 16px;
                border-bottom: 2px solid #000;
            }
            .chit-preview.a4 .chit-footer {
                font-size: 14px;
                text-align: center;
                margin-top: 30px;
                padding-top: 20px;
                border-top: 2px solid #000;
            }
            .chit-preview.a4 .chit-signature {
                margin-top: 60px;
            }
            .chit-preview.a4 .signature-line {
                width: 200px;
                border-top: 2px solid #000;
                text-align: center;
                font-size: 12px;
            }
            .chit-preview.a4 @page {
                size: A4;
                margin: 20mm;
            }
        }
    </style>
</head>
<body class="teacher-duty-page">
    <?php require_once 'includes/header.php'; ?>
    <?php $active_page = 'duty'; require_once 'includes/sidebar.php'; ?>
    
    <main class="main-content" id="mainContent">
        <?php if ($current_duty): ?>
            <div class="card duty-status-card duty-status-card--active">
                <div class="duty-status-icon"><span class="material-symbols-outlined" aria-hidden="true">verified_user</span></div>
                <div class="duty-status-copy">
                    <h4>You are on duty this week</h4>
                    <p><strong>Week:</strong> <?php echo date('F j, Y', strtotime($current_duty['week_start'])); ?> - <?php echo date('F j, Y', strtotime($current_duty['week_end'])); ?></p>
                    <p class="text-muted">Manage school matters, assist sick students, report incidents, and check cleanliness.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card duty-status-card">
                <div class="duty-status-icon"><span class="material-symbols-outlined" aria-hidden="true">event_available</span></div>
                <div class="duty-status-copy">
                    <h4>Not on duty this week</h4>
                    <p class="text-muted">You do not have a duty assignment for this week. Check back for upcoming assignments.</p>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($current_duty): ?>
            <div class="card">
                <h4 class="mb-4">Duty Management Tools</h4>
                
                <!-- Leaveout Chit Section -->
                <div class="mb-4">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <h5 class="mb-0"><span class="material-symbols-outlined me-2">medical_services</span>Create Leaveout Chit (Sick Student)</h5>
                    </div>
                    
                    <form method="POST" id="chitForm">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Select Student</label>
                                <div style="border: 2px solid #e8eaed; border-radius: 8px; background: white; padding: 16px;">
                                    <div style="max-height: 200px; overflow-y: auto;">
                                        <?php foreach ($students as $student): ?>
                                            <div class="form-check mb-2" style="padding: 8px; border-bottom: 1px solid #f1f3f4;">
                                                <input class="form-check-input" type="radio" name="student_id" value="<?php echo $student['id']; ?>" id="student_<?php echo $student['id']; ?>" style="width: 18px; height: 18px;" required>
                                                <label class="form-check-label" for="student_<?php echo $student['id']; ?>" style="font-size: 14px; font-weight: 500; color: #202124;">
                                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label class="form-label">Reason for Leaveout</label>
                                <input type="text" class="form-control" name="reason" placeholder="e.g., Sick, Medical appointment" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" name="create_leaveout" class="btn btn-primary w-100">
                                    <span class="material-symbols-outlined me-2">add</span>Create Chit
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Incident Reporting Section -->
                <div class="mb-4">
                    <h5 class="mb-3"><span class="material-symbols-outlined me-2">warning</span>Report Incident to Administration</h5>
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Incident Type</label>
                                <select class="form-select" name="incident_type" required>
                                    <option value="">Select type</option>
                                    <option value="disciplinary">Disciplinary</option>
                                    <option value="medical">Medical Emergency</option>
                                    <option value="security">Security Issue</option>
                                    <option value="damage">Property Damage</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Severity</label>
                                <select class="form-select" name="severity" required>
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Description</label>
                                <input type="text" class="form-control" name="description" placeholder="Describe the incident" required>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" name="report_incident" class="btn btn-danger w-100">
                                    <span class="material-symbols-outlined me-2">send</span>Report
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Cleanliness Check Section -->
                <div class="mb-4">
                    <h5 class="mb-3"><span class="material-symbols-outlined me-2">cleaning_services</span>Record Cleanliness Check</h5>
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Area</label>
                                <select class="form-select" name="area" required>
                                    <option value="">Select area</option>
                                    <option value="classrooms">Classrooms</option>
                                    <option value="corridors">Corridors</option>
                                    <option value="cafeteria">Cafeteria</option>
                                    <option value="playground">Playground</option>
                                    <option value="toilets">Toilets</option>
                                    <option value="library">Library</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" required>
                                    <option value="excellent">Excellent</option>
                                    <option value="good">Good</option>
                                    <option value="fair">Fair</option>
                                    <option value="poor">Poor</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Notes</label>
                                <input type="text" class="form-control" name="notes" placeholder="Any observations">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" name="record_cleanliness" class="btn btn-success w-100">
                                    <span class="material-symbols-outlined me-2">check</span>Record
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="row">
                <div class="col-md-4">
                    <div class="card">
                        <h5 class="mb-3"><span class="material-symbols-outlined me-2">medical_services</span>Recent Leaveout Chits</h5>
                        <div class="mb-3">
                            <label class="form-label small">Printer Type:</label>
                            <select id="printerType" class="form-select form-select-sm">
                                <option value="thermal">Thermal Receipt (80mm)</option>
                                <option value="a4">A4/Letter</option>
                            </select>
                        </div>
                        <?php if (empty($leaveout_chits)): ?>
                            <p class="text-muted small">No leaveout chits created</p>
                        <?php else: ?>
                            <?php foreach ($leaveout_chits as $chit): ?>
                                <div class="mb-2 p-2 bg-light rounded small">
                                    <strong><?php echo htmlspecialchars($chit['first_name'] . ' ' . $chit['last_name']); ?></strong>
                                    <br>
                                    <?php echo htmlspecialchars($chit['reason']); ?>
                                    <br>
                                    <small class="text-muted"><?php echo date('M j, g:i A', strtotime($chit['created_at'])); ?></small>
                                    <br>
                                    <button type="button" 
                                            data-student="<?php echo htmlspecialchars($chit['first_name'] . ' ' . $chit['last_name']); ?>"
                                            data-reason="<?php echo htmlspecialchars($chit['reason']); ?>"
                                            data-date="<?php echo date('F j, Y', strtotime($chit['created_at'])); ?>"
                                            data-teacher="<?php echo htmlspecialchars($teacher_name); ?>"
                                            data-school="<?php echo htmlspecialchars($teacher['school_name'] ?? 'School'); ?>"
                                            onclick="printExistingChit(this)" 
                                            class="btn btn-sm btn-primary mt-1">
                                        <span class="material-symbols-outlined">print</span> Print
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <h5 class="mb-3"><span class="material-symbols-outlined me-2">warning</span>Recent Incidents</h5>
                        <?php if (empty($incidents)): ?>
                            <p class="text-muted small">No incidents reported</p>
                        <?php else: ?>
                            <?php foreach ($incidents as $incident): ?>
                                <div class="mb-2 p-2 bg-light rounded small">
                                    <strong><?php echo ucfirst(htmlspecialchars($incident['incident_type'])); ?></strong>
                                    <br>
                                    <?php echo htmlspecialchars($incident['description']); ?>
                                    <br>
                                    <span class="badge badge-<?php echo $incident['severity'] === 'critical' ? 'danger' : ($incident['severity'] === 'high' ? 'warning' : 'info'); ?>">
                                        <?php echo ucfirst(htmlspecialchars($incident['severity'])); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <h5 class="mb-3"><span class="material-symbols-outlined me-2">cleaning_services</span>Cleanliness Checks</h5>
                        <?php if (empty($cleanliness_checks)): ?>
                            <p class="text-muted small">No checks recorded</p>
                        <?php else: ?>
                            <?php foreach ($cleanliness_checks as $check): ?>
                                <div class="mb-2 p-2 bg-light rounded small">
                                    <strong><?php echo ucfirst(htmlspecialchars($check['area'])); ?></strong>
                                    <br>
                                    <span class="badge badge-<?php echo $check['status'] === 'excellent' ? 'success' : ($check['status'] === 'poor' ? 'danger' : 'info'); ?>">
                                        <?php echo ucfirst(htmlspecialchars($check['status'])); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
            if (window.innerWidth <= 768) {
                // Mobile: toggle the 'show' class
                sidebar.classList.toggle('show');
            } else {
                // Desktop: toggle the 'collapsed' and 'expanded' classes
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
            }
        }
        
        function printExistingChit(button) {
            const printerType = document.getElementById('printerType').value;
            const chitContent = `
                <html>
                <head>
                    <title>Leaveout Chit</title>
                    <style>
                        body {
                            font-family: 'Courier New', monospace;
                            font-size: 12px;
                            width: ${printerType === 'thermal' ? '300px' : '600px'};
                            margin: 0 auto;
                            padding: ${printerType === 'thermal' ? '10px' : '40px'};
                            background: white;
                        }
                        .chit-header {
                            text-align: center;
                            border-bottom: ${printerType === 'thermal' ? '2px dashed' : '3px solid'} #000;
                            padding-bottom: ${printerType === 'thermal' ? '10px' : '20px'};
                            margin-bottom: ${printerType === 'thermal' ? '15px' : '30px'};
                        }
                        .chit-header h3 {
                            margin: 0;
                            font-size: ${printerType === 'thermal' ? '16px' : '32px'};
                            font-weight: bold;
                            text-transform: uppercase;
                        }
                        .chit-header h4 {
                            margin: ${printerType === 'thermal' ? '5px' : '10px'} 0 0;
                            font-size: ${printerType === 'thermal' ? '14px' : '24px'};
                            color: #FF6B35;
                            font-weight: bold;
                        }
                        .chit-row {
                            display: flex;
                            margin-bottom: ${printerType === 'thermal' ? '10px' : '20px'};
                            font-size: ${printerType === 'thermal' ? '11px' : '16px'};
                        }
                        .chit-label {
                            width: ${printerType === 'thermal' ? '80px' : '150px'};
                            font-weight: bold;
                        }
                        .chit-value {
                            flex: 1;
                            border-bottom: ${printerType === 'thermal' ? '1px dotted' : '2px solid'} #000;
                        }
                        .chit-footer {
                            text-align: center;
                            margin-top: ${printerType === 'thermal' ? '20px' : '30px'};
                            padding-top: ${printerType === 'thermal' ? '10px' : '20px'};
                            border-top: ${printerType === 'thermal' ? '1px dashed' : '2px solid'} #000;
                            font-size: ${printerType === 'thermal' ? '10px' : '14px'};
                        }
                        .chit-signature {
                            display: flex;
                            justify-content: space-between;
                            margin-top: ${printerType === 'thermal' ? '25px' : '60px'};
                        }
                        .signature-line {
                            width: ${printerType === 'thermal' ? '100px' : '200px'};
                            border-top: ${printerType === 'thermal' ? '1px' : '2px'} solid #000;
                            text-align: center;
                            font-size: ${printerType === 'thermal' ? '9px' : '12px'};
                        }
                        @page {
                            size: ${printerType === 'thermal' ? '80mm auto' : 'A4'};
                            margin: ${printerType === 'thermal' ? '0' : '20mm'};
                        }
                    </style>
                </head>
                <body>
                    <div class="chit-header">
                        <h3>LEAVEOUT CHIT</h3>
                        <h4>${button.dataset.school}</h4>
                    </div>
                    <div class="chit-body">
                        <div class="chit-row">
                            <div class="chit-label">Date:</div>
                            <div class="chit-value">${button.dataset.date}</div>
                        </div>
                        <div class="chit-row">
                            <div class="chit-label">Student Name:</div>
                            <div class="chit-value">${button.dataset.student}</div>
                        </div>
                        <div class="chit-row">
                            <div class="chit-label">Reason:</div>
                            <div class="chit-value">${button.dataset.reason}</div>
                        </div>
                        <div class="chit-row">
                            <div class="chit-label">Teacher on Duty:</div>
                            <div class="chit-value">${button.dataset.teacher}</div>
                        </div>
                    </div>
                    <div class="chit-footer">
                        <p>This student is permitted to leave the school premises for the reason stated above.</p>
                    </div>
                    <div class="chit-signature">
                        <div class="signature-line">
                            <small>Teacher on Duty</small>
                        </div>
                        <div class="signature-line">
                            <small>Principal/Admin</small>
                        </div>
                    </div>
                </body>
                </html>
            `;
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(chitContent);
            printWindow.document.close();
            printWindow.print();
        }
    </script>
    <script src="../assets/js/notifications.js"></script>
    
    <!-- Footer -->
    <?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
