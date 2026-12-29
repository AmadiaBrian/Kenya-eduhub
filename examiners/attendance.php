<?php
// Attendance View for Examiners (Read-Only for Exam Purposes)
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

// Get selected filters
$selected_class = $_GET['class_id'] ?? '';
$selected_stream = $_GET['stream_id'] ?? '';
$selected_date = $_GET['date'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$selected_year = $_GET['year'] ?? '';
$selected_term_value = trim((string) ($_GET['term'] ?? ''));
$selected_term_year = '';
$selected_term_name = '';
if (preg_match('/^(\d{4})\|(.*)$/', $selected_term_value, $termParts)) {
    $selected_term_year = $termParts[1];
    $selected_term_name = $termParts[2];
}
$student_search = trim((string) ($_GET['student'] ?? ''));

$attendance_years = [];
$attendance_terms = [];
try {
    $stmt = $pdo->prepare("SELECT DISTINCT ay.year
                           FROM academic_years ay
                           WHERE ay.school_id = ?
                             AND EXISTS (
                                 SELECT 1 FROM student_enrollments se
                                 WHERE se.school_id = ay.school_id
                                   AND se.academic_year_id = ay.id
                             )
                           ORDER BY ay.year DESC");
    $stmt->execute([$school_id]);
    $attendance_years = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (PDOException $e) {
    error_log('Failed to fetch attendance years: ' . $e->getMessage());
}
try {
    $stmt = $pdo->prepare("SELECT year, term_name FROM terms WHERE school_id = ? ORDER BY year DESC, term_number");
    $stmt->execute([$school_id]);
    $attendance_terms = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Failed to fetch attendance terms: ' . $e->getMessage());
}

// Fetch attendance statistics
$totalRecords = 0;
$presentCount = 0;
$absentCount = 0;
$lateCount = 0;
$excusedCount = 0;

try {
    $stmt = $pdo->prepare("SELECT a.status FROM attendance a JOIN students s ON a.student_id = s.id WHERE s.school_id = ?");
    $stmt->execute([$school_id]);
    $records = $stmt->fetchAll();
    
    foreach ($records as $record) {
        $totalRecords++;
        if ($record['status'] === 'present') $presentCount++;
        if ($record['status'] === 'absent') $absentCount++;
        if ($record['status'] === 'late') $lateCount++;
        if ($record['status'] === 'excused') $excusedCount++;
    }
} catch (PDOException $e) {
    error_log("Failed to fetch attendance stats: " . $e->getMessage());
}

// Fetch attendance records based on filters
$attendance_records = [];
try {
    $query = "SELECT a.*, s.admission_number, s.first_name, s.last_name,
                     c.class_name, st.stream_name, YEAR(a.date) AS attendance_year, t.term_name
              FROM attendance a
              JOIN students s ON a.student_id = s.id
              LEFT JOIN academic_years ay ON ay.school_id = s.school_id AND ay.year = YEAR(a.date)
              LEFT JOIN student_enrollments se ON se.student_id = s.id AND se.school_id = s.school_id AND se.academic_year_id = ay.id
              LEFT JOIN classes c ON c.id = COALESCE(se.class_id, s.class_id)
              LEFT JOIN streams st ON st.id = COALESCE(se.stream_id, s.stream_id)
              LEFT JOIN terms t ON t.school_id = s.school_id AND t.year = YEAR(a.date) AND a.date BETWEEN t.start_date AND t.end_date
              WHERE s.school_id = ?";
    $params = [$school_id];
    
    if ($selected_class) {
        $query .= " AND COALESCE(se.class_id, s.class_id) = ?";
        $params[] = $selected_class;
    }
    
    if ($selected_stream) {
        $query .= " AND COALESCE(se.stream_id, s.stream_id) = ?";
        $params[] = $selected_stream;
    }

    if (ctype_digit((string) $selected_year)) {
        $query .= " AND YEAR(a.date) = ?";
        $params[] = (int) $selected_year;
    }
    if ($selected_term_year !== '' && $selected_term_name !== '') {
        $query .= " AND t.year = ? AND t.term_name = ?";
        $params[] = (int) $selected_term_year;
        $params[] = $selected_term_name;
    }
    if ($student_search !== '') {
        $query .= " AND (s.admission_number LIKE ? OR CONCAT_WS(' ', s.first_name, s.last_name) LIKE ?)";
        $searchLike = '%' . $student_search . '%';
        $params[] = $searchLike;
        $params[] = $searchLike;
    }
    
    // Filter by date range if specified
    if ($date_from) {
        $query .= " AND a.date >= ?";
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $query .= " AND a.date <= ?";
        $params[] = $date_to;
    }
    
    // If single date selected, filter by that date
    if ($selected_date && !$date_from && !$date_to) {
        $query .= " AND a.date = ?";
        $params[] = $selected_date;
    }
    
    $query .= " ORDER BY a.date DESC, s.admission_number LIMIT 200";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Failed to fetch attendance records: " . $e->getMessage());
    $attendance_records = [];
}

// Fetch classes for filters
try {
    $stmt = $pdo->prepare("SELECT id, class_name FROM classes WHERE school_id = ? ORDER BY class_name");
    $stmt->execute([$school_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $classes = [];
}

// Fetch streams for filters
try {
    $stmt = $pdo->prepare("SELECT s.id, s.stream_name, s.class_id, c.class_name 
                          FROM streams s 
                          LEFT JOIN classes c ON s.class_id = c.id 
                          WHERE c.school_id = ? 
                          ORDER BY c.class_name, s.stream_name");
    $stmt->execute([$school_id]);
    $all_streams = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $all_streams = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Attendance - <?php echo htmlspecialchars($examiner_name); ?></title>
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
        
        .card {
            background: var(--card-bg);
            border: none;
            border-radius: 12px;
            box-shadow: none;
            margin-bottom: 20px;
        }
        
        .card-header {
            background: var(--card-bg);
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
        
        .form-control {
            border: 1px solid rgba(0,0,0,0.04);
            border-radius: 12px;
            padding: 8px 12px;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(26,115,232,0.1);
        }
        
        .btn-success {
            background: #1e8e3e;
            border: none;
            border-radius: 12px;
            padding: 8px 16px;
            font-weight: 500;
        }
        
        .btn-success:hover {
            background: #137333;
        }
        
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
        
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .bg-success {
            background: #e6f4ea;
            color: #137333;
        }
        
        .bg-danger {
            background: #fce8e6;
            color: #c5221f;
        }
        
        .bg-warning {
            background: #fef7e0;
            color: #b06000;
        }
        
        .bg-info {
            background: #e8f0fe;
            color: #1967d2;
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
<body class="examiner-attendance-page">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <h1 class="page-title">Attendance Records (View Only)</h1>
            
            <!-- Attendance Statistics -->
            <div id="attendanceStats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 24px;">
                <div style="background: #e8f0fe; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #1967d2;"><?php echo $totalRecords; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Total Records</div>
                    <p class="attendance-stat-help">All attendance entries for this school.</p>
                </div>
                <div style="background: #e6f4ea; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #137333;"><?php echo $presentCount; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Present</div>
                    <p class="attendance-stat-help">Entries marked present.</p>
                </div>
                <div style="background: #fce8e6; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #c5221f;"><?php echo $absentCount; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Absent</div>
                    <p class="attendance-stat-help">Entries marked absent.</p>
                </div>
                <div style="background: #fef7e0; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #b06000;"><?php echo $lateCount; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Late</div>
                    <p class="attendance-stat-help">Entries marked late.</p>
                </div>
                <div style="background: #f1f3f4; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #5f6368;"><?php echo $excusedCount; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Excused</div>
                    <p class="attendance-stat-help">Entries with an excused absence.</p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-filter me-2"></i>Search and Filter Attendance
                </div>
                <div class="card-body">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label" for="attendanceStudentFilter">Student</label>
                            <input type="search" name="student" id="attendanceStudentFilter" class="form-control" value="<?php echo htmlspecialchars($student_search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Name or admission number" onchange="this.form.submit()">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Class</label>
                            <select name="class_id" id="classSelect" class="form-control" onchange="updateStreams(); this.form.submit()">
                                <option value="">All Classes</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo $class['id']; ?>" <?php echo $selected_class == $class['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['class_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Stream</label>
                            <select name="stream_id" id="streamSelect" class="form-control" onchange="this.form.submit()">
                                <option value="">All Streams</option>
                                <?php if ($selected_class): ?>
                                    <?php 
                                    $class_streams = array_filter($all_streams, fn($s) => $s['class_id'] == $selected_class);
                                    foreach ($class_streams as $stream): ?>
                                        <option value="<?php echo $stream['id']; ?>" <?php echo $selected_stream == $stream['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($stream['stream_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="attendanceYearFilter">Year</label>
                            <select name="year" id="attendanceYearFilter" class="form-control" onchange="this.form.submit()">
                                <option value="">All years</option>
                                <?php foreach ($attendance_years as $attendance_year): ?>
                                    <option value="<?php echo $attendance_year; ?>" <?php echo (string) $selected_year === (string) $attendance_year ? 'selected' : ''; ?>><?php echo $attendance_year; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="attendanceTermFilter">Term</label>
                            <select name="term" id="attendanceTermFilter" class="form-control" onchange="this.form.submit()">
                                <option value="">All terms</option>
                                <?php foreach ($attendance_terms as $attendance_term): ?>
                                    <?php $termValue = $attendance_term['year'] . '|' . $attendance_term['term_name']; ?>
                                    <option value="<?php echo htmlspecialchars($termValue, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $selected_term_value === $termValue ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($attendance_term['year'] . ' · ' . $attendance_term['term_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Date</label>
                            <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($selected_date); ?>" onchange="this.form.submit()">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">From</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>" onchange="this.form.submit()">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">To</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>" onchange="this.form.submit()">
                        </div>
                    </form>
                </div>
            </div>

            <!-- Attendance Records Table -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-calendar-check me-2"></i>Attendance Records
                </div>
                <div class="card-body">
                    <?php if (!empty($attendance_records)): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Adm No</th>
                                    <th>Student Name</th>
                                    <th>Class</th>
                                    <th>Stream</th>
                                    <th>Status</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance_records as $record): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($record['date']); ?></td>
                                    <td><?php echo htmlspecialchars($record['admission_number']); ?></td>
                                    <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['stream_name'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge 
                                            <?php 
                                            echo match($record['status']) {
                                                'present' => 'bg-success',
                                                'absent' => 'bg-danger',
                                                'late' => 'bg-warning',
                                                'excused' => 'bg-info',
                                                default => 'bg-secondary'
                                            };
                                            ?>">
                                            <?php echo ucfirst(htmlspecialchars($record['status'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['remarks'] ?? '-'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted mt-2">Showing last 200 records. Use date filters to narrow down results.</p>
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No attendance records found for the selected filters.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Store all streams data for dynamic filtering
        const allStreamsData = <?php echo json_encode($all_streams); ?>;


        function updateStreams() {
            const classSelect = document.getElementById('classSelect');
            const streamSelect = document.getElementById('streamSelect');
            const selectedClass = classSelect.value;
            
            // Clear current options
            streamSelect.innerHTML = '<option value="">All Streams</option>';
            
            if (selectedClass) {
                // Filter streams for selected class
                const classStreams = allStreamsData.filter(s => s.class_id == selectedClass);
                classStreams.forEach(stream => {
                    const option = document.createElement('option');
                    option.value = stream.id;
                    option.textContent = stream.stream_name;
                    streamSelect.appendChild(option);
                });
            } else {
                // Show all streams grouped by class
                const groupedStreams = {};
                allStreamsData.forEach(stream => {
                    if (!groupedStreams[stream.class_name]) {
                        groupedStreams[stream.class_name] = [];
                    }
                    groupedStreams[stream.class_name].push(stream);
                });
                
                for (const className in groupedStreams) {
                    const optgroup = document.createElement('optgroup');
                    optgroup.label = className;
                    groupedStreams[className].forEach(stream => {
                        const option = document.createElement('option');
                        option.value = stream.id;
                        option.textContent = stream.stream_name;
                        optgroup.appendChild(option);
                    });
                    streamSelect.appendChild(optgroup);
                }
            }
        }
    </script>
<?php require __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
