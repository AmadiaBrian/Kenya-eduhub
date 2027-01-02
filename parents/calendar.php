<?php
// Parent Calendar View - Read-only view of school calendar
// Authentication is handled by index.php router
$parent_id = $_SESSION['parent_id'];
$parent_name = $_SESSION['parent_name'] ?? 'Parent';
$school_id = $_SESSION['school_id'];

// Load calendar helpers
require_once __DIR__ . '/../includes/calendar_helpers.php';

// Update active term based on current date
updateActiveTerm($pdo, $school_id);

// Get calendar status
$calendar_status = getSchoolCalendarStatus($pdo, $school_id);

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Calendar - <?php echo htmlspecialchars($parent_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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

        .material-symbols-outlined {
            font-size: 24px;
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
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

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: var(--header-height);
            left: 0;
            width: var(--sidebar-width);
            height: calc(100vh - var(--header-height));
            background: var(--bg-color);
            overflow-y: auto;
            transition: transform 0.3s ease;
            z-index: 999;
        }

        .sidebar.collapsed {
            transform: translateX(-256px);
        }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--header-height);
            padding: 24px;
            min-height: calc(100vh - var(--header-height));
            transition: margin-left 0.3s ease;
        }

        .main-content.expanded {
            margin-left: 0;
        }

        .card-title {
            font-size: 18px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 16px;
            text-align: center;
        }

        .page-title {
            font-size: 22px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 24px;
            text-align: center;
        }

        .card {
            background: var(--card-bg);
            border: 1px solid #e8eaed;
            border-radius: 8px;
            padding: 24px;
            margin-bottom: 24px;
            width: 100%;
            max-width: 100%;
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
            background: #e87524;
            color: #fff;
        }

        .status-holiday {
            background: #fce8e6;
            color: #c5221f;
        }

        .status-break {
            background: #fef7e0;
            color: #f9ab00;
        }

        /* Material Symbols Styling */
        .material-symbols-outlined {
            font-size: 24px;
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        /* Table - PDF Style */
        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border: 2px solid #000;
            margin: 0;
            font-family: 'Times New Roman', Times, serif;
        }

        .table thead {
            background: #f0f0f0;
            border-bottom: 2px solid #000;
        }

        .table thead th {
            background: #f0f0f0;
            border: 2px solid #000;
            border-bottom: 2px solid #000;
            padding: 12px;
            font-weight: bold;
            color: #000;
        }

        .table td {
            padding: 12px;
            border: 2px solid #000;
            color: #000;
            font-size: 13px;
        }

        .table tbody tr:nth-child(even) {
            background: #fafafa;
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .card {
                padding: 16px;
            }

            .table-responsive {
                overflow-x: auto;
            }

            .table {
                font-size: 12px;
            }

            .table th, .table td {
                padding: 8px 4px;
            }
        }
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>
    <?php $active_page = 'calendar'; require_once 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <h1 class="page-title">School Calendar</h1>
        
        <!-- Current Status Card -->
        <div class="card current-school-status-card" style="background: rgba(255, 107, 53, 0.85); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.3); box-shadow: 0 8px 32px rgba(255, 107, 53, 0.3); padding: 40px; min-height: 150px; margin-bottom: 24px;">
            <h2 class="card-title" style="color: white;">School Session Status</h2>
            <?php if (!empty($calendar_status['is_holiday'])): ?>
                <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 12px;">
                    <span class="material-symbols-outlined" style="color: white; font-size: 32px;">beach_access</span>
                    <div>
                        <p style="color: white; font-weight: 600; margin: 0; font-size: 16px;">School is on Holiday</p>
                        <?php if (!empty($calendar_status['current_holiday'])): ?><p style="color: white; margin: 6px 0 0; font-size: 14px;"><?php echo htmlspecialchars($calendar_status['current_holiday']['holiday_name']); ?> (<?php echo date('M j, Y', strtotime($calendar_status['current_holiday']['start_date'])); ?> - <?php echo date('M j, Y', strtotime($calendar_status['current_holiday']['end_date'])); ?>)</p><?php endif; ?>
                    </div>
                </div>
                <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.3);"><p style="color: white; margin: 0; font-size: 13px;"><span class="material-symbols-outlined" style="vertical-align: middle; margin-right: 8px;">schedule</span>Term will resume after the holiday</p><p style="color: white; margin: 8px 0 0; font-size: 13px;"><span class="material-symbols-outlined" style="vertical-align: middle; margin-right: 8px;">event</span>Today: <?php echo date('F j, Y'); ?></p></div>
            <?php elseif (($calendar_status['school_status'] ?? '') === 'break'): ?>
                <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 12px;"><span class="material-symbols-outlined" style="color: white; font-size: 32px;">event_busy</span><div><p style="color: white; font-weight: 600; margin: 0; font-size: 16px;">School is on Break</p><p style="color: white; margin: 6px 0 0; font-size: 14px;">No active term for the current date</p></div></div>
                <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.3);"><p style="color: white; margin: 0; font-size: 13px;"><span class="material-symbols-outlined" style="vertical-align: middle; margin-right: 8px;">calendar_month</span>Academic Year: <?php echo htmlspecialchars((string)$calendar_status['current_year']); ?></p><p style="color: white; margin: 8px 0 0; font-size: 13px;"><span class="material-symbols-outlined" style="vertical-align: middle; margin-right: 8px;">event</span>Today: <?php echo date('F j, Y'); ?></p></div>
            <?php else: ?>
                <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 12px;"><span class="material-symbols-outlined" style="color: white; font-size: 32px;">school</span><div><p style="color: white; font-weight: 600; margin: 0; font-size: 16px;">School is in Session</p><?php if (!empty($calendar_status['current_term'])): ?><p style="color: white; margin: 6px 0 0; font-size: 14px;"><?php echo htmlspecialchars($calendar_status['current_term']['term_name']); ?></p><p style="color: white; margin: 4px 0 0; font-size: 13px; opacity: .9;"><?php echo date('M j, Y', strtotime($calendar_status['current_term']['start_date'])); ?> - <?php echo date('M j, Y', strtotime($calendar_status['current_term']['end_date'])); ?></p><?php endif; ?></div></div>
                <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.3);"><p style="color: white; margin: 0; font-size: 13px;"><span class="material-symbols-outlined" style="vertical-align: middle; margin-right: 8px;">calendar_month</span>Academic Year: <?php echo htmlspecialchars((string)$calendar_status['current_year']); ?></p><p style="color: white; margin: 8px 0 0; font-size: 13px;"><span class="material-symbols-outlined" style="vertical-align: middle; margin-right: 8px;">event</span>Today: <?php echo date('F j, Y'); ?></p></div>
            <?php endif; ?>
        </div>
        
        <!-- Terms -->
        <div class="card">
            <h2 class="card-title">Academic Terms</h2>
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
                                        $start_date = $term['start_date'];
                                        $end_date = $term['end_date'];

                                        if ($today < $start_date) {
                                            // Term hasn't started yet
                                            echo '<span class="status-badge status-break">Coming</span>';
                                        } elseif ($today > $end_date) {
                                            // Term has ended
                                            echo '<span class="status-badge" style="background: #e8eaed; color: #5f6368;">Past</span>';
                                        } else {
                                            // Today is within the term's date range
                                            echo '<span class="status-badge status-in-session">Current</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Holidays -->
        <div class="card">
            <h2 class="card-title">School Holidays</h2>
            <?php if (empty($holidays)): ?>
                <p style="color: #5f6368;">No holidays found.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Holiday Name</th>
                                <th>Description</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($holidays as $holiday): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($holiday['holiday_name']); ?></td>
                                    <td><?php echo htmlspecialchars($holiday['description'] ?? '-'); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($holiday['start_date'])); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($holiday['end_date'])); ?></td>
                                    <td><?php echo ucfirst($holiday['holiday_type']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- School Events -->
        <div class="card">
            <h2 class="card-title">School Events</h2>
            <?php if (empty($school_events)): ?>
                <p style="color: #5f6368;">No events found.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Event Name</th>
                                <th>Description</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($school_events as $event): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($event['event_name']); ?></td>
                                    <td><?php echo htmlspecialchars($event['description'] ?? '-'); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($event['event_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($event['event_time'] ?? '-'); ?></td>
                                    <td><?php echo ucfirst($event['event_type']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php require_once '../includes/copywrite.php'; ?>
</body>
</html>
