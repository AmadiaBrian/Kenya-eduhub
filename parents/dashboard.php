<?php
// Parent Dashboard
// Authentication is handled by index.php router
$parent_id = $_SESSION['parent_id'];
$parent_name = $_SESSION['parent_name'] ?? 'Parent';
$school_id = $_SESSION['school_id'];
$school_name = $_SESSION['school_name'] ?? '';

// Load calendar helpers
require_once __DIR__ . '/../includes/calendar_helpers.php';
require_once __DIR__ . '/includes/academic_year_filter.php';

// Get calendar status to find active term
$calendar_status = getSchoolCalendarStatus($pdo, $school_id);
$active_term = $calendar_status['current_term']['term_name'] ?? null;

// Get terms from database for current year
$terms = [];
try {
    $yearStmt = $pdo->prepare(
        "SELECT MAX(ay.year)
         FROM academic_years ay
         JOIN student_enrollments se ON se.academic_year_id = ay.id AND se.school_id = ay.school_id
         JOIN student_parents sp ON sp.student_id = se.student_id
         WHERE ay.school_id = ? AND sp.parent_id = ? AND se.status = 'active'"
    );
    $yearStmt->execute([$school_id, $parent_id]);
    $current_year = (int)($yearStmt->fetchColumn() ?: date('Y'));
    $stmt = $pdo->prepare("SELECT term_name FROM terms WHERE school_id = ? AND year = ? ORDER BY term_number");
    $stmt->execute([$school_id, $current_year]);
    $term_records = $stmt->fetchAll();
    foreach ($term_records as $term) {
        $terms[] = $term['term_name'];
    }
} catch (PDOException $e) {
    error_log("Failed to fetch terms: " . $e->getMessage());
    $terms = ['Term 1', 'Term 2', 'Term 3'];
}

if (empty($terms)) {
    $terms = ['Term 1', 'Term 2', 'Term 3'];
}

// Use active term if available, otherwise use first term
$current_term = $active_term ?? ($terms[0] ?? 'Term 1');

// Initialize variables
$display_children = [];
$child_borrowings = [];

// Get parent details and their children
try {
    $stmt = $pdo->prepare("SELECT p.*, s.school_name FROM parents p JOIN schools s ON p.school_id = s.id WHERE p.id = ?");
    $stmt->execute([$parent_id]);
    $parent = $stmt->fetch();
    
    // Get children of this parent using student_parents table
    $stmt = $pdo->prepare("SELECT s.*, c.class_name, st.stream_name
                           FROM students s
                           JOIN student_parents sp ON s.id = sp.student_id
                           LEFT JOIN classes c ON s.class_id = c.id
                           LEFT JOIN streams st ON s.stream_id = st.id
                           WHERE sp.parent_id = ? AND s.status = 'active'
                           ORDER BY s.first_name, s.last_name");
    $stmt->execute([$parent_id]);
    $children = $stmt->fetchAll();

    $selected_dashboard_child = (string)($_GET['child_id'] ?? '');
    $dashboard_year_map = [];
    $dashboard_latest_year = $current_year;
    foreach ($children as $child) {
        $yearContext = parentStudentAcademicYearOptions(
            $pdo,
            (int)$school_id,
            (int)$child['id'],
            $child['admission_date'] ?? null,
            (int)$current_year
        );
        $dashboard_latest_year = max($dashboard_latest_year, (int)$yearContext['current_year']);
        foreach ($yearContext['years'] as $yearOption) {
            $dashboard_year_map[(int)$yearOption] = true;
        }
    }
    $dashboard_year_options = array_keys($dashboard_year_map);
    rsort($dashboard_year_options, SORT_NUMERIC);
    $dashboard_year_context = null;
    foreach ($children as $child) {
        if ($selected_dashboard_child !== '' && (string)$child['id'] === $selected_dashboard_child) {
            $dashboard_year_context = parentStudentAcademicYearOptions(
                $pdo,
                (int)$school_id,
                (int)$child['id'],
                $child['admission_date'] ?? null,
                (int)$current_year
            );
            break;
        }
    }
    $dashboard_year_context = $dashboard_year_context ?? ['current_year' => $dashboard_latest_year, 'years' => $dashboard_year_options];
    $requested_dashboard_year = filter_var($_GET['year'] ?? $dashboard_year_context['current_year'], FILTER_VALIDATE_INT);
    $dashboard_year = in_array($requested_dashboard_year, $dashboard_year_context['years'], true)
        ? $requested_dashboard_year
        : $dashboard_year_context['current_year'];
    $dashboard_year_options = $dashboard_year_context['years'];
    
    // Get borrowings only for this parent's children
    $child_borrowings = [];
    foreach ($children as $child) {
        $child_id = $child['id'];
        $stmt = $pdo->prepare("SELECT bb.*, b.title, b.author, b.isbn
                               FROM book_borrowings bb
                               LEFT JOIN books b ON bb.book_id = b.id
                               WHERE bb.borrower_id = ? AND bb.borrower_type = 'student'
                               ORDER BY bb.borrow_date DESC");
        $stmt->execute([$child_id]);
        $borrowings = $stmt->fetchAll();
        if (!empty($borrowings)) {
            $child_borrowings[$child_id] = $borrowings;
        }
    }
    
    // Use parent's actual children for display
    $display_children = $children;
    
    $stats_children = array_values(array_filter($children, static function ($child) use ($selected_dashboard_child) {
        return $selected_dashboard_child === '' || (string)$child['id'] === $selected_dashboard_child;
    }));

    // Build dashboard statistics only from this parent's selected children and year.
    $stats = [
        'total_children' => count($stats_children),
        'total_fees_due' => 0,
        'attendance_rate' => 0,
        'performance_records' => 0
    ];
    
    foreach ($stats_children as $child) {
        $child_id = $child['id'];
        // Include this enrollment year's balance and each earlier enrolled year.
        // Use the class recorded for each year so promotion does not move old fees.
        $enrollmentStmt = $pdo->prepare(
            "SELECT ay.year, se.class_id
             FROM student_enrollments se
             JOIN academic_years ay ON ay.id = se.academic_year_id AND ay.school_id = se.school_id
             WHERE se.school_id = ? AND se.student_id = ? AND ay.year <= ?
             ORDER BY ay.year"
        );
        $enrollmentStmt->execute([$school_id, $child_id, $dashboard_year]);
        $enrollmentsForBalance = $enrollmentStmt->fetchAll(PDO::FETCH_ASSOC);
        $cumulativeBalance = 0.0;
        foreach ($enrollmentsForBalance as $enrollment) {
            if (empty($enrollment['class_id'])) {
                continue;
            }
            $balanceYear = (int)$enrollment['year'];
            $feeStmt = $pdo->prepare("SELECT term, fee_type, amount FROM fee_structure WHERE school_id = ? AND class_id = ? AND year = ?");
            $feeStmt->execute([$school_id, (int)$enrollment['class_id'], $balanceYear]);
            $feeRows = $feeStmt->fetchAll(PDO::FETCH_ASSOC);
            $paymentStmt = $pdo->prepare("SELECT term, fee_type, amount FROM fee_payments WHERE student_id = ? AND year = ? AND status = 'completed'");
            $paymentStmt->execute([$child_id, $balanceYear]);
            $paymentRows = $paymentStmt->fetchAll(PDO::FETCH_ASSOC);
            $configuredTypes = [];
            $yearFees = 0.0;
            $yearPaid = 0.0;
            foreach ($feeRows as $feeRow) {
                $configuredTypes[$feeRow['term']][$feeRow['fee_type']] = true;
                $yearFees += (float)$feeRow['amount'];
            }
            foreach ($paymentRows as $paymentRow) {
                $paymentType = $paymentRow['fee_type'] ?? 'Tuition';
                if (isset($configuredTypes[$paymentRow['term']][$paymentType])) {
                    $yearPaid += (float)$paymentRow['amount'];
                }
            }
            $cumulativeBalance += $yearFees - $yearPaid;
        }
        $stats['total_fees_due'] += max(0, $cumulativeBalance);
        
        $attendanceStmt = $pdo->prepare("SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present FROM attendance WHERE student_id = ? AND YEAR(date) = ?");
        $attendanceStmt->execute([$child_id, $dashboard_year]);
        $attendanceTotals = $attendanceStmt->fetch(PDO::FETCH_ASSOC);
        $attendance_total = (int)($attendanceTotals['total'] ?? 0);
        $attendance_present = (int)($attendanceTotals['present'] ?? 0);
        
        if ($attendance_total > 0) {
            $stats['attendance_rate'] += ($attendance_present / $attendance_total) * 100;
        }
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM academic_performance WHERE student_id = ? AND year = ?");
        $stmt->execute([$child_id, $dashboard_year]);
        $stats['performance_records'] += $stmt->fetch()['total'];
    }
    
    // Calculate average attendance rate
    if ($stats['total_children'] > 0) {
        $stats['attendance_rate'] = round($stats['attendance_rate'] / $stats['total_children'], 1);
    }
    
} catch (PDOException $e) {
    error_log("Failed to fetch parent details: " . $e->getMessage());
    $parent = null;
    $children = [];
    $stats = [
        'total_children' => 0,
        'total_fees_due' => 0,
        'attendance_rate' => 0,
        'performance_records' => 0
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Dashboard - <?php echo htmlspecialchars($parent_name); ?></title>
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
            text-align: center;
        }

        .dashboard-filter-panel {
            margin: 0 0 24px;
            padding: 20px 22px;
            border: 1px solid #dadce0;
            border-radius: 12px;
            background: var(--bg-color);
            box-shadow: 0 1px 2px rgba(60, 64, 67, .08);
        }

        .dashboard-filter-heading {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .dashboard-filter-heading-icon {
            display: grid;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            place-items: center;
            border-radius: 50%;
            background: #e8f0fe;
            color: #1967d2;
        }

        .dashboard-filter-heading-icon .material-symbols-outlined { font-size: 21px; }
        .dashboard-filter-heading-copy { min-width: 0; }
        .dashboard-filter-heading h2 { margin: 0 0 3px; color: #202124; font-size: 16px; font-weight: 600; text-align: left; }
        .dashboard-filter-heading p { margin: 0; color: #5f6368; font-size: 13px; }

        .dashboard-filter-fields {
            display: grid;
            grid-template-columns: minmax(220px, 1.3fr) minmax(180px, 1fr);
            align-items: end;
            gap: 14px;
        }

        .dashboard-filter-group { min-width: 0; }
        .dashboard-filter-group label { display: block; margin: 0 0 7px; color: #3c4043; font-size: 12px; font-weight: 600; }
        .dashboard-filter-select-wrap { position: relative; }
        .dashboard-filter-select-icon {
            position: absolute;
            top: 50%;
            left: 12px;
            z-index: 1;
            color: #5f6368;
            font-size: 19px;
            pointer-events: none;
            transform: translateY(-50%);
        }
        .dashboard-filter-select {
            width: 100%;
            min-height: 44px;
            padding: 10px 38px 10px 42px;
            border: 1px solid #dadce0;
            border-radius: 8px;
            appearance: none;
            background: #fff;
            color: #202124;
            font: inherit;
            cursor: pointer;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .dashboard-filter-select:hover { border-color: #9aa0a6; }
        .dashboard-filter-select:focus { border-color: #1a73e8; outline: 0; box-shadow: 0 0 0 3px rgba(26,115,232,.14); }
        .dashboard-filter-chevron {
            position: absolute;
            top: 50%;
            right: 11px;
            color: #5f6368;
            font-size: 20px;
            pointer-events: none;
            transform: translateY(-50%);
        }
        @media (max-width: 900px) { .dashboard-filter-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 24px;
            margin-bottom: 24px;
        }
        
        .stat-card {
            background: var(--bg-color);
            border: 1px solid #e8eaed;
            border-radius: 8px;
            padding: 24px;
            transition: box-shadow 0.2s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        
        .stat-card:hover {
            box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
        }
        
        .stat-label {
            font-size: 14px;
            color: #5f6368;
            margin-bottom: 8px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 8px;
        }
        
        .stat-change {
            font-size: 12px;
            color: #5f6368;
        }
        
        .stat-change.positive {
            color: #1e8e3e;
        }
        
        .stat-change.negative {
            color: #d93025;
        }
        
        /* Children List */
        .children-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 24px;
        }
        
        .child-card {
            background: var(--bg-color);
            border: 1px solid #e8eaed;
            border-radius: 8px;
            padding: 24px;
            transition: box-shadow 0.2s;
        }
        
        .child-card:hover {
            box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
        }
        
        .child-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 16px;
        }
        
        .child-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #FF6B35;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            font-size: 18px;
        }
        
        .child-info h3 {
            font-size: 16px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 4px;
        }
        
        .child-info p {
            font-size: 13px;
            color: #5f6368;
            margin: 0;
        }
        
        .child-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-top: 16px;
        }
        
        .child-stat {
            text-align: center;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .child-stat-value {
            font-size: 18px;
            font-weight: 500;
            color: #202124;
        }
        
        .child-stat-label {
            font-size: 12px;
            color: #5f6368;
        }
        
        /* Badges */
        .badge {
            display: inline-block;
            padding: 4px 12px;
            font-size: 12px;
            font-weight: 500;
            border-radius: 12px;
            text-align: center;
        }
        
        .badge-warning {
            background: #fff3e0;
            color: #f57c00;
        }
        
        .badge-success {
            background: #e6f4ea;
            color: #137333;
        }
        
        .badge-danger {
            background: #fce8e6;
            color: #c5221f;
        }
        
        .badge-secondary {
            background: #f1f3f4;
            color: #5f6368;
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

        .table th {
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

            .dashboard-filter-panel { padding: 16px; margin-bottom: 18px; }
            .dashboard-filter-heading { margin-bottom: 15px; }
            .dashboard-filter-fields { grid-template-columns: 1fr; gap: 12px; }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
            }
            
            .stat-card {
                padding: 12px;
            }
            
            .stat-value {
                font-size: 20px;
            }
            
            .stat-label {
                font-size: 11px;
            }
            
            .children-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .child-card {
                padding: 12px;
            }
            
            .child-name {
                font-size: 16px;
            }
            
            .child-stat-label {
                font-size: 11px;
            }
            
            .child-stat-value {
                font-size: 14px;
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
            
            .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .table {
                font-size: 12px;
                min-width: 600px;
            }
            
            .table th,
            .table td {
                padding: 8px 10px;
            }
        }

        /* Material Symbols Styling */
        .material-symbols-outlined {
            font-size: 24px;
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        /* Icon colors */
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
    $active_page = 'dashboard';
    require_once 'includes/sidebar.php'; 
    ?>
    
    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">
            Welcome, <?php echo htmlspecialchars($parent_name); ?>
            <?php if ($school_name): ?>
                | <?php echo htmlspecialchars($school_name); ?>
            <?php endif; ?>
        </p>

        <form method="get" class="dashboard-filter-panel" id="dashboardFilterForm" aria-label="Filter dashboard by child and academic year">
            <div class="dashboard-filter-heading">
                <span class="dashboard-filter-heading-icon"><span class="material-symbols-outlined" aria-hidden="true">filter_list</span></span>
                <div class="dashboard-filter-heading-copy">
                    <h2>Filter your dashboard</h2>
                    <p>Choose a child and academic year to update the information below.</p>
                </div>
            </div>
            <div class="dashboard-filter-fields">
                <div class="dashboard-filter-group">
                    <label for="dashboardChildFilter">Child</label>
                    <div class="dashboard-filter-select-wrap">
                        <span class="material-symbols-outlined dashboard-filter-select-icon" aria-hidden="true">child_care</span>
                        <select class="dashboard-filter-select" id="dashboardChildFilter" name="child_id">
                            <option value="">All my children</option>
                            <?php foreach ($display_children as $child): ?>
                                <option value="<?php echo (int)$child['id']; ?>" <?php echo (string)$child['id'] === $selected_dashboard_child ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="material-symbols-outlined dashboard-filter-chevron" aria-hidden="true">expand_more</span>
                    </div>
                </div>
                <div class="dashboard-filter-group">
                    <label for="dashboardYearFilter">Academic year</label>
                    <div class="dashboard-filter-select-wrap">
                        <span class="material-symbols-outlined dashboard-filter-select-icon" aria-hidden="true">calendar_month</span>
                        <select class="dashboard-filter-select" id="dashboardYearFilter" name="year">
                            <?php foreach ($dashboard_year_options as $year_option): ?>
                                <option value="<?php echo (int)$year_option; ?>" <?php echo (int)$dashboard_year === (int)$year_option ? 'selected' : ''; ?>>
                                    <?php echo (int)$year_option === (int)$dashboard_year_context['current_year'] ? (int)$year_option . ' (current enrollment)' : (int)$year_option; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="material-symbols-outlined dashboard-filter-chevron" aria-hidden="true">expand_more</span>
                    </div>
                </div>
            </div>
        </form>
        
        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Children</div>
                <div class="stat-value"><?php echo $stats['total_children']; ?></div>
                <div class="stat-change">Enrolled</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Fees Due</div>
                <div class="stat-value">KES <?php echo number_format($stats['total_fees_due']); ?></div>
                <div class="stat-change <?php echo $stats['total_fees_due'] > 0 ? 'negative' : 'positive'; ?>">
                    <?php echo $stats['total_fees_due'] > 0 ? 'Outstanding' : 'Paid'; ?>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Attendance Rate</div>
                <div class="stat-value"><?php echo $stats['attendance_rate']; ?>%</div>
                <div class="stat-change positive">Academic year <?php echo (int)$dashboard_year; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Performance Records</div>
                <div class="stat-value"><?php echo $stats['performance_records']; ?></div>
                <div class="stat-change">Academic year <?php echo (int)$dashboard_year; ?></div>
            </div>
        </div>
        
        <!-- Quick Access -->
        <div class="card">
            <h2 class="card-title">Quick Access</h2>
            <div class="quick-access-grid">
                <a href="performance" class="quick-access-item">
                    <div class="quick-access-icon">
                        <span class="material-symbols-outlined">trending_up</span>
                    </div>
                    <div class="quick-access-label">Performance</div>
                </a>
                <a href="attendance" class="quick-access-item">
                    <div class="quick-access-icon">
                        <span class="material-symbols-outlined">fact_check</span>
                    </div>
                    <div class="quick-access-label">Attendance</div>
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
        
        <!-- Children Card -->
        <div class="card">
            <h2 class="card-title">My Children</h2>
            <?php if (empty($children)): ?>
                <p class="text-muted">No children enrolled yet.</p>
            <?php else: ?>
                <div class="children-grid">
                    <?php foreach ($children as $child): ?>
                        <div class="child-card">
                            <div class="child-header">
                                <div class="child-avatar">
                                    <?php echo strtoupper(substr($child['first_name'], 0, 1)); ?>
                                </div>
                                <div class="child-info">
                                    <h3><?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?></h3>
                                    <p><?php echo htmlspecialchars($child['admission_number']); ?></p>
                                    <p><?php echo htmlspecialchars($child['class_name'] ?? 'No Class'); ?> <?php echo htmlspecialchars($child['stream_name'] ?? ''); ?></p>
                                </div>
                            </div>
                            <div class="child-stats">
                                <div class="child-stat">
                                    <div class="child-stat-value">
                                        <?php 
                                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM attendance WHERE student_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
                                        $stmt->execute([$child['id']]);
                                        echo $stmt->fetch()['total'];
                                        ?>
                                    </div>
                                    <div class="child-stat-label">Attendance Days</div>
                                </div>
                                <div class="child-stat">
                                    <div class="child-stat-value">
                                        <?php 
                                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM academic_performance WHERE student_id = ? AND term = ? AND year = YEAR(CURDATE())");
                                        $stmt->execute([$child['id'], $current_term]);
                                        echo $stmt->fetch()['total'];
                                        ?>
                                    </div>
                                    <div class="child-stat-label">Performance Records</div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Library Books Card -->
        <div class="card">
            <h2 class="card-title">Library Books (My Children)</h2>
            <?php 
            $has_borrowings = false;
            if (!empty($children)) {
                foreach ($children as $child): 
                    if (!empty($child_borrowings[$child['id']])):
                        $has_borrowings = true;
            ?>
                <div style="margin-bottom: 32px;">
                    <h3 style="font-size: 16px; font-weight: 500; color: #202124; margin-bottom: 16px;">
                        <?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?> (<?php echo htmlspecialchars($child['admission_number']); ?>)
                    </h3>
                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Author</th>
                                    <th>ISBN</th>
                                    <th>Borrow Date</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($child_borrowings[$child['id']] as $borrowing): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($borrowing['title']); ?></td>
                                        <td><?php echo htmlspecialchars($borrowing['author']); ?></td>
                                        <td><?php echo htmlspecialchars($borrowing['isbn']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($borrowing['borrow_date'])); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($borrowing['due_date'])); ?></td>
                                        <td>
                                            <?php if ($borrowing['status'] == 'borrowed'): ?>
                                                <span class="badge badge-warning">Borrowed</span>
                                            <?php elseif ($borrowing['status'] == 'returned'): ?>
                                                <span class="badge badge-success">Returned</span>
                                            <?php elseif ($borrowing['status'] == 'lost'): ?>
                                                <span class="badge badge-danger">Lost</span>
                                            <?php elseif ($borrowing['status'] == 'overdue'): ?>
                                                <span class="badge badge-danger">Overdue</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary"><?php echo htmlspecialchars($borrowing['status']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php 
                    endif; 
                endforeach; 
            }
            ?>
            
            <?php if (!$has_borrowings): ?>
                <p class="text-muted">No library books borrowed by your children yet.</p>
            <?php endif; ?>
        </div>
        
        <!-- Recent Activity Card -->
        <div class="card">
            <h2 class="card-title">Recent Activity</h2>
            <div class="activity-list">
                <div style="display: flex; align-items: center; padding: 12px 0; border-bottom: 1px solid #e8eaed;">
                    <div style="width: 40px; height: 40px; border-radius: 50%; background: #e8f0fe; color: var(--primary-color); display: flex; align-items: center; justify-content: center; margin-right: 16px;">
                        <span class="material-symbols-outlined">fact_check</span>
                    </div>
                    <div style="flex: 1;">
                        <div style="font-size: 14px; color: #202124; margin-bottom: 4px;">Attendance records updated</div>
                        <div style="font-size: 12px; color: #5f6368;">Today</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; padding: 12px 0; border-bottom: 1px solid #e8eaed;">
                    <div style="width: 40px; height: 40px; border-radius: 50%; background: #e8f0fe; color: var(--primary-color); display: flex; align-items: center; justify-content: center; margin-right: 16px;">
                        <span class="material-symbols-outlined">trending_up</span>
                    </div>
                    <div style="flex: 1;">
                        <div style="font-size: 14px; color: #202124; margin-bottom: 4px;">Performance reports available</div>
                        <div style="font-size: 12px; color: #5f6368;">Yesterday</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; padding: 12px 0;">
                    <div style="width: 40px; height: 40px; border-radius: 50%; background: #e8f0fe; color: var(--primary-color); display: flex; align-items: center; justify-content: center; margin-right: 16px;">
                        <span class="material-symbols-outlined">payments</span>
                    </div>
                    <div style="flex: 1;">
                        <div style="font-size: 14px; color: #202124; margin-bottom: 4px;">Fee payment received</div>
                        <div style="font-size: 12px; color: #5f6368;">2 days ago</div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script>
        document.querySelectorAll('#dashboardFilterForm select').forEach(function (select) {
            select.addEventListener('change', function () {
                document.getElementById('dashboardFilterForm').requestSubmit();
            });
        });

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
