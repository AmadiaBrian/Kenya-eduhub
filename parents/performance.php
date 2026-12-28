<?php
// Parent Performance Page
// Authentication is handled by index.php router
$parent_id = $_SESSION['parent_id'];
$parent_name = $_SESSION['parent_name'] ?? 'Parent';
$school_id = $_SESSION['school_id'];
$school_name = $_SESSION['school_name'] ?? '';

// Load calendar helpers
require_once __DIR__ . '/../includes/calendar_helpers.php';
require_once __DIR__ . '/includes/academic_year_filter.php';

// Get active term based on date ranges (ignoring holiday status)
$today = date('Y-m-d');
try {
    $stmt = $pdo->prepare("SELECT term_name FROM terms WHERE school_id = ? AND start_date <= ? AND end_date >= ? ORDER BY year DESC, term_number ASC LIMIT 1");
    $stmt->execute([$school_id, $today, $today]);
    $active_term_record = $stmt->fetch();
    $active_term = $active_term_record['term_name'] ?? null;
} catch (PDOException $e) {
    error_log("Failed to get active term by date: " . $e->getMessage());
    $active_term = null;
}

// If no active term (likely on holiday), find the nearest term to the holiday
if (!$active_term) {
    try {
        // Get current holiday
        $stmt = $pdo->prepare("SELECT * FROM holidays WHERE school_id = ? AND start_date <= ? AND end_date >= ? AND is_active = 1");
        $stmt->execute([$school_id, $today, $today]);
        $holiday = $stmt->fetch();
        
        if ($holiday) {
            // Find the term that ends closest to the holiday start (term before holiday)
            $stmt = $pdo->prepare("SELECT term_name, end_date, ABS(DATEDIFF(end_date, ?)) as distance 
                                   FROM terms 
                                   WHERE school_id = ? AND end_date <= ? 
                                   ORDER BY distance ASC 
                                   LIMIT 1");
            $stmt->execute([$holiday['start_date'], $school_id, $holiday['start_date']]);
            $term_before = $stmt->fetch();
            
            // Find the term that starts closest to the holiday end (term after holiday)
            $stmt = $pdo->prepare("SELECT term_name, start_date, ABS(DATEDIFF(start_date, ?)) as distance 
                                   FROM terms 
                                   WHERE school_id = ? AND start_date >= ? 
                                   ORDER BY distance ASC 
                                   LIMIT 1");
            $stmt->execute([$holiday['end_date'], $school_id, $holiday['end_date']]);
            $term_after = $stmt->fetch();
            
            // Choose the closer term
            if ($term_before && $term_after) {
                $distance_before = abs(strtotime($term_before['end_date']) - strtotime($holiday['start_date']));
                $distance_after = abs(strtotime($term_after['start_date']) - strtotime($holiday['end_date']));
                $active_term = ($distance_before < $distance_after) ? $term_before['term_name'] : $term_after['term_name'];
            } elseif ($term_before) {
                $active_term = $term_before['term_name'];
            } elseif ($term_after) {
                $active_term = $term_after['term_name'];
            }
        }
    } catch (PDOException $e) {
        error_log("Failed to find nearest term to holiday: " . $e->getMessage());
    }
}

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

// Use active term from calendar helpers (date-based), otherwise use first term
$current_term = $active_term ?? ($terms[0] ?? 'Term 1');

$selected_child_id = $_GET['child_id'] ?? null;
$view_mode = $_GET['view'] ?? 'children'; // 'children' or 'class'

// Get exam types for the school
$exam_types = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM exam_types WHERE school_id = ? AND is_active = 1 ORDER BY exam_type_name");
    $stmt->execute([$school_id]);
    $exam_types = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch exam types: " . $e->getMessage());
}

// Get grading scales for the school
$grading_scales = [];
try {
    $stmt = $pdo->prepare("SELECT gs.*, s.subject_name, s.id as subject_db_id, s.school_id as subject_school_id
                          FROM grading_scales gs
                          LEFT JOIN subjects s ON gs.subject_id = s.id
                          WHERE gs.school_id = ?
                          ORDER BY gs.subject_id, gs.min_score");
    $stmt->execute([$school_id]);
    $grading_scales = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch grading scales: " . $e->getMessage());
}

// Get filter parameters
$filter_term = $_GET['term'] ?? $current_term;
$filter_exam_type = $_GET['exam_type'] ?? '';
$filter_child_id = $_GET['child_id'] ?? '';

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

    $year_context_child = null;
    foreach ($children as $child) {
        if ($filter_child_id !== '' && (string)$child['id'] === (string)$filter_child_id) {
            $year_context_child = $child;
            break;
        }
    }
    $year_context_child = $year_context_child ?? ($children[0] ?? null);
    $year_context = $year_context_child
        ? parentStudentAcademicYearOptions($pdo, (int)$school_id, (int)$year_context_child['id'], $year_context_child['admission_date'] ?? null, (int)$current_year)
        : ['current_year' => (int)$current_year, 'years' => [(int)$current_year]];
    $year_options = $year_context['years'];
    $requested_year = filter_var($_GET['year'] ?? $year_context['current_year'], FILTER_VALIDATE_INT);
    $filter_year = in_array($requested_year, $year_options, true) ? $requested_year : $year_context['current_year'];
    $yearTermsStmt = $pdo->prepare("SELECT term_name FROM terms WHERE school_id = ? AND year = ? ORDER BY term_number");
    $yearTermsStmt->execute([$school_id, $filter_year]);
    $yearTerms = array_column($yearTermsStmt->fetchAll(PDO::FETCH_ASSOC), 'term_name');
    if ($yearTerms) {
        $terms = $yearTerms;
        if (!in_array($filter_term, $terms, true)) {
            $filter_term = $terms[0];
        }
    }
    
    error_log("Found " . count($children) . " children for parent");
    
    // Get performance data based on filters
    $performance_data = [];
    
    foreach ($children as $child) {
        // Skip if specific child selected and this is not that child
        if ($filter_child_id && $child['id'] != $filter_child_id) {
            continue;
        }

        $placementStmt = $pdo->prepare(
            "SELECT c.class_name, st.stream_name
             FROM academic_years ay
             JOIN student_enrollments se ON se.academic_year_id = ay.id AND se.school_id = ay.school_id
             LEFT JOIN classes c ON c.id = se.class_id
             LEFT JOIN streams st ON st.id = se.stream_id
             WHERE ay.school_id = ? AND ay.year = ? AND se.student_id = ? LIMIT 1"
        );
        $placementStmt->execute([$school_id, $filter_year, $child['id']]);
        $yearPlacement = $placementStmt->fetch(PDO::FETCH_ASSOC);
        if ($yearPlacement) {
            $child['class_name'] = $yearPlacement['class_name'] ?? $child['class_name'];
            $child['stream_name'] = $yearPlacement['stream_name'] ?? $child['stream_name'];
        }
        
        $query = "SELECT ap.*, et.exam_type_name, et.exam_type_code,
                            (SELECT gs.points FROM grading_scales gs
                            WHERE gs.school_id = ?
                            AND ap.marks BETWEEN gs.min_score AND gs.max_score
                            AND UPPER(ap.grade) = UPPER(gs.grade_name)
                            LIMIT 1) as grade_points
                   FROM academic_performance ap
                   LEFT JOIN exam_types et ON ap.exam_type_id = et.id
                   WHERE ap.student_id = ? AND ap.term = ? AND ap.year = ?";
        
        $params = [$school_id, $child['id'], $filter_term, $filter_year];
        
        if ($filter_exam_type) {
            $query .= " AND ap.exam_type_id = ?";
            $params[] = $filter_exam_type;
        }
        
        $query .= " ORDER BY ap.created_at DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $child_performance = $stmt->fetchAll();
        
        if (!empty($child_performance)) {
            $performance_data[$child['id']] = [
                'child' => $child,
                'performance' => $child_performance
            ];
        }
    }
    
    error_log("Total children with performance: " . count($performance_data));
    
} catch (PDOException $e) {
    error_log("Failed to fetch performance data: " . $e->getMessage());
    $children = [];
    $performance_data = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Performance - <?php echo htmlspecialchars($parent_name); ?></title>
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
        
        /* Filters */
        .filters {
            display: flex;
            gap: 16px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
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
        
        /* Table - PDF Document Style */
        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border: 2px solid #000;
            margin: 0;
            font-family: 'Times New Roman', Times, serif;
        }

        .table th,
        .table td {
            padding: 12px 16px;
            text-align: left;
            border: 2px solid #000;
        }

        .table th {
            background: #f0f0f0;
            font-weight: bold;
            color: #000;
            font-size: 13px;
            border-bottom: 2px solid #000;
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
        
        /* PDF Document Container */
        .pdf-document {
            background: var(--bg-color);
            border: none;
            padding: 0;
            margin-bottom: 25px;
            box-shadow: none;
            border-radius: 0;
        }

        .pdf-header {
            padding: 20px;
        }
        
        .pdf-header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }
        
        .pdf-title {
            font-family: 'Georgia', 'Times New Roman', serif;
            font-size: 22px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 8px;
            color: #1a1a1a;
            letter-spacing: 1px;
        }
        
        .pdf-subtitle {
            font-family: 'Georgia', 'Times New Roman', serif;
            font-size: 16px;
            color: #444;
            margin-bottom: 12px;
            font-weight: 500;
        }
        
        .pdf-info {
            font-family: 'Georgia', 'Times New Roman', serif;
            font-size: 13px;
            color: #666;
            font-style: italic;
        }
        
        .pdf-footer {
            text-align: center;
            border-top: 1px solid #ddd;
            padding-top: 15px;
            margin-top: 25px;
            font-family: 'Georgia', 'Times New Roman', serif;
            font-size: 11px;
            color: #888;
            font-style: italic;
        }
        
        .grade-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .grade-a { background: #e6f4ea; color: #137333; }
        .grade-b { background: #e8f0fe; color: #1967d2; }
        .grade-c { background: #fef7e0; color: #b06000; }
        .grade-d { background: #fce8e6; color: #c5221f; }
        .grade-e { background: #fce8e6; color: #c5221f; }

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
        
        .btn {
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid;
            background: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background: #e55a2b;
            border-color: #e55a2b;
            color: white;
        }
        
        .btn-outline {
            background: transparent;
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline:hover {
            background: #fff3e0;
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
                margin-left: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .filters {
                flex-direction: column;
                padding: 20px !important;
            }

            .card {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                border: none !important;
            }

            .card-title {
                padding: 20px !important;
            }

            .pdf-document {
                width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .pdf-header {
                padding: 20px !important;
                width: 100% !important;
            }

            .table-responsive {
                overflow-x: auto;
                margin: 0 !important;
                padding: 0 20px 20px 20px !important;
                width: 100% !important;
            }

            .table {
                width: 100% !important;
                width: 100%;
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
    </style>
</head>
<body class="dashboard-page">
    <!-- Header -->
    <?php require_once 'includes/header.php'; ?>
    
    <!-- Sidebar -->
    <?php 
    $active_page = 'performance';
    require_once 'includes/sidebar.php'; 
    ?>
    
    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <h1 class="page-title">Performance</h1>
        <p class="page-subtitle">
            View academic performance records
        </p>
        
        <div class="card" style="padding: 0;">
            <h2 class="card-title" style="padding: 20px;">Filter Performance Records</h2>
            <div class="filters" style="padding: 0 20px 20px 20px;">
                <div class="filter-group">
                    <label>Select Child</label>
                    <select class="form-control" id="childFilter" onchange="applyFilters()">
                        <option value="">All Children</option>
                        <?php foreach ($children as $child): ?>
                            <option value="<?php echo $child['id']; ?>" <?php echo $filter_child_id == $child['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Term</label>
                    <select class="form-control" id="termFilter" onchange="applyFilters()">
                        <?php foreach ($terms as $term): ?>
                            <option value="<?php echo htmlspecialchars($term); ?>" <?php echo $filter_term === $term ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($term); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Year</label>
                    <select class="form-control" id="yearFilter" onchange="applyFilters()">
                        <?php foreach ($year_options as $year_option): ?>
                            <option value="<?php echo (int)$year_option; ?>" <?php echo (int)$filter_year === (int)$year_option ? 'selected' : ''; ?>>
                                <?php echo (int)$year_option === (int)$year_context['current_year'] ? (int)$year_option . ' (current enrollment)' : (int)$year_option; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Exam Type</label>
                    <select class="form-control" id="examTypeFilter" onchange="applyFilters()">
                        <option value="">All Exam Types</option>
                        <?php foreach ($exam_types as $exam_type): ?>
                            <option value="<?php echo $exam_type['id']; ?>" <?php echo $filter_exam_type == $exam_type['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($exam_type['exam_type_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        
        <!-- Quick Access -->
        <div class="card" style="padding: 0;">
            <h2 class="card-title" style="padding: 20px;">Quick Access</h2>
            <div class="quick-access-grid" style="padding: 0 20px 20px 20px;">
                <a href="dashboard" class="quick-access-item">
                    <div class="quick-access-icon">
                        <span class="material-symbols-outlined">home</span>
                    </div>
                    <div class="quick-access-label">Dashboard</div>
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
        
        <?php if (empty($performance_data)): ?>
            <div class="card">
                <p class="text-muted">No performance records found for your children with the selected filters.</p>
            </div>
        <?php else: ?>
            <?php foreach ($performance_data as $child_id => $data): ?>
                <div class="pdf-document">
                    <div class="pdf-header">
                        <div class="pdf-title">Student Performance Report</div>
                        <div class="pdf-subtitle">
                            <?php echo htmlspecialchars($data['child']['first_name'] . ' ' . $data['child']['last_name']); ?>
                        </div>
                        <div class="pdf-info">
                            Class: <?php echo htmlspecialchars($data['child']['class_name'] ?? 'No Class'); ?> | 
                            Stream: <?php echo htmlspecialchars($data['child']['stream_name'] ?? 'No Stream'); ?> | 
                            Term: <?php echo htmlspecialchars($filter_term); ?> | 
                            Year: <?php echo htmlspecialchars($filter_year); ?>
                        </div>
                    </div>
                        
                        <?php 
                        // Check if there are multiple terms
                        $terms = array_unique(array_column($data['performance'], 'term'));
                        $hasMultipleTerms = count($terms) > 1;
                        
                        if ($hasMultipleTerms) {
                            // Group by term
                            $groupedByTerm = [];
                            foreach ($data['performance'] as $record) {
                                $term = $record['term'] ?? 'No Term';
                                if (!isset($groupedByTerm[$term])) {
                                    $groupedByTerm[$term] = [];
                                }
                                $groupedByTerm[$term][] = $record;
                            }
                            ksort($groupedByTerm); // Sort terms alphabetically
                        }
                        ?>
                        
                        <?php if ($hasMultipleTerms): ?>
                            <div style="display: flex; flex-direction: column; gap: 20px;">
                                <?php foreach ($groupedByTerm as $term => $records): ?>
                                    <div class="card" style="padding: 0;">
                                        <div class="card-header" style="background-color: #e8f0fe; font-weight: bold; padding: 20px;">
                                            <span class="material-symbols-outlined" style="font-size: 20px; vertical-align: middle;">calendar_month</span> <?php echo htmlspecialchars($term); ?> (<?php echo count($records); ?> records)
                                        </div>
                                        <div class="card-body" style="padding: 0 20px 20px 20px;">
                                            <div class="table-responsive" style="overflow-x: auto;">
                                                <table class="table" style="width: 100%;">
                                                    <thead>
                                                        <tr>
                                                            <th>Subject</th>
                                                            <th>Exam Type</th>
                                                            <th>Marks</th>
                                                            <th>Grade</th>
                                                            <th>Points</th>
                                                            <th>Remarks</th>
                                                            <th>Date</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($records as $record): ?>
                                                            <tr>
                                                                <td><?php echo htmlspecialchars($record['subject']); ?></td>
                                                                <td><?php echo htmlspecialchars($record['exam_type_name'] ?? '-'); ?></td>
                                                                <td><?php echo number_format($record['marks'], 2); ?></td>
                                                                <td>
                                                                    <span class="grade-badge <?php
                                                                        $grade = strtoupper($record['grade']);
                                                                        echo 'grade-' . strtolower($grade);
                                                                    ?>">
                                                                        <?php echo htmlspecialchars($grade); ?>
                                                                    </span>
                                                                </td>
                                                                <td><strong><?php echo $record['grade_points'] ?? '-'; ?></strong></td>
                                                                <td><?php echo htmlspecialchars($record['remarks'] ?? '-'); ?></td>
                                                                <td><?php echo date('M d, Y', strtotime($record['created_at'])); ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive" style="overflow-x: auto; padding: 0 20px 20px 20px;">
                                <table class="table" style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th>Subject</th>
                                            <th>Exam Type</th>
                                            <th>Marks</th>
                                            <th>Grade</th>
                                            <th>Points</th>
                                            <th>Remarks</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($data['performance'] as $record): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($record['subject']); ?></td>
                                                <td><?php echo htmlspecialchars($record['exam_type_name'] ?? '-'); ?></td>
                                                <td><?php echo number_format($record['marks'], 2); ?></td>
                                                <td>
                                                    <span class="grade-badge <?php
                                                        $grade = strtoupper($record['grade']);
                                                        echo 'grade-' . strtolower($grade);
                                                    ?>">
                                                        <?php echo htmlspecialchars($grade); ?>
                                                    </span>
                                                </td>
                                                <td><strong><?php echo $record['grade_points'] ?? '-'; ?></strong></td>
                                                <td><?php echo htmlspecialchars($record['remarks'] ?? '-'); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($record['created_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                        
                        <div class="pdf-footer">
                            Generated on <?php echo date('F d, Y g:i A'); ?> | Kenya EduHub Performance System
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
    </main>
    
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            sidebar.classList.toggle('collapsed');
            sidebar.classList.toggle('show');
            mainContent.classList.toggle('expanded');
        }
        
        function applyFilters() {
            const childId = document.getElementById('childFilter').value;
            const term = document.getElementById('termFilter').value;
            const year = document.getElementById('yearFilter').value;
            const examType = document.getElementById('examTypeFilter').value;
            
            let url = 'performance?';
            const params = [];
            
            if (childId) params.push('child_id=' + encodeURIComponent(childId));
            if (term) params.push('term=' + encodeURIComponent(term));
            if (year) params.push('year=' + encodeURIComponent(year));
            if (examType) params.push('exam_type=' + encodeURIComponent(examType));
            
            url += params.join('&');
            window.location.href = url;
        }
    </script>
    <script src="../assets/js/notifications.js"></script>
    </br>
    </br>
    <!-- Footer -->
    <?php require_once '../includes/copywrite.php'; ?>
</body>
</html>
