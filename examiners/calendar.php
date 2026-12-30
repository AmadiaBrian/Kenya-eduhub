<?php
// Academic Calendar View for Examiners (Read-Only for Exam Purposes)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load config if not already loaded
if (!isset($pdo)) {
    require_once __DIR__ . '/../config.php';
}

// Authentication check
if (!isset($_SESSION['examiner_id']) || !isset($_SESSION['examiner_token'])) {
    header('Location: login');
    exit;
}

$examiner_id = $_SESSION['examiner_id'];
$examiner_name = $_SESSION['examiner_name'] ?? 'Examiner';
$school_id = $_SESSION['examiner_school_id'];

// Get school name
try {
    $stmt = $pdo->prepare("SELECT school_name FROM schools WHERE id = ?");
    $stmt->execute([$school_id]);
    $school = $stmt->fetch();
    $school_name = $school['school_name'] ?? 'School';
} catch (PDOException $e) {
    error_log("Error fetching school name: " . $e->getMessage());
    $school_name = 'School';
}

// Get Terms
$terms = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM terms WHERE school_id = ? ORDER BY year DESC, term_number ASC");
    $stmt->execute([$school_id]);
    $terms = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch terms: " . $e->getMessage());
}

// Get Holidays
$holidays = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM holidays WHERE school_id = ? AND is_active = 1 ORDER BY start_date ASC");
    $stmt->execute([$school_id]);
    $holidays = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch holidays: " . $e->getMessage());
}

// Get School Events
$school_events = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM school_events WHERE school_id = ? AND is_active = 1 ORDER BY event_date ASC");
    $stmt->execute([$school_id]);
    $school_events = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch school events: " . $e->getMessage());
}

// Get Current Academic Status
$current_status = [
    'current_year' => date('Y'),
    'current_term' => null,
    'is_holiday' => false,
    'current_holiday' => null,
    'school_status' => 'unknown'
];

try {
    $today = date('Y-m-d');
    $current_year = date('Y');
    
    // Get current term based on actual date range from database (not is_active flag)
    $stmt = $pdo->prepare("SELECT * FROM terms WHERE school_id = ? AND start_date <= ? AND end_date >= ? ORDER BY year DESC, term_number ASC LIMIT 1");
    $stmt->execute([$school_id, $today, $today]);
    $current_status['current_term'] = $stmt->fetch();
    
    // Check if today is a holiday
    $stmt = $pdo->prepare("SELECT * FROM holidays WHERE school_id = ? AND start_date <= ? AND end_date >= ? AND is_active = 1");
    $stmt->execute([$school_id, $today, $today]);
    $current_status['current_holiday'] = $stmt->fetch();
    $current_status['is_holiday'] = (bool)$current_status['current_holiday'];
    
    // Determine school status - holidays override term status
    if ($current_status['is_holiday']) {
        $current_status['school_status'] = 'holiday';
    } elseif ($current_status['current_term']) {
        // School is in session if today falls within a term's date range and no holiday
        $current_status['school_status'] = 'in_session';
    } else {
        // No term active for today's date and no holiday
        $current_status['school_status'] = 'break';
    }
} catch (PDOException $e) {
    error_log("Failed to get current status: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Academic Calendar - <?php echo htmlspecialchars($examiner_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a73e8;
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
            background: var(--bg-color);
            font-family: 'Google Sans', 'Roboto', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 14px;
            color: #202124;
        }
        
        /* Main Content */

        
        .page-title {
            font-size: 22px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 24px;
        }
        
        /* Cards */
        .card {
            background: var(--card-bg);
            border: none;
            border-radius: 12px;
            box-shadow: none;
            margin-bottom: 20px;
        }
        
        .card-header {
            background: var(--card-bg);
            border-bottom: 1px solid rgba(0,0,0,0.04);
            padding: 16px 20px;
            font-weight: 500;
            color: var(--secondary-color);
            border-radius: 12px;
        }
        
        .card-body {
            padding: 20px;
            border-radius: 12px;
        }
        
        .card-title {
            font-size: 18px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 16px;
        }
        
        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 16px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-in-session {
            background: #e6f4ea;
            color: #137333;
        }
        
        .status-holiday {
            background: #fce8e6;
            color: #c5221f;
        }
        
        .status-break {
            background: #fef7e0;
            color: #f9ab00;
        }
        
        .status-closed {
            background: #f1f3f4;
            color: #5f6368;
        }
        
        .status-active {
            background: #e6f4ea;
            color: #137333;
        }
        
        .status-upcoming {
            background: #e8f0fe;
            color: #1967d2;
        }
        
        .status-completed {
            background: #f1f3f4;
            color: #5f6368;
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
        
        /* Responsive */
        @media (max-width: 768px) {



/* Grid layouts to single column */
            [style*="grid-template-columns"] {
                grid-template-columns: 1fr !important;
            }

            /* Table responsive */
            .table-responsive {
                overflow-x: auto;
            }

            /* Button sizing adjustments */
            .btn {
                padding: 8px 16px;
                font-size: 13px;
            }

            .btn-primary {
                width: 100%;
                margin-bottom: 8px;
            }
        }
    </style>
    <style>body { background: #F0F4F9 !important; }</style>
    <link rel="stylesheet" href="includes/shell.css">
    <style>
        body.examiner-calendar-page .main-content .card,
        body.examiner-calendar-page .main-content .card :not(button):not(.badge),
        body.examiner-calendar-page .main-content .table-responsive,
        body.examiner-calendar-page .main-content table,
        body.examiner-calendar-page .main-content tbody,
        body.examiner-calendar-page .main-content tr,
        body.examiner-calendar-page .main-content td,
        body.examiner-calendar-page .main-content input,
        body.examiner-calendar-page .main-content select,
        body.examiner-calendar-page .main-content textarea {
            background-color: #F0F4F9 !important;
        }
        body.examiner-calendar-page .main-content .card,
        body.examiner-calendar-page .main-content table,
        body.examiner-calendar-page .main-content th,
        body.examiner-calendar-page .main-content td,
        body.examiner-calendar-page .main-content input,
        body.examiner-calendar-page .main-content select,
        body.examiner-calendar-page .main-content textarea {
            border-color: #dadce0 !important;
        }
        body.examiner-calendar-page .main-content table {
            width: max-content;
            min-width: 100%;
            table-layout: auto;
        }
        body.examiner-calendar-page .main-content th {
            white-space: nowrap;
            background-color: #e8eaed !important;
            color: #3c4043 !important;
        }
        body.examiner-calendar-page .main-content tbody tr:hover > td { background-color: #e8eaed !important; }
        body.examiner-calendar-page .main-content .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        body.examiner-calendar-page .main-content .card.school-session-card,
        body.examiner-calendar-page .main-content .card.school-session-card :not(button):not(.badge),
        body.examiner-calendar-page .main-content .card.school-session-card .status-badge {
            background: #ff6b35 !important;
            background-color: #ff6b35 !important;
            border-color: #ff6b35 !important;
            color: #fff !important;
        }
        body.examiner-calendar-page .main-content .card.school-session-card * { color: #fff !important; }
    </style>
</head>
<body class="examiner-calendar-page">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <h1 class="page-title">Academic Calendar (View Only)</h1>
            
            <!-- Current Status Card -->
            <div class="card school-session-card">
                <div class="card-header">
                    <i class="fas fa-info-circle me-2"></i>Current School Status
                </div>
                <div class="card-body">
                    <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 16px;">
                        <span class="status-badge status-<?php echo $current_status['school_status']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $current_status['school_status'])); ?>
                        </span>
                        <span style="color: #5f6368;">
                            <?php echo date('F j, Y'); ?>
                        </span>
                    </div>
                    
                    <p style="color: #5f6368; margin-bottom: 8px;">
                        <strong>Current Year:</strong> <?php echo $current_status['current_year']; ?>
                    </p>
                    
                    <?php if ($current_status['current_term']): ?>
                        <p style="color: #5f6368; margin-bottom: 8px;">
                            <strong>Current Term:</strong> <?php echo htmlspecialchars($current_status['current_term']['term_name']); ?>
                            (<?php echo date('M j, Y', strtotime($current_status['current_term']['start_date'])); ?> - 
                            <?php echo date('M j, Y', strtotime($current_status['current_term']['end_date'])); ?>)
                        </p>
                    <?php endif; ?>
                    
                    <?php if ($current_status['current_holiday']): ?>
                        <p style="color: #c5221f; margin-bottom: 8px;">
                            <strong>Holiday:</strong> <?php echo htmlspecialchars($current_status['current_holiday']['holiday_name']); ?>
                            (<?php echo date('M j, Y', strtotime($current_status['current_holiday']['start_date'])); ?> - 
                            <?php echo date('M j, Y', strtotime($current_status['current_holiday']['end_date'])); ?>)
                        </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Terms -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-calendar me-2"></i>Terms
                </div>
                <div class="card-body">
                    <?php if (empty($terms)): ?>
                        <p style="color: #5f6368;">No terms found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Year</th>
                                        <th>Term Name</th>
                                        <th>Term Number</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($terms as $term): ?>
                                        <tr>
                                            <td><?php echo $term['year']; ?></td>
                                            <td><?php echo htmlspecialchars($term['term_name']); ?></td>
                                            <td><?php echo $term['term_number']; ?></td>
                                            <td><?php echo date('M j, Y', strtotime($term['start_date'])); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($term['end_date'])); ?></td>
                                            <td>
                                                <?php 
                                                $today = date('Y-m-d');
                                                $start_date = date('Y-m-d', strtotime($term['start_date']));
                                                $end_date = date('Y-m-d', strtotime($term['end_date']));
                                                
                                                if ($term['is_active']): ?>
                                                    <span class="status-badge status-active">Active</span>
                                                <?php elseif ($end_date < $today): ?>
                                                    <span class="status-badge status-completed">Completed</span>
                                                <?php elseif ($start_date > $today): ?>
                                                    <span class="status-badge status-upcoming">Upcoming</span>
                                                <?php else: ?>
                                                    <span class="status-badge status-completed">Completed</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Holidays -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-umbrella-beach me-2"></i>Holidays
                </div>
                <div class="card-body">
                    <?php if (empty($holidays)): ?>
                        <p style="color: #5f6368;">No holidays found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Holiday Name</th>
                                        <th>Type</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Description</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($holidays as $holiday): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($holiday['holiday_name']); ?></td>
                                            <td><?php echo ucfirst($holiday['holiday_type']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($holiday['start_date'])); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($holiday['end_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($holiday['description'] ?? '-'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- School Events -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-calendar-day me-2"></i>School Events
                </div>
                <div class="card-body">
                    <?php if (empty($school_events)): ?>
                        <p style="color: #5f6368;">No events found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Event Name</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Description</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($school_events as $event): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($event['event_name']); ?></td>
                                            <td><?php echo ucfirst($event['event_type']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($event['event_date'])); ?></td>
                                            <td><?php echo $event['event_time'] ? date('h:i A', strtotime($event['event_time'])) : '-'; ?></td>
                                            <td><?php echo htmlspecialchars($event['description'] ?? '-'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>

    </script>
<?php require __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
