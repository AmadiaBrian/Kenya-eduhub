<?php
// Performance Tracking Page for Examiners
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

$enrollment_years = [];
try {
    $yearStmt = $pdo->prepare("SELECT DISTINCT ay.year
                               FROM academic_years ay
                               WHERE ay.school_id = ?
                                 AND EXISTS (
                                     SELECT 1 FROM student_enrollments se
                                     WHERE se.school_id = ay.school_id
                                       AND se.academic_year_id = ay.id
                                 )
                               ORDER BY ay.year DESC");
    $yearStmt->execute([$school_id]);
    $enrollment_years = array_map('intval', $yearStmt->fetchAll(PDO::FETCH_COLUMN));
} catch (PDOException $e) {
    error_log('Failed to fetch enrollment years for examiner performance: ' . $e->getMessage());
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Performance - <?php echo htmlspecialchars($examiner_name); ?></title>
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
        
        .page-title {
            font-size: 22px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 24px;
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
        
        .btn-primary {
            background: #FF6B35;
            border: none;
            border-radius: 12px;
            padding: 8px 16px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background: #e55a2b;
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
        
        .btn-secondary {
            background: #5f6368;
            border: none;
            border-radius: 12px;
            padding: 8px 16px;
            font-weight: 500;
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



        }
    </style>
    <style>body { background: #F0F4F9 !important; }</style>
    <link rel="stylesheet" href="includes/shell.css">
    <style>
        body.examiner-performance-page .main-content .card,
        body.examiner-performance-page .main-content .card :not(button):not(.badge),
        body.examiner-performance-page .main-content #performanceStats > div,
        body.examiner-performance-page .main-content .table-responsive,
        body.examiner-performance-page .main-content table,
        body.examiner-performance-page .main-content tbody,
        body.examiner-performance-page .main-content tr,
        body.examiner-performance-page .main-content td,
        body.examiner-performance-page .main-content input,
        body.examiner-performance-page .main-content select,
        body.examiner-performance-page .main-content textarea {
            background-color: #F0F4F9 !important;
        }
        body.examiner-performance-page .main-content .card,
        body.examiner-performance-page .main-content #performanceStats > div,
        body.examiner-performance-page .main-content table,
        body.examiner-performance-page .main-content th,
        body.examiner-performance-page .main-content td,
        body.examiner-performance-page .main-content input,
        body.examiner-performance-page .main-content select,
        body.examiner-performance-page .main-content textarea {
            border-color: #dadce0 !important;
        }
        body.examiner-performance-page .main-content table {
            width: max-content;
            min-width: 100%;
            table-layout: auto;
            border-collapse: collapse;
        }
        body.examiner-performance-page .main-content th {
            white-space: nowrap;
            background-color: #e8eaed !important;
            color: #3c4043 !important;
            border-bottom: 1px solid #c7cdd4 !important;
            font-weight: 600;
        }
        body.examiner-performance-page .main-content tbody tr:hover > td {
            background-color: #e8eaed !important;
        }
        body.examiner-performance-page .main-content .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
    </style>
</head>
<body class="examiner-performance-page">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <h1 class="page-title">Academic Performance</h1>
            
            <!-- Performance Statistics -->
            <div id="performanceStats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 24px;">
                <?php
                $totalRecords = 0;
                $averageMarks = 0;
                $highestGrade = 0;
                $totalStudents = 0;
                
                try {
                    $stmt = $pdo->prepare("SELECT pr.marks, pr.student_id FROM academic_performance pr JOIN students s ON pr.student_id = s.id WHERE s.school_id = ?");
                    $stmt->execute([$school_id]);
                    $records = $stmt->fetchAll();
                    
                    $studentIds = [];
                    $totalMarks = 0;
                    foreach ($records as $record) {
                        $totalRecords++;
                        $totalMarks += $record['marks'];
                        if (!in_array($record['student_id'], $studentIds)) {
                            $studentIds[] = $record['student_id'];
                        }
                        if ($record['marks'] > $highestGrade) {
                            $highestGrade = $record['marks'];
                        }
                    }
                    $totalStudents = count($studentIds);
                    $averageMarks = $totalRecords > 0 ? round($totalMarks / $totalRecords, 1) : 0;
                } catch (PDOException $e) {
                    error_log("Failed to fetch performance stats: " . $e->getMessage());
                }
                ?>
                <div style="background: #e8f0fe; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #1967d2;"><?php echo $totalRecords; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Total Records</div>
                </div>
                <div style="background: #e6f4ea; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #137333;"><?php echo $averageMarks; ?>%</div>
                    <div style="font-size: 12px; color: #5f6368;">Average Marks</div>
                </div>
                <div style="background: #fef7e0; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #b06000;"><?php echo $highestGrade; ?>%</div>
                    <div style="font-size: 12px; color: #5f6368;">Highest Grade</div>
                </div>
                <div style="background: #fce8e6; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #c5221f;"><?php echo $totalStudents; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Students Assessed</div>
                </div>
            </div>
            
            <!-- Quick Access -->
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title">Quick Access</h2>
                    <div class="quick-access-grid">
                        <a href="dashboard" class="quick-access-item">
                            <div class="quick-access-icon">
                                <i class="fas fa-home"></i>
                            </div>
                            <div class="quick-access-label">Dashboard</div>
                        </a>
                        <a href="subjects" class="quick-access-item">
                            <div class="quick-access-icon">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="quick-access-label">Subjects</div>
                        </a>
                        <a href="exam-types" class="quick-access-item">
                            <div class="quick-access-icon">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                            <div class="quick-access-label">Exam Types</div>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span>Performance Records</span>
                    <button class="btn btn-success" onclick="exportPerformance()">
                        <i class="fas fa-download me-2"></i> Export
                    </button>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <input type="text" class="form-control" id="searchPerformance" placeholder="Search by name or admission number" onkeyup="filterPerformanceRecords()">
                        </div>
                        <div class="col-md-2">
                            <select class="form-control" id="filterClass" onchange="filterPerformanceRecords()">
                                <option value="">All Classes</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-control" id="filterStream" onchange="filterPerformanceRecords()">
                                <option value="">All Streams</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-control" id="filterTerm" onchange="filterPerformanceRecords()">
                                <option value="">All Terms</option>
                                <option value="Term 1">Term 1</option>
                                <option value="Term 2">Term 2</option>
                                <option value="Term 3">Term 3</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-control" id="filterYear" onchange="filterPerformanceRecords()">
                                <option value="">All Years</option>
                                <?php foreach ($enrollment_years as $enrollment_year): ?>
                                    <option value="<?php echo $enrollment_year; ?>"><?php echo $enrollment_year; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-control" id="filterSubject" onchange="filterPerformanceRecords()">
                                <option value="">All Subjects</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <button class="btn btn-secondary" onclick="resetFilters()">
                                <i class="fas fa-undo"></i> Reset
                            </button>
                        </div>
                    </div>
                    <div id="performanceTableContainer">
                        <p class="text-center">Loading performance records...</p>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>

        
        let allPerformanceRecords = [];
        
        async function loadPerformanceRecords() {
            try {
                const [response, optionsResponse] = await Promise.all([
                    fetch('api/performance.php'),
                    fetch('api/students.php')
                ]);
                const data = await response.json();
                const optionsData = await optionsResponse.json();

                if (optionsData.success) {
                    populateClassFilter(optionsData.classes || []);
                    populateStreamFilter(optionsData.streams || []);
                }
                
                if (data.success && data.data.length > 0) {
                    allPerformanceRecords = data.data;
                    populateSubjectFilter(data.data);
                    filterPerformanceRecords();
                } else {
                    document.getElementById('performanceTableContainer').innerHTML = '<p class="text-center">No performance records found</p>';
                }
            } catch (error) {
                console.error('Error loading performance records:', error);
                document.getElementById('performanceTableContainer').innerHTML = '<p class="text-center">Error loading performance records</p>';
            }
        }
        
        function populateSubjectFilter(records) {
            const subjects = [...new Set(records.map(r => r.subject))];
            const subjectSelect = document.getElementById('filterSubject');
            subjectSelect.innerHTML = '<option value="">All Subjects</option>';
            subjects.forEach(subject => {
                subjectSelect.innerHTML += `<option value="${subject}">${subject}</option>`;
            });
        }
        
        function populateClassFilter(classes) {
            const classSelect = document.getElementById('filterClass');
            classSelect.innerHTML = '<option value="">All Classes</option>';
            classes.forEach(classItem => {
                classSelect.innerHTML += `<option value="${classItem.class_name}">${classItem.class_name}</option>`;
            });
        }
        
        function populateStreamFilter(streams) {
            const streamSelect = document.getElementById('filterStream');
            streamSelect.innerHTML = '<option value="">All Streams</option>';
            streams.forEach(stream => {
                const streamKey = `${stream.class_name}|${stream.stream_name}`;
                streamSelect.innerHTML += `<option value="${streamKey}">${stream.class_name} · ${stream.stream_name}</option>`;
            });
        }
        
        function filterPerformanceRecords() {
            const searchTerm = document.getElementById('searchPerformance').value.toLowerCase();
            const classFilter = document.getElementById('filterClass').value;
            const streamFilter = document.getElementById('filterStream').value;
            const termFilter = document.getElementById('filterTerm').value;
            const yearFilter = document.getElementById('filterYear').value;
            const subjectFilter = document.getElementById('filterSubject').value;
            
            const filtered = allPerformanceRecords.filter(record => {
                const matchesSearch = !searchTerm || 
                    record.admission_number.toLowerCase().includes(searchTerm) ||
                    `${record.first_name} ${record.last_name}`.toLowerCase().includes(searchTerm);
                
                const matchesClass = !classFilter || record.class_name === classFilter;
                const recordStreamKey = `${record.class_name || ''}|${record.stream_name || ''}`;
                const matchesStream = !streamFilter || recordStreamKey === streamFilter;
                const matchesTerm = !termFilter || record.term === termFilter;
                const matchesYear = !yearFilter || record.year == yearFilter;
                const matchesSubject = !subjectFilter || record.subject === subjectFilter;
                
                return matchesSearch && matchesClass && matchesStream && matchesTerm && matchesYear && matchesSubject;
            });
            
            const container = document.getElementById('performanceTableContainer');

            if (filtered.length > 0) {
                // Group by subject if no subject filter is applied
                if (!subjectFilter) {
                    const groupedBySubject = {};
                    filtered.forEach(record => {
                        const subjectName = record.subject || 'No Subject';
                        if (!groupedBySubject[subjectName]) {
                            groupedBySubject[subjectName] = [];
                        }
                        groupedBySubject[subjectName].push(record);
                    });

                    // Sort subjects alphabetically
                    const sortedSubjects = Object.keys(groupedBySubject).sort();

                    let html = '';
                    sortedSubjects.forEach(subjectName => {
                        html += `
                            <div style="margin-bottom: 30px;">
                                <h4 style="color: #FF6B35; margin-bottom: 15px; font-weight: 600;">
                                    <i class="fas fa-book"></i> ${subjectName}
                                </h4>
                                <div class="table-responsive" style="overflow-x: auto;">
                                    <table class="table" style="min-width: 800px;">
                                        <thead>
                                            <tr>
                                                <th>Rank</th>
                                                <th>Admission No</th>
                                                <th>Student Name</th>
                                                <th>Class</th>
                                                <th>Stream</th>
                                                <th>Term</th>
                                                <th>Year</th>
                                                <th>Marks</th>
                                                <th>Grade</th>
                                                <th>Remarks</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                        `;

                        // Sort records by marks descending for ranking
                        const sortedRecords = [...groupedBySubject[subjectName]].sort((a, b) => b.marks - a.marks);

                        sortedRecords.forEach((record, index) => {
                            html += `
                                <tr>
                                    <td><strong>#${index + 1}</strong></td>
                                    <td>${record.admission_number}</td>
                                    <td>${record.first_name} ${record.last_name}</td>
                                    <td>${record.class_name || '-'}</td>
                                    <td>${record.stream_name || '-'}</td>
                                    <td>${record.term}</td>
                                    <td>${record.year}</td>
                                    <td>${record.marks}</td>
                                    <td>${record.grade || '-'}</td>
                                    <td>${record.remarks || '-'}</td>
                                </tr>
                            `;
                        });

                        html += `
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                        `;
                    });
                    container.innerHTML = html;
                } else {
                    // Show single table when specific subject is selected
                    // Sort by marks descending for ranking
                    const sortedRecords = [...filtered].sort((a, b) => b.marks - a.marks);

                    container.innerHTML = `
                        <div class="table-responsive" style="overflow-x: auto;">
                            <table class="table" style="min-width: 800px;">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Admission No</th>
                                        <th>Student Name</th>
                                        <th>Class</th>
                                        <th>Stream</th>
                                        <th>Term</th>
                                        <th>Year</th>
                                        <th>Subject</th>
                                        <th>Marks</th>
                                        <th>Grade</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${sortedRecords.map((record, index) => `
                                        <tr>
                                            <td><strong>#${index + 1}</strong></td>
                                            <td>${record.admission_number}</td>
                                            <td>${record.first_name} ${record.last_name}</td>
                                            <td>${record.class_name || '-'}</td>
                                            <td>${record.stream_name || '-'}</td>
                                            <td>${record.term}</td>
                                            <td>${record.year}</td>
                                            <td>${record.subject}</td>
                                            <td>${record.marks}</td>
                                            <td>${record.grade || '-'}</td>
                                            <td>${record.remarks || '-'}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    `;
                }
            } else {
                container.innerHTML = '<p class="text-center">No matching records found</p>';
            }
        }
        
        function resetFilters() {
            document.getElementById('searchPerformance').value = '';
            document.getElementById('filterClass').value = '';
            document.getElementById('filterStream').value = '';
            document.getElementById('filterTerm').value = '';
            document.getElementById('filterYear').value = '';
            document.getElementById('filterSubject').value = '';
            filterPerformanceRecords();
        }
        
        // Export performance to CSV
        function exportPerformance() {
            const searchTerm = document.getElementById('searchPerformance').value.toLowerCase();
            const classFilter = document.getElementById('filterClass').value;
            const streamFilter = document.getElementById('filterStream').value;
            const termFilter = document.getElementById('filterTerm').value;
            const yearFilter = document.getElementById('filterYear').value;
            const subjectFilter = document.getElementById('filterSubject').value;
            
            const filtered = allPerformanceRecords.filter(record => {
                const matchesSearch = !searchTerm || 
                    record.admission_number.toLowerCase().includes(searchTerm) ||
                    `${record.first_name} ${record.last_name}`.toLowerCase().includes(searchTerm);
                
                const matchesClass = !classFilter || record.class_name === classFilter;
                const recordStreamKey = `${record.class_name || ''}|${record.stream_name || ''}`;
                const matchesStream = !streamFilter || recordStreamKey === streamFilter;
                const matchesTerm = !termFilter || record.term === termFilter;
                const matchesYear = !yearFilter || record.year == yearFilter;
                const matchesSubject = !subjectFilter || record.subject === subjectFilter;
                
                return matchesSearch && matchesClass && matchesStream && matchesTerm && matchesYear && matchesSubject;
            });
            
            let csvContent = 'Admission No,Student Name,Class,Stream,Term,Year,Subject,Marks,Grade,Remarks\n';
            
            filtered.forEach(record => {
                const rowData = [
                    record.admission_number,
                    `${record.first_name} ${record.last_name}`,
                    record.class_name || '-',
                    record.stream_name || '-',
                    record.term,
                    record.year,
                    record.subject,
                    record.marks,
                    record.grade || '-',
                    record.remarks || '-'
                ].map(field => {
                    let text = String(field).trim();
                    text = text.replace(/"/g, '""');
                    if (text.includes(',') || text.includes('"')) {
                        text = `"${text}"`;
                    }
                    return text;
                });
                
                csvContent += rowData.join(',') + '\n';
            });
            
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            
            const timestamp = new Date().toISOString().split('T')[0];
            link.setAttribute('href', url);
            link.setAttribute('download', `performance_${timestamp}.csv`);
            link.style.visibility = 'hidden';
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadPerformanceRecords();
        });
    </script>
<?php require __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
