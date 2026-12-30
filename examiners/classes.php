<?php
// Classes View for Examiners (Read-Only for Exam Purposes)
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

// Fetch class statistics
$totalClasses = 0;
$totalStreams = 0;
$totalStudents = 0;
$totalCapacity = 0;

try {
    $stmt = $pdo->prepare("SELECT id, capacity FROM classes WHERE school_id = ?");
    $stmt->execute([$school_id]);
    $classes = $stmt->fetchAll();
    
    foreach ($classes as $class) {
        $totalClasses++;
        $totalCapacity += $class['capacity'];
        
        // Count streams for this class
        $streamStmt = $pdo->prepare("SELECT COUNT(*) as count FROM streams WHERE class_id = ?");
        $streamStmt->execute([$class['id']]);
        $streamCount = $streamStmt->fetch()['count'];
        $totalStreams += $streamCount;
        
        // Count students for this class
        $studentStmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE class_id = ?");
        $studentStmt->execute([$class['id']]);
        $studentCount = $studentStmt->fetch()['count'];
        $totalStudents += $studentCount;
    }
} catch (PDOException $e) {
    error_log("Failed to fetch class stats: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Classes - <?php echo htmlspecialchars($examiner_name); ?></title>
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
        body.examiner-classes-page .main-content .card,
        body.examiner-classes-page .main-content .card :not(button):not(.badge),
        body.examiner-classes-page .main-content #classStats > div,
        body.examiner-classes-page .main-content .table-responsive,
        body.examiner-classes-page .main-content table,
        body.examiner-classes-page .main-content thead,
        body.examiner-classes-page .main-content tbody,
        body.examiner-classes-page .main-content tr,
        body.examiner-classes-page .main-content th,
        body.examiner-classes-page .main-content td {
            background-color: #F0F4F9 !important;
        }
        body.examiner-classes-page .main-content .card,
        body.examiner-classes-page .main-content #classStats > div,
        body.examiner-classes-page .main-content table,
        body.examiner-classes-page .main-content th,
        body.examiner-classes-page .main-content td {
            border-color: #dadce0 !important;
        }
    </style>
</head>
<body class="examiner-classes-page">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <h1 class="page-title">Classes (View Only)</h1>
            
            <!-- Class Statistics -->
            <div id="classStats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 24px;">
                <div style="background: #e8f0fe; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #1967d2;"><?php echo $totalClasses; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Total Classes</div>
                </div>
                <div style="background: #e6f4ea; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #137333;"><?php echo $totalStreams; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Total Streams</div>
                </div>
                <div style="background: #fef7e0; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #b06000;"><?php echo $totalStudents; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Total Students</div>
                </div>
                <div style="background: #fce8e6; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #c5221f;"><?php echo $totalCapacity; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Total Capacity</div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-filter me-2"></i>Filter Classes
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Search</label>
                            <input type="text" class="form-control" id="searchClass" placeholder="Search by class name or level..." onkeyup="filterClasses()">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Level</label>
                            <select class="form-control" id="filterClassLevel" onchange="filterClasses()">
                                <option value="">All Levels</option>
                                <option value="Primary">Primary</option>
                                <option value="Secondary">Secondary</option>
                                <option value="College">College</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Capacity</label>
                            <select class="form-control" id="filterClassCapacity" onchange="filterClasses()">
                                <option value="">All Capacities</option>
                                <option value="low">Low (&lt;30)</option>
                                <option value="medium">Medium (30-50)</option>
                                <option value="high">High (&gt;50)</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-3">
                            <button class="btn btn-success w-100" onclick="exportClasses()">
                                <i class="fas fa-download me-2"></i> Export CSV
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-chalkboard me-2"></i>All Classes
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Class Name</th>
                                    <th>Level</th>
                                    <th>Capacity</th>
                                    <th>Streams</th>
                                    <th>Students</th>
                                </tr>
                            </thead>
                            <tbody id="classesTable">
                                <tr><td colspan="5" class="text-center">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>

        
        async function loadClasses() {
            try {
                const response = await fetch('api/classes.php');
                const data = await response.json();
                if (data.success) {
                    const tbody = document.getElementById('classesTable');
                    if (!Array.isArray(data.data) || data.data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="5" class="text-center">No classes found for this school.</td></tr>';
                        return;
                    }
                    tbody.innerHTML = data.data.map(cls => `
                        <tr>
                            <td>${cls.class_name}</td>
                            <td>${cls.class_level}</td>
                            <td>${cls.capacity}</td>
                            <td>${cls.stream_count || 0}</td>
                            <td>${cls.student_count}</td>
                        </tr>
                    `).join('');
                } else {
                    document.getElementById('classesTable').innerHTML = `<tr><td colspan="5" class="text-center">${data.error || 'Could not load classes.'}</td></tr>`;
                }
            } catch (error) {
                console.error('Error loading classes:', error);
                document.getElementById('classesTable').innerHTML = '<tr><td colspan="5" class="text-center">Could not load class records. Please refresh and try again.</td></tr>';
            }
        }
        
        // Filter classes
        function filterClasses() {
            const search = document.getElementById('searchClass').value.toLowerCase();
            const level = document.getElementById('filterClassLevel').value;
            const capacity = document.getElementById('filterClassCapacity').value;
            
            const rows = document.querySelectorAll('#classesTable tr');
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                if (cells.length === 0) return;
                
                const className = cells[0].textContent.toLowerCase();
                const classLevel = cells[1].textContent.toLowerCase();
                const capacityValue = parseInt(cells[2].textContent);
                
                const matchesSearch = className.includes(search) || classLevel.includes(search);
                const matchesLevel = !level || classLevel.includes(level.toLowerCase());
                
                let matchesCapacity = true;
                if (capacity === 'low') {
                    matchesCapacity = capacityValue < 30;
                } else if (capacity === 'medium') {
                    matchesCapacity = capacityValue >= 30 && capacityValue <= 50;
                } else if (capacity === 'high') {
                    matchesCapacity = capacityValue > 50;
                }
                
                row.style.display = (matchesSearch && matchesLevel && matchesCapacity) ? '' : 'none';
            });
        }
        
        // Export classes to CSV
        function exportClasses() {
            const rows = document.querySelectorAll('#classesTable tr');
            let csvContent = 'Class Name,Level,Capacity,Streams,Students\n';
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                if (cells.length === 0) return;
                
                const rowData = [
                    cells[0].textContent,
                    cells[1].textContent,
                    cells[2].textContent,
                    cells[3].textContent,
                    cells[4].textContent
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
            link.setAttribute('download', `classes_${timestamp}.csv`);
            link.style.visibility = 'hidden';
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        loadClasses();
    </script>
<?php require __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
