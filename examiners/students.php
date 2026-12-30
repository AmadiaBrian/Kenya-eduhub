<?php
// Students Management Page for Examiners (Read-Only for Exam Purposes)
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

// Get school admission prefix
try {
    $stmt = $pdo->prepare("SELECT admission_prefix FROM schools WHERE id = ?");
    $stmt->execute([$school_id]);
    $school = $stmt->fetch();
    $admission_prefix = $school['admission_prefix'] ?? '';
} catch (PDOException $e) {
    error_log("Failed to fetch school prefix: " . $e->getMessage());
    $admission_prefix = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Students - <?php echo htmlspecialchars($examiner_name); ?></title>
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



        }
    </style>
    <style>body { background: #F0F4F9 !important; }</style>
    <link rel="stylesheet" href="includes/shell.css">
    <style>
        body.examiner-students-page .main-content .card,
        body.examiner-students-page .main-content .card :not(button):not(.badge),
        body.examiner-students-page .main-content #studentStats > div,
        body.examiner-students-page .main-content .table-responsive,
        body.examiner-students-page .main-content table,
        body.examiner-students-page .main-content thead,
        body.examiner-students-page .main-content tbody,
        body.examiner-students-page .main-content tr,
        body.examiner-students-page .main-content th,
        body.examiner-students-page .main-content td,
        body.examiner-students-page .main-content input,
        body.examiner-students-page .main-content select,
        body.examiner-students-page .main-content textarea {
            background-color: #F0F4F9 !important;
        }
        body.examiner-students-page .main-content .card,
        body.examiner-students-page .main-content #studentStats > div,
        body.examiner-students-page .main-content table,
        body.examiner-students-page .main-content th,
        body.examiner-students-page .main-content td,
        body.examiner-students-page .main-content input,
        body.examiner-students-page .main-content select,
        body.examiner-students-page .main-content textarea {
            border-color: #dadce0 !important;
        }
    </style>
</head>
<body class="examiner-students-page">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <h1 class="page-title">Students (View Only)</h1>
            
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-filter me-2"></i>Filter Students
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Search</label>
                            <input type="text" class="form-control" id="searchStudent" placeholder="Search by name or admission number..." onkeyup="filterStudents()">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Gender</label>
                            <select class="form-control" id="filterGender" onchange="filterStudents()">
                                <option value="">All Genders</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Status</label>
                            <select class="form-control" id="filterStatus" onchange="filterStudents()">
                                <option value="">All Status</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="transferred">Transferred</option>
                                <option value="graduated">Graduated</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Class</label>
                            <select class="form-control" id="filterClass" onchange="filterStudents()">
                                <option value="">All Classes</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Stream</label>
                            <select class="form-control" id="filterStream" onchange="filterStudents()">
                                <option value="">All Streams</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-3">
                            <button class="btn btn-success w-100" onclick="exportStudents()">
                                <i class="fas fa-download me-2"></i> Export CSV
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-users me-2"></i>All Students
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Admission No</th>
                                    <th>Name</th>
                                    <th>Gender</th>
                                    <th>Class</th>
                                    <th>Stream</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="studentsTable">
                                <tr><td colspan="6" class="text-center">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>

        
        // Load students
        async function loadStudents() {
            try {
                const response = await fetch('api/students.php');
                const data = await response.json();
                if (data.success) {
                    const tbody = document.getElementById('studentsTable');
                    if (!Array.isArray(data.data) || data.data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="6" class="text-center">No students found for this school.</td></tr>';
                        return;
                    }
                    tbody.innerHTML = data.data.map(student => {
                        return `
                        <tr data-class-id="${student.class_id || ''}" data-stream-id="${student.stream_id || ''}">
                            <td>${student.admission_number}</td>
                            <td>${student.first_name} ${student.last_name}</td>
                            <td>${student.gender}</td>
                            <td>${student.class_name || '-'}</td>
                            <td>${student.stream_name || '-'}</td>
                            <td><span class="badge badge-${student.status}">${student.status}</span></td>
                        </tr>
                    `}).join('');
                } else {
                    document.getElementById('studentsTable').innerHTML = `<tr><td colspan="6" class="text-center">${data.error || 'Could not load students.'}</td></tr>`;
                }
            } catch (error) {
                console.error('Error loading students:', error);
                document.getElementById('studentsTable').innerHTML = '<tr><td colspan="6" class="text-center">Could not load student records. Please refresh and try again.</td></tr>';
            }
        }
        
        // Load dropdowns
        async function loadDropdowns() {
            try {
                const response = await fetch('api/students.php');
                const data = await response.json();
                if (data.success) {
                    const classes = data.classes || [];
                    document.getElementById('filterClass').innerHTML = '<option value="">All Classes</option>' + classes.map(cls => `<option value="${cls.id}">${cls.class_name}${cls.class_level ? ` (${cls.class_level})` : ''}</option>`).join('');
                    const streamOptions = (data.streams || []).map(stream => `<option value="${stream.id}" data-class-id="${stream.class_id}">${stream.class_name} · ${stream.stream_name}</option>`).join('');
                    document.getElementById('filterStream').innerHTML = '<option value="">All Streams</option>' + streamOptions;
                }
            } catch (error) {
                console.error('Error loading dropdowns:', error);
            }
        }
        
        // Load streams based on class
        document.getElementById('filterClass').addEventListener('change', async function() {
            const classId = this.value;
            if (classId) {
                try {
                    const response = await fetch('api/students.php');
                    const data = await response.json();
                    if (data.success) {
                        const streams = (data.streams || []).filter(stream => String(stream.class_id) === String(classId));
                        const options = streams.map(stream => `<option value="${stream.id}">${stream.stream_name}</option>`).join('');
                        document.getElementById('filterStream').innerHTML = '<option value="">All Streams</option>' + options;
                    }
                } catch (error) {
                    console.error('Error loading streams:', error);
                }
            } else {
                document.getElementById('filterStream').innerHTML = '<option value="">All Streams</option>';
            }
        });
        
        // Filter students
        function filterStudents() {
            const search = document.getElementById('searchStudent').value.toLowerCase();
            const gender = document.getElementById('filterGender').value;
            const status = document.getElementById('filterStatus').value;
            const classId = document.getElementById('filterClass').value;
            const streamId = document.getElementById('filterStream').value;
            
            const rows = document.querySelectorAll('#studentsTable tr');
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                if (cells.length === 0) return;
                
                const admission = cells[0].textContent.toLowerCase();
                const name = cells[1].textContent.toLowerCase();
                const rowGender = cells[2].textContent;
                const rowClass = row.dataset.classId || '';
                const rowStream = row.dataset.streamId || '';
                const rowStatus = cells[5].textContent.toLowerCase();
                
                const matchesSearch = admission.includes(search) || name.includes(search);
                const matchesGender = !gender || rowGender === gender;
                const matchesStatus = !status || rowStatus.includes(status.toLowerCase());
                const matchesClass = !classId || rowClass === classId;
                const matchesStream = !streamId || rowStream === streamId;
                
                row.style.display = (matchesSearch && matchesGender && matchesStatus && matchesClass && matchesStream) ? '' : 'none';
            });
        }
        
        // Export students to CSV
        function exportStudents() {
            const rows = document.querySelectorAll('#studentsTable tr');
            let csvContent = 'Admission Number,Name,Gender,Class,Stream,Status\n';
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                if (cells.length === 0) return;
                
                const rowData = [
                    cells[0].textContent,
                    cells[1].textContent,
                    cells[2].textContent,
                    cells[3].textContent,
                    cells[4].textContent,
                    cells[5].textContent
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
            link.setAttribute('download', `students_${timestamp}.csv`);
            link.style.visibility = 'hidden';
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        loadStudents();
        loadDropdowns();
    </script>
<?php require __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
