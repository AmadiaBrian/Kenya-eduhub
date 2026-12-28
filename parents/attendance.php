<?php
// Parent Attendance Page
// Authentication is handled by index.php router
$parent_id = $_SESSION['parent_id'];
$parent_name = $_SESSION['parent_name'] ?? 'Parent';
$school_id = $_SESSION['school_id'];
$school_name = $_SESSION['school_name'] ?? '';
require_once __DIR__ . '/includes/academic_year_filter.php';

$selected_child_id = $_GET['child_id'] ?? null;

// Get children of this parent
try {
    $stmt = $pdo->prepare("SELECT s.*, c.class_name, st.stream_name 
                           FROM students s
                           JOIN student_parents sp ON s.id = sp.student_id
                           LEFT JOIN classes c ON s.class_id = c.id
                           LEFT JOIN streams st ON s.stream_id = st.id
                           WHERE sp.parent_id = ? AND s.status = 'active'
                           ORDER BY s.first_name, s.last_name");
    $stmt->execute([$parent_id]);
    $children = $stmt->fetchAll();
    
    // Set default child if none selected
    if (!$selected_child_id && !empty($children)) {
        $selected_child_id = $children[0]['id'];
    }

    $selected_child = null;
    foreach ($children as $child) {
        if ((string)$child['id'] === (string)$selected_child_id) {
            $selected_child = $child;
            break;
        }
    }
    $calendar_year = (int)date('Y');
    $year_context = $selected_child
        ? parentStudentAcademicYearOptions($pdo, (int)$school_id, (int)$selected_child['id'], $selected_child['admission_date'] ?? null, $calendar_year)
        : ['current_year' => $calendar_year, 'years' => [$calendar_year, $calendar_year - 1, $calendar_year - 2]];
    $attendance_year_options = $year_context['years'];
    $requested_year = filter_var($_GET['year'] ?? $year_context['current_year'], FILTER_VALIDATE_INT);
    $selected_year = in_array($requested_year, $attendance_year_options, true) ? $requested_year : $year_context['current_year'];
    
    // Get attendance data for selected child
    $attendance_data = [];
    if ($selected_child_id) {
        if ($selected_child) {
            // Get attendance records for this student
            $stmt = $pdo->prepare("SELECT a.*, s.admission_number, s.first_name, s.last_name
                                   FROM attendance a
                                   JOIN students s ON a.student_id = s.id
                                   WHERE a.student_id = ? AND YEAR(a.date) = ?
                                   ORDER BY a.date DESC");
            $stmt->execute([$selected_child_id, $selected_year]);
            $attendance_records = $stmt->fetchAll();
            
            // Calculate attendance statistics
            $total_days = count($attendance_records);
            $present_count = 0;
            $absent_count = 0;
            $late_count = 0;
            $excused_count = 0;
            
            foreach ($attendance_records as $record) {
                switch(strtolower($record['status'])) {
                    case 'present': $present_count++; break;
                    case 'absent': $absent_count++; break;
                    case 'late': $late_count++; break;
                    case 'excused': $excused_count++; break;
                }
            }
            
            $attendance_data = [
                'records' => $attendance_records,
                'total_days' => $total_days,
                'present_count' => $present_count,
                'absent_count' => $absent_count,
                'late_count' => $late_count,
                'excused_count' => $excused_count,
                'attendance_percentage' => $total_days > 0 ? round(($present_count / $total_days) * 100, 1) : 0
            ];
        }
    }
} catch (PDOException $e) {
    error_log("Failed to fetch attendance data: " . $e->getMessage());
    $children = [];
    $attendance_data = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Attendance - <?php echo htmlspecialchars($parent_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <link rel="stylesheet" href="../assets/css/notifications.css">
    <style>
        :root {
            --primary-color: #FF6B35;
            --secondary-color: #5f6368;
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

        .logo .material-symbols-outlined {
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
            transition: transform 0.3s ease;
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

        .nav-link .material-symbols-outlined {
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
            text-align: center;
        }
        
        .page-subtitle {
            font-size: 14px;
            color: #5f6368;
            margin-bottom: 32px;
            text-align: center;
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
        
        /* Attendance Summary */
        .attendance-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        
        .summary-item {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .summary-label {
            font-size: 12px;
            color: #5f6368;
            margin-bottom: 8px;
        }
        
        .summary-value {
            font-size: 24px;
            font-weight: 500;
            color: #202124;
        }
        
        .summary-value.present { color: #137333; }
        .summary-value.absent { color: #c5221f; }
        .summary-value.late { color: #f9ab00; }
        .summary-value.excused { color: #1967d2; }
        
        /* Filter */
        .filter-group {
            margin-bottom: 16px;
        }
        
        .filter-group label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: #5f6368;
            margin-bottom: 8px;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 14px;
            font-size: 14px;
            border: 1px solid #dadce0;
            border-radius: 25px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            font-family: inherit;
            background: var(--bg-color);
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(255, 107, 53, 0.2);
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

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .table thead {
            background: #f0f0f0;
            border-bottom: 2px solid #000;
        }

        .table thead th {
            background: #f0f0f0;
            text-align: left;
            padding: 12px;
            font-size: 13px;
            font-weight: bold;
            color: #000;
            border: 2px solid #000;
            border-bottom: 2px solid #000;
        }

        .table td {
            padding: 12px;
            font-size: 13px;
            color: #000;
            border: 2px solid #000;
        }

        .table tbody tr:nth-child(even) {
            background: #fafafa;
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-present { background: #e6f4ea; color: #137333; }
        .status-absent { background: #fce8e6; color: #c5221f; }
        .status-late { background: #fef7e0; color: #b06000; }
        .status-excused { background: #e8f0fe; color: #1967d2; }
        
        /* Quick Access */
        .quick-access-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 16px;
        }
        
        .quick-access-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.2s;
        }
        
        .quick-access-item:hover {
            background: #fff3e0;
            transform: translateY(-2px);
        }
        
        .quick-access-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: transparent;
            color: #FF6B35;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 12px;
        }
        
        .quick-access-label {
            font-size: 13px;
            font-weight: 500;
            color: #202124;
            text-align: center;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-256px);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 8px;
            }
            
            .card {
                padding: 12px;
                margin-bottom: 12px;
            }
            
            .card-title {
                font-size: 16px;
                margin-bottom: 12px;
                text-align: center;
            }
            
            .page-title {
                font-size: 20px;
                margin-bottom: 16px;
                text-align: center;
            }
            
            .page-subtitle {
                font-size: 13px;
                margin-bottom: 20px;
                text-align: center;
            }
            
            .attendance-summary {
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
            }
            
            .summary-item {
                padding: 12px;
            }
            
            .summary-label {
                font-size: 11px;
            }
            
            .summary-value {
                font-size: 20px;
            }
            
            .form-control {
                padding: 12px 16px;
                font-size: 16px;
            }
            
            .table-responsive {
                overflow-x: auto;
                margin: 0 -8px;
                padding: 0 8px;
                width: 100%;
            }
            
            .table {
                min-width: 100vw;
                font-size: 13px;
                width: 100%;
            }
            
            .table th {
                padding: 10px;
                font-size: 11px;
            }
            
            .table td {
                padding: 10px;
                font-size: 13px;
            }
            
            .status-badge {
                padding: 3px 8px;
                font-size: 11px;
            }
            
            .quick-access-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 8px;
            }
            
            .quick-access-item {
                padding: 12px;
            }
            
            .quick-access-icon {
                width: 40px;
                height: 40px;
                font-size: 16px;
                color: #FF6B35;
                margin-bottom: 8px;
            }
            
            .quick-access-label {
                font-size: 11px;
            }
        }

        /* Icon colors */
        /* Material Symbols Styling */
        .material-symbols-outlined {
            font-size: 24px;
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .quick-access-item:nth-child(1) .quick-access-icon { background: #e8f0fe; color: #4285F4; }
        .quick-access-item:nth-child(2) .quick-access-icon { background: #fce8e6; color: #EA4335; }
        .quick-access-item:nth-child(3) .quick-access-icon { background: #e6f4ea; color: #00AC47; }
        .quick-access-item:nth-child(4) .quick-access-icon { background: #fef7e0; color: #FFBA00; }
        .quick-access-item:nth-child(5) .quick-access-icon { background: #e8f0fe; color: #0066DA; }
        .quick-access-item:nth-child(6) .quick-access-icon { background: #fce8e6; color: #4285F4; }
    </style>
</head>
<body class="dashboard-page">
    <!-- Header -->
    <?php require_once 'includes/header.php'; ?>
    
    <!-- Sidebar -->
    <?php 
    $active_page = 'attendance';
    require_once 'includes/sidebar.php'; 
    ?>
    
    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <h1 class="page-title">Attendance</h1>
        <p class="page-subtitle">
            View your child's attendance records
        </p>
        
        <div class="card">
            <h2 class="card-title">Select Child</h2>
            <div class="filter-group">
                <label for="child_id">Child</label>
                <select class="form-control" id="child_id" name="child_id" onchange="updateAttendanceFilters()">
                    <option value="">Select a child</option>
                    <?php foreach ($children as $child): ?>
                        <option value="<?php echo $child['id']; ?>" <?php echo $selected_child_id == $child['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group" style="margin-top: 15px;">
                <label for="attendanceYearFilter">Academic year</label>
                <select class="form-control" id="attendanceYearFilter" name="year" onchange="updateAttendanceFilters()">
                    <?php foreach ($attendance_year_options as $attendance_year): ?>
                        <option value="<?php echo (int)$attendance_year; ?>" <?php echo (int)$selected_year === (int)$attendance_year ? 'selected' : ''; ?>>
                            <?php echo (int)$attendance_year === (int)$year_context['current_year'] ? (int)$attendance_year . ' (current enrollment)' : (int)$attendance_year; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <!-- Quick Access -->
        <div class="card">
            <h2 class="card-title">Quick Access</h2>
            <div class="quick-access-grid">
                <a href="dashboard" class="quick-access-item">
                    <div class="quick-access-icon">
                        <span class="material-symbols-outlined">home</span>
                    </div>
                    <div class="quick-access-label">Dashboard</div>
                </a>
                <a href="performance" class="quick-access-item">
                    <div class="quick-access-icon">
                        <span class="material-symbols-outlined">trending_up</span>
                    </div>
                    <div class="quick-access-label">Performance</div>
                </a>
                <a href="fees" class="quick-access-item">
                    <div class="quick-access-icon">
                        <span class="material-symbols-outlined">payments</span>
                    </div>
                    <div class="quick-access-label">Fee Payments</div>
                </a>
                <a href="children" class="quick-access-item">
                    <div class="quick-access-icon">
                        <span class="material-symbols-outlined">family_restroom</span>
                    </div>
                    <div class="quick-access-label">My Children</div>
                </a>
                <a href="profile" class="quick-access-item">
                    <div class="quick-access-icon">
                        <span class="material-symbols-outlined">person</span>
                    </div>
                    <div class="quick-access-label">Profile</div>
                </a>
                <a href="#" class="quick-access-item">
                    <div class="quick-access-icon">
                        <span class="material-symbols-outlined">mail</span>
                    </div>
                    <div class="quick-access-label">Messages</div>
                </a>
            </div>
        </div>
        
        <?php if ($selected_child_id && !empty($attendance_data)): ?>
            <div class="card">
                <h2 class="card-title">Attendance Summary</h2>
                <div class="attendance-summary">
                    <div class="summary-item">
                        <div class="summary-label">Total Days</div>
                        <div class="summary-value"><?php echo $attendance_data['total_days']; ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Present</div>
                        <div class="summary-value present"><?php echo $attendance_data['present_count']; ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Absent</div>
                        <div class="summary-value absent"><?php echo $attendance_data['absent_count']; ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Late</div>
                        <div class="summary-value late"><?php echo $attendance_data['late_count']; ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Excused</div>
                        <div class="summary-value excused"><?php echo $attendance_data['excused_count']; ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Attendance Rate</div>
                        <div class="summary-value"><?php echo $attendance_data['attendance_percentage']; ?>%</div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <h2 class="card-title">Attendance History</h2>
                <?php if (empty($attendance_data['records'])): ?>
                    <p class="text-muted">No attendance records found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance_data['records'] as $record): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower($record['status']); ?>">
                                                <?php echo htmlspecialchars(ucfirst($record['status'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($record['remarks'] ?? '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <p class="text-muted">Please select a child to view their attendance records.</p>
            </div>
        <?php endif; ?>
    </main>
    
    <script>
        function updateAttendanceFilters() {
            const params = new URLSearchParams();
            const childId = document.getElementById('child_id').value;
            const year = document.getElementById('attendanceYearFilter').value;
            if (childId) params.set('child_id', childId);
            if (year) params.set('year', year);
            window.location.href = `attendance?${params.toString()}`;
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            sidebar.classList.toggle('collapsed');
            sidebar.classList.toggle('show');
            mainContent.classList.toggle('expanded');
        }
    </script>
    <script src="../assets/js/notifications.js"></script>
    </br>
    </br>
    <!-- Footer -->
    <?php require_once '../includes/copywrite.php'; ?>
</body>
</html>
