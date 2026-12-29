<?php
// Examiners Dashboard
// Ensure session is started and config is loaded
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load config if not already loaded
if (!isset($pdo)) {
    require_once __DIR__ . '/../config.php';
}

// Authentication check
if (!isset($_SESSION['examiner_id']) || !isset($_SESSION['examiner_token'])) {
    header('Location: index.php?route=login');
    exit;
}

$examiner_id = $_SESSION['examiner_id'];
$examiner_name = $_SESSION['examiner_name'] ?? 'Examiner';
$school_id = $_SESSION['examiner_school_id'];

// Get examiner details
try {
    $stmt = $pdo->prepare("SELECT * FROM examination_department_heads WHERE id = ?");
    $stmt->execute([$examiner_id]);
    $examiner = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Error fetching examiner details: " . $e->getMessage());
    $examiner = [];
}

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

// Get statistics for the dashboard
$stats = [
    'completed_exams' => 0,
    'total_students' => 0,
    'total_classes' => 0,
    'total_streams' => 0,
    'total_subjects' => 0,
    'total_exam_types' => 0,
    'total_attendance_records' => 0
];

try {
    // Results pages record completed exam sessions in academic_performance.
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM (
        SELECT ap.year, ap.term, COALESCE(ap.exam_type_id, 0) AS exam_type_key
        FROM academic_performance ap
        JOIN students s ON s.id = ap.student_id
        WHERE s.school_id = ?
        GROUP BY ap.year, ap.term, COALESCE(ap.exam_type_id, 0)
    ) AS completed_exam_sessions");
    $stmt->execute([$school_id]);
    $stats['completed_exams'] = $stmt->fetch()['count'] ?? 0;
} catch (PDOException $e) {
    error_log("Error fetching completed exams: " . $e->getMessage());
}

try {
    // Get total students for this school
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE school_id = ?");
    $stmt->execute([$school_id]);
    $stats['total_students'] = $stmt->fetch()['count'] ?? 0;
} catch (PDOException $e) {
    error_log("Error fetching students count: " . $e->getMessage());
}

try {
    // Get total classes for this school
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM classes WHERE school_id = ?");
    $stmt->execute([$school_id]);
    $stats['total_classes'] = $stmt->fetch()['count'] ?? 0;
} catch (PDOException $e) {
    error_log("Error fetching classes count: " . $e->getMessage());
}

try {
    // Get total streams for this school
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT s.stream_name) as count FROM streams s JOIN classes c ON s.class_id = c.id WHERE c.school_id = ?");
    $stmt->execute([$school_id]);
    $stats['total_streams'] = $stmt->fetch()['count'] ?? 0;
} catch (PDOException $e) {
    error_log("Error fetching streams count: " . $e->getMessage());
}

try {
    // Get total subjects for this school
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM subjects WHERE school_id = ? AND status = 'active'");
    $stmt->execute([$school_id]);
    $stats['total_subjects'] = $stmt->fetch()['count'] ?? 0;
} catch (PDOException $e) {
    error_log("Error fetching subjects count: " . $e->getMessage());
}

try {
    // Get total exam types for this school
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM exam_types WHERE school_id = ?");
    $stmt->execute([$school_id]);
    $stats['total_exam_types'] = $stmt->fetch()['count'] ?? 0;
} catch (PDOException $e) {
    error_log("Error fetching exam types count: " . $e->getMessage());
}

try {
    // Get total attendance records for this school
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count
                           FROM attendance a
                           JOIN students s ON s.id = a.student_id
                           WHERE s.school_id = ?");
    $stmt->execute([$school_id]);
    $stats['total_attendance_records'] = $stmt->fetch()['count'] ?? 0;
} catch (PDOException $e) {
    error_log("Error fetching attendance records count: " . $e->getMessage());
}

// Get recent completed exam sessions from the same source used by School Results.
try {
    $stmt = $pdo->prepare("SELECT MAX(ap.id) AS id,
                                  CONCAT(COALESCE(et.exam_type_name, 'Exam Results'), ' · ', ap.term, ' ', ap.year) AS exam_name,
                                  DATE(MAX(ap.created_at)) AS exam_date,
                                  'completed' AS status,
                                  MAX(ap.created_at) AS latest_result_at
                           FROM academic_performance ap
                           JOIN students s ON s.id = ap.student_id
                           LEFT JOIN exam_types et ON et.id = ap.exam_type_id
                           WHERE s.school_id = ?
                           GROUP BY ap.year, ap.term, COALESCE(ap.exam_type_id, 0), et.exam_type_name
                           ORDER BY latest_result_at DESC
                           LIMIT 5");
    $stmt->execute([$school_id]);
    $recent_exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching recent exams: " . $e->getMessage());
    $recent_exams = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Dashboard - <?php echo htmlspecialchars($examiner_name); ?></title>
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
        
        .page-title {
            font-size: 22px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 24px;
        }
        
        .stat-card {
            text-align: center;
            padding: 24px;
        }
        
        .stat-card .icon {
            font-size: 32px;
            color: #FF6B35;
            margin-bottom: 12px;
        }
        
        .stat-card .number {
            font-size: 36px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 8px;
        }
        
        .stat-card .label {
            font-size: 14px;
            color: #5f6368;
        }
        
        /* Form */
        .form-control {
            width: 100%;
            padding: 10px 12px;
            font-size: 14px;
            border: 1px solid #dadce0;
            border-radius: 8px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(26, 115, 232, 0.2);
        }
        
        /* Buttons */
        .btn {
            padding: 10px 24px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .btn-primary {
            background: #FF6B35;
            color: white;
        }
        
        .btn-primary:hover {
            background: #e55a2b;
        }
        
        .btn-secondary {
            background: var(--secondary-color);
            color: white;
        }
        
        .btn-secondary:hover {
            background: #3c4043;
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
        
        /* Badge */
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }
        
        .badge-draft {
            background: #f1f3f4;
            color: #5f6368;
        }
        
        .badge-active {
            background: #e6f4ea;
            color: #137333;
        }
        
        .badge-archived {
            background: #fce8e6;
            color: #c5221f;
        }
        
        .badge-success {
            background: #e6f4ea;
            color: #137333;
        }
        
        .badge-warning {
            background: #fef7e0;
            color: #b06000;
        }
            margin-bottom: 0;
            background: white;
            border: 1px solid #000;
            border-radius: 0;
            overflow: hidden;
        }
        
        .table th {
            font-weight: 600;
            color: #000;
            border-bottom: 2px solid #000;
            border-right: 1px solid #000;
            background: #f8f9fa;
        }
        
        .table th:last-child {
            border-right: none;
        }
        
        .table td {
            vertical-align: middle;
            background: white;
            border-bottom: 1px solid #000;
            border-right: 1px solid #000;
        }
        
        .table td:last-child {
            border-right: none;
        }
        
        .table tr:last-child td {
            border-bottom: none;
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
</head>
<body>
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <h1 class="page-title">Dashboard</h1>
            
            <!-- Stats Cards -->
            <div class="dashboard-status-grid">
                <div class="dashboard-status-card status-blue">
                    <div style="font-size: 32px; color: #1967d2; margin-bottom: 12px;">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                    <div style="font-size: 36px; font-weight: 600; color: #1967d2;"><?php echo $stats['completed_exams']; ?></div>
                    <div style="font-size: 14px; color: #5f6368;">Completed Results</div>
                    <p class="dashboard-status-help">Distinct exam sessions with saved results.</p>
                </div>
                <div class="dashboard-status-card status-yellow">
                    <div style="font-size: 32px; color: #b06000; margin-bottom: 12px;">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div style="font-size: 36px; font-weight: 600; color: #b06000;"><?php echo $stats['total_students']; ?></div>
                    <div style="font-size: 14px; color: #5f6368;">Students</div>
                    <p class="dashboard-status-help">Students registered at this school.</p>
                </div>
                <div class="dashboard-status-card status-red">
                    <div style="font-size: 32px; color: #c5221f; margin-bottom: 12px;">
                        <i class="fas fa-chalkboard"></i>
                    </div>
                    <div style="font-size: 36px; font-weight: 600; color: #c5221f;"><?php echo $stats['total_classes']; ?></div>
                    <div style="font-size: 14px; color: #5f6368;">Classes</div>
                    <p class="dashboard-status-help">Classes set up for this school.</p>
                </div>
            </div>
            
            <div class="dashboard-status-grid">
                <div class="dashboard-status-card status-blue">
                    <div style="font-size: 32px; color: #1967d2; margin-bottom: 12px;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div style="font-size: 36px; font-weight: 600; color: #1967d2;"><?php echo $stats['total_streams']; ?></div>
                    <div style="font-size: 14px; color: #5f6368;">Streams</div>
                    <p class="dashboard-status-help">Distinct stream names across classes.</p>
                </div>
                <div class="dashboard-status-card status-green">
                    <div style="font-size: 32px; color: #137333; margin-bottom: 12px;">
                        <i class="fas fa-book"></i>
                    </div>
                    <div style="font-size: 36px; font-weight: 600; color: #137333;"><?php echo $stats['total_subjects']; ?></div>
                    <div style="font-size: 14px; color: #5f6368;">Subjects</div>
                    <p class="dashboard-status-help">Active subjects available for exams.</p>
                </div>
                <div class="dashboard-status-card status-yellow">
                    <div style="font-size: 32px; color: #b06000; margin-bottom: 12px;">
                        <i class="fas fa-list-alt"></i>
                    </div>
                    <div style="font-size: 36px; font-weight: 600; color: #b06000;"><?php echo $stats['total_exam_types']; ?></div>
                    <div style="font-size: 14px; color: #5f6368;">Exam Types</div>
                    <p class="dashboard-status-help">Exam categories configured for the school.</p>
                </div>
                <div class="dashboard-status-card status-red">
                    <div style="font-size: 32px; color: #c5221f; margin-bottom: 12px;">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div style="font-size: 36px; font-weight: 600; color: #c5221f;"><?php echo $stats['total_attendance_records']; ?></div>
                    <div style="font-size: 14px; color: #5f6368;">Attendance Records</div>
                    <p class="dashboard-status-help">Attendance entries recorded for students.</p>
                    <a class="dashboard-status-link" href="attendance">Search and filter attendance <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-bolt me-2"></i>Quick Actions
                </div>
                <div class="card-body">
                    <div class="examiner-quick-actions">
                        <a href="subjects" class="btn btn-outline-primary examiner-quick-action">
                            <i class="fas fa-book me-2"></i>Manage Subjects
                        </a>
                        <a href="exam-types" class="btn btn-outline-primary examiner-quick-action">
                            <i class="fas fa-clipboard-list me-2"></i>Manage Exam Types
                        </a>
                        <a href="performance" class="btn btn-outline-primary examiner-quick-action">
                            <i class="fas fa-chart-line me-2"></i>View Performance
                        </a>
                        <a href="grading" class="btn btn-outline-primary examiner-quick-action">
                            <i class="fas fa-chart-bar me-2"></i>Manage Grading
                        </a>
                        <a href="results" class="btn btn-outline-primary examiner-quick-action">
                            <i class="fas fa-award me-2"></i>View Results
                        </a>
                        <a href="students" class="btn btn-outline-primary examiner-quick-action">
                            <i class="fas fa-user-graduate me-2"></i>View Students
                        </a>
                        <a href="classes" class="btn btn-outline-primary examiner-quick-action">
                            <i class="fas fa-chalkboard me-2"></i>View Classes
                        </a>
                        <a href="streams" class="btn btn-outline-primary examiner-quick-action">
                            <i class="fas fa-layer-group me-2"></i>View Streams
                        </a>
                        <a href="attendance" class="btn btn-outline-primary examiner-quick-action">
                            <i class="fas fa-calendar-check me-2"></i>View Attendance
                        </a>
                        <a href="timetable" class="btn btn-outline-primary examiner-quick-action">
                            <i class="fas fa-calendar-alt me-2"></i>View Timetable
                        </a>
                        <a href="calendar" class="btn btn-outline-primary examiner-quick-action">
                            <i class="fas fa-calendar me-2"></i>View Calendar
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Recent Exams -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-history me-2"></i>Recent Exams
                </div>
                <div class="card-body">
                    <?php if (empty($recent_exams)): ?>
                        <p style="color: #5f6368;">No exams found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Exam Name</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_exams as $exam): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($exam['exam_name']); ?></td>
                                            <td><?php echo $exam['exam_date'] ? date('M d, Y', strtotime($exam['exam_date'])) : 'Not set'; ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo $exam['status'] === 'completed' ? 'active' : 'draft'; ?>">
                                                    <?php echo ucfirst($exam['status']); ?>
                                                </span>
                                            </td>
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
