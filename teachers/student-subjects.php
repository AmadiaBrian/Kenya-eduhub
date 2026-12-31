<?php
// Student Subjects Assignment Page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';

// Authentication check
if (!isset($_SESSION['teacher_id']) && !isset($_SESSION['school_id'])) {
    header('Location: ../index.php?route=login');
    exit;
}

$teacher_id = $_SESSION['teacher_id'] ?? null;
$school_id = $_SESSION['school_id'] ?? null;
$teacher_name = $_SESSION['teacher_name'] ?? 'Teacher';
$teacher_class_id = $_SESSION['class_id'] ?? null;
$teacher_stream_id = $_SESSION['stream_id'] ?? null;

// Check if teacher has an assigned class
if (!$teacher_class_id) {
    echo "<!DOCTYPE html><html><head><title>No Class Assigned</title></head><body>";
    echo "<h1>No Class Assigned</h1>";
    echo "<p>You have not been assigned to any class yet. Please contact the school administrator.</p>";
    echo "<a href='dashboard'>Return to Dashboard</a>";
    echo "</body></html>";
    exit;
}

// Fetch students - only from teacher's assigned class
$students = [];
try {
    if ($school_id && $teacher_class_id) {
        $query = "SELECT s.*, c.class_name, st.stream_name
                  FROM students s
                  LEFT JOIN classes c ON s.class_id = c.id
                  LEFT JOIN streams st ON s.stream_id = st.id
                  WHERE s.school_id = ? AND s.class_id = ?";
        $params = [$school_id, $teacher_class_id];

        if ($teacher_stream_id) {
            $query .= " AND s.stream_id = ?";
            $params[] = $teacher_stream_id;
        }

        $query .= " ORDER BY s.first_name, s.last_name";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $students = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log("Failed to fetch students: " . $e->getMessage());
}

// Fetch subjects
$subjects = [];
try {
    if ($school_id) {
        $stmt = $pdo->prepare("SELECT s.*, sc.category_name FROM subjects s
                               LEFT JOIN subject_categories sc ON s.category_id = sc.id
                               WHERE s.school_id = ? AND s.status = 'active' ORDER BY s.subject_name");
        $stmt->execute([$school_id]);
        $subjects = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log("Failed to fetch subjects: " . $e->getMessage());
}

// Fetch classes - only teacher's assigned class
$classes = [];
try {
    if ($school_id && $_SESSION['class_id']) {
        $stmt = $pdo->prepare("SELECT * FROM classes WHERE school_id = ? AND id = ?");
        $stmt->execute([$school_id, $_SESSION['class_id']]);
        $classes = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log("Failed to fetch classes: " . $e->getMessage());
}

// Fetch streams - if teacher has stream, show only that; otherwise show all streams for the class
$streams = [];
try {
    if ($teacher_class_id) {
        if ($teacher_stream_id) {
            // Teacher assigned to specific stream - show only that stream
            $stmt = $pdo->prepare("SELECT * FROM streams WHERE id = ? AND class_id = ?");
            $stmt->execute([$teacher_stream_id, $teacher_class_id]);
            $streams = $stmt->fetchAll();
        } else {
            // Teacher assigned to class only - show all streams for that class
            $stmt = $pdo->prepare("SELECT * FROM streams WHERE class_id = ?");
            $stmt->execute([$teacher_class_id]);
            $streams = $stmt->fetchAll();
        }
    }
} catch (PDOException $e) {
    error_log("Failed to fetch streams: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Student Subjects - <?php echo htmlspecialchars($teacher_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <style>
        body {
            background: #F0F4F9;
            font-family: 'Google Sans', 'Roboto', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 14px;
            color: #202124;
        }

        .page-title {
            font-size: 22px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 24px;
            text-align: center;
        }

        .card {
            background: #F0F4F9;
            border: 1px solid #dadce0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            width: 100%;
            max-width: 100%;
        }

        /* Material Symbols styling */
        .material-symbols-outlined {
            font-size: 20px;
            vertical-align: middle;
            color: #5f6368;
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .card-body {
            padding: 0;
        }

        .card-title {
            font-size: 18px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 16px;
            text-align: center;
        }

        .form-control {
            border: 1px solid #dadce0;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 14px;
            background: #F0F4F9;
        }

        .form-control:focus {
            border-color: #FF6B35;
            box-shadow: 0 0 0 2px rgba(255, 107, 53, 0.2);
        }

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

        .btn-success {
            background: #1e8e3e;
            color: white;
        }

        .btn-success:hover {
            background: #137333;
        }

        .btn-danger {
            background: #d93025;
            color: white;
        }

        .btn-danger:hover {
            background: #b92b20;
        }

        .btn-action {
            background: transparent;
            color: #5f6368;
            border: none;
            padding: 4px 8px;
        }

        .btn-action:hover {
            background: #e8eaed;
            color: #202124;
        }

        .btn-action .material-symbols-outlined {
            color: #5f6368;
        }

        .btn-action:hover .material-symbols-outlined {
            color: #202124;
        }

        .table {
            border-collapse: collapse;
            background: white;
            border: 2px solid #000;
            width: 100%;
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
            margin: 0;
            padding: 0;
        }

        .checkbox-cell {
            text-align: center;
            width: 50px;
        }

        .checkbox-cell input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .alert {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            z-index: 9999;
            min-width: 300px;
            animation: slideIn 0.3s ease;
        }

        .alert-success {
            background: #1e8e3e;
            color: white;
        }

        .alert-error {
            background: #d93025;
            color: white;
        }

        .alert-warning {
            background: #f9ab00;
            color: #202124;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .teacher-subject-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        @media (max-width: 768px) {
            #mainContent {
                padding: 20px 14px 24px;
            }

            .page-title {
                font-size: 20px;
                text-align: left;
                margin-bottom: 16px;
            }

            .card {
                padding: 15px 12px;
                margin-bottom: 14px;
            }

            .card-title {
                font-size: 16px;
                text-align: left;
                margin-bottom: 14px;
            }

            #assignmentForm .row {
                row-gap: 12px;
            }

            #assignmentForm .form-label {
                margin-bottom: 5px;
                font-size: 13px;
            }

            #assignmentForm .form-control,
            #editStudentSubjectsModal .form-control {
                min-height: 44px;
                width: 100%;
            }

            .teacher-subject-actions {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
                margin-bottom: 0 !important;
            }

            .teacher-subject-actions .btn {
                min-height: 44px;
                width: 100%;
                padding: 9px 10px;
                display: inline-flex;
                justify-content: center;
                align-items: center;
                line-height: 1.25;
            }

            .teacher-subject-actions .btn:nth-child(3),
            .teacher-subject-actions .btn:nth-child(4) {
                grid-column: 1 / -1;
            }

            .teacher-subject-actions .material-symbols-outlined {
                flex: 0 0 auto;
                margin-right: 5px !important;
            }

            .table-responsive {
                overflow: visible;
            }

            .table-responsive > .table {
                display: block;
                width: 100%;
                border: 0;
                background: transparent;
                font-family: inherit;
            }

            .table thead {
                position: absolute;
                width: 1px;
                height: 1px;
                padding: 0;
                margin: -1px;
                overflow: hidden;
                clip: rect(0, 0, 0, 0);
                white-space: nowrap;
                border: 0;
            }

            .table tbody {
                display: block;
                width: 100%;
            }

            .table tbody tr {
                display: block;
                position: relative;
                width: 100%;
                margin: 0 0 12px;
                padding: 8px 10px;
                border: 1px solid #dadce0;
                border-radius: 12px;
                background: #F0F4F9;
            }

            .table tbody tr:nth-child(even),
            .table tbody tr:hover {
                background: #F0F4F9;
            }

            .table tbody td {
                display: grid;
                grid-template-columns: minmax(104px, 36%) minmax(0, 1fr);
                align-items: start;
                gap: 8px;
                width: 100%;
                padding: 9px 2px;
                border: 0;
                border-bottom: 1px solid #e5e8eb;
                color: #202124;
                font: 14px/1.4 Roboto, Arial, sans-serif;
                overflow-wrap: anywhere;
                text-align: left;
            }

            .table tbody td::before {
                content: attr(data-label);
                color: #5f6368;
                font-size: 12px;
                font-weight: 500;
            }

            .table tbody td.checkbox-cell {
                display: flex;
                width: auto;
                min-height: 38px;
                align-items: center;
                justify-content: flex-end;
                padding: 0 2px 6px;
                border-bottom: 1px solid #e5e8eb;
            }

            .table tbody td.checkbox-cell::before {
                content: 'Select student';
                margin-right: auto;
            }

            .table tbody td:last-child {
                border-bottom: 0;
            }

            .table tbody td:last-child .btn-action {
                justify-self: end;
                width: 40px;
                height: 40px;
                padding: 6px;
                border-radius: 50%;
            }

            .alert {
                top: 72px;
                left: 12px;
                right: 12px;
                min-width: 0;
                width: auto;
                padding: 12px 14px;
            }

            #editStudentSubjectsModal .modal-dialog {
                margin: 12px;
            }

            #editStudentSubjectsModal .modal-footer {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }

            #editStudentSubjectsModal .modal-footer .btn {
                width: 100%;
                padding: 10px 8px;
            }
        }

        @media (max-width: 380px) {
            .teacher-subject-actions {
                grid-template-columns: 1fr;
            }

            .teacher-subject-actions .btn:nth-child(3),
            .teacher-subject-actions .btn:nth-child(4) {
                grid-column: auto;
            }

            .table tbody td {
                grid-template-columns: minmax(88px, 34%) minmax(0, 1fr);
                gap: 6px;
                font-size: 13px;
            }
        }


    </style>
</head>
<body class="login-page">
    <?php require_once 'includes/header.php'; ?>
    <?php $active_page = 'student-subjects'; require_once 'includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <h1 class="page-title">Student Subject Assignments</h1>
        
        <div class="card">
            <h2 class="card-title">Assign Subjects to Students</h2>
            
            <form id="assignmentForm">
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label class="form-label">Filter by Class</label>
                        <select class="form-control" id="filterClass" onchange="filterStudents()">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Filter by Stream</label>
                        <select class="form-control" id="filterStream" onchange="filterStudents()">
                            <option value="">All Streams</option>
                            <?php foreach ($streams as $stream): ?>
                                <option value="<?php echo $stream['id']; ?>"><?php echo htmlspecialchars($stream['stream_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Select Subject</label>
                        <select class="form-control" id="selectSubject" required>
                            <option value="">Select Subject</option>
                            <?php if (empty($subjects)): ?>
                                <option value="" disabled>No active subjects available. Please add subjects in the school portal.</option>
                            <?php else: ?>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>"><?php echo htmlspecialchars($subject['subject_name']); ?> <?php echo $subject['category_name'] ? '(' . htmlspecialchars($subject['category_name']) . ')' : ''; ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                
                <div class="mb-3 teacher-subject-actions">
                    <button type="button" class="btn btn-primary" onclick="selectAllStudents()">
                        <span class="material-symbols-outlined me-2">select_all</span> Select All Students
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="deselectAllStudents()">
                        <span class="material-symbols-outlined me-2">deselect</span> Deselect All
                    </button>
                    <button type="button" class="btn btn-warning" onclick="autoAssignCompulsory()">
                        <span class="material-symbols-outlined me-2">auto_awesome</span> Auto-Assign Compulsory Subjects
                    </button>
                    <button type="submit" class="btn btn-success">
                        <span class="material-symbols-outlined me-2">save</span> Save Assignments
                    </button>
                </div>
            </form>
        </div>
        
        <div class="card">
            <h2 class="card-title">Students</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th class="checkbox-cell"><input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll()"></th>
                            <th>Admission No</th>
                            <th>Student Name</th>
                            <th>Class</th>
                            <th>Stream</th>
                            <th>Current Subjects</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="studentsTable">
                        <?php foreach ($students as $student): ?>
                            <tr data-class-id="<?php echo $student['class_id']; ?>" data-stream-id="<?php echo $student['stream_id']; ?>">
                                <td class="checkbox-cell">
                                    <input type="checkbox" class="student-checkbox" value="<?php echo $student['id']; ?>">
                                </td>
                                <td data-label="Admission No"><?php echo htmlspecialchars($student['admission_number']); ?></td>
                                <td data-label="Student Name"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                <td data-label="Class"><?php echo htmlspecialchars($student['class_name'] ?? '-'); ?></td>
                                <td data-label="Stream"><?php echo htmlspecialchars($student['stream_name'] ?? '-'); ?></td>
                                <td data-label="Current Subjects" id="subjects-<?php echo $student['id']; ?>">Loading...</td>
                                <td data-label="Actions">
                                    <button class="btn btn-sm btn-action" onclick="editStudentSubjects(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>')" title="Edit">
                                        <span class="material-symbols-outlined">edit</span>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Edit Student Subjects Modal -->
    <div class="modal fade" id="editStudentSubjectsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Student Subjects</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6 id="editStudentName"></h6>
                    <div id="currentSubjectsList" class="mb-3"></div>
                    <div class="mb-3">
                        <label class="form-label">Remove Subject</label>
                        <select class="form-control" id="removeSubjectSelect">
                            <option value="">Select subject to remove</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" onclick="removeStudentSubject()">Remove Subject</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showNotification(type, message) {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type}`;
            notification.textContent = message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.opacity = '0';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        function filterStudents() {
            const classId = document.getElementById('filterClass').value;
            const streamId = document.getElementById('filterStream').value;
            
            const rows = document.querySelectorAll('#studentsTable tr');
            rows.forEach(row => {
                const rowClassId = row.getAttribute('data-class-id');
                const rowStreamId = row.getAttribute('data-stream-id');
                
                const matchesClass = !classId || rowClassId === classId;
                const matchesStream = !streamId || rowStreamId === streamId;
                
                row.style.display = (matchesClass && matchesStream) ? '' : 'none';
            });
        }
        
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAllCheckbox');
            const checkboxes = document.querySelectorAll('.student-checkbox');
            
            checkboxes.forEach(checkbox => {
                if (checkbox.closest('tr').style.display !== 'none') {
                    checkbox.checked = selectAll.checked;
                }
            });
        }
        
        function selectAllStudents() {
            const checkboxes = document.querySelectorAll('.student-checkbox');
            checkboxes.forEach(checkbox => {
                if (checkbox.closest('tr').style.display !== 'none') {
                    checkbox.checked = true;
                }
            });
            document.getElementById('selectAllCheckbox').checked = true;
        }
        
        function deselectAllStudents() {
            const checkboxes = document.querySelectorAll('.student-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            document.getElementById('selectAllCheckbox').checked = false;
        }
        
        // Load student subjects on page load
        async function loadStudentSubjects() {
            const studentIds = [];
            document.querySelectorAll('.student-checkbox').forEach(checkbox => {
                studentIds.push(checkbox.value);
            });

            try {
                const response = await fetch('api/student-subjects.php?student_ids=' + studentIds.join(','));
                const data = await response.json();

                if (data.success) {
                    data.data.forEach(assignment => {
                        const cell = document.getElementById('subjects-' + assignment.student_id);
                        if (cell) {
                            cell.textContent = assignment.subject_names || 'No subjects';
                        }
                    });
                }
            } catch (error) {
                console.error('Error loading student subjects:', error);
            }
        }

        // Handle form submission
        document.getElementById('assignmentForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const subjectId = document.getElementById('selectSubject').value;

            if (!subjectId) {
                showNotification('warning', 'Please select subject');
                return;
            }

            const selectedStudents = [];
            document.querySelectorAll('.student-checkbox:checked').forEach(checkbox => {
                selectedStudents.push(checkbox.value);
            });

            if (selectedStudents.length === 0) {
                showNotification('warning', 'Please select at least one student');
                return;
            }

            try {
                const response = await fetch('api/student-subjects.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        student_ids: selectedStudents,
                        subject_id: subjectId
                    })
                });

                const data = await response.json();

                if (data.success) {
                    showNotification('success', 'Subjects assigned successfully');
                    loadStudentSubjects();
                } else {
                    showNotification('error', data.error || 'Failed to assign subjects');
                }
            } catch (error) {
                showNotification('error', 'An error occurred');
            }
        });
        
        // Initial load
        loadStudentSubjects();

        let currentEditStudentId = null;
        let currentStudentSubjects = [];

        function editStudentSubjects(studentId, studentName) {
            currentEditStudentId = studentId;
            document.getElementById('editStudentName').textContent = 'Student: ' + studentName;

            // Fetch student's current subjects
            fetch('api/student-subjects.php?student_ids=' + studentId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data.length > 0) {
                        const assignment = data.data[0];
                        const subjectNames = assignment.subject_names ? assignment.subject_names.split(',') : [];

                        // Display current subjects
                        document.getElementById('currentSubjectsList').innerHTML = '<strong>Current Subjects:</strong><br>' +
                            (subjectNames.length > 0 ? subjectNames.join(', ') : 'No subjects assigned');

                        // Get subject IDs for this student
                        fetch('api/student-subjects.php?get_subject_ids=1&student_id=' + studentId)
                            .then(response => response.json())
                            .then(subjectData => {
                                if (subjectData.success) {
                                    currentStudentSubjects = subjectData.data;

                                    // Populate remove dropdown
                                    const select = document.getElementById('removeSubjectSelect');
                                    select.innerHTML = '<option value="">Select subject to remove</option>';
                                    subjectData.data.forEach(sub => {
                                        const option = document.createElement('option');
                                        option.value = sub.subject_id;
                                        option.textContent = sub.subject_name;
                                        select.appendChild(option);
                                    });
                                }
                            });
                    } else {
                        document.getElementById('currentSubjectsList').innerHTML = 'No subjects assigned';
                        document.getElementById('removeSubjectSelect').innerHTML = '<option value="">No subjects to remove</option>';
                    }
                });

            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('editStudentSubjectsModal'));
            modal.show();
        }

        function removeStudentSubject() {
            const subjectId = document.getElementById('removeSubjectSelect').value;
            if (!subjectId || !currentEditStudentId) {
                showNotification('warning', 'Please select a subject to remove');
                return;
            }

            if (!confirm('Are you sure you want to remove this subject from the student?')) {
                return;
            }

            fetch('api/student-subjects.php?student_id=' + currentEditStudentId + '&subject_id=' + subjectId, {
                method: 'DELETE'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('success', 'Subject removed successfully');
                    bootstrap.Modal.getInstance(document.getElementById('editStudentSubjectsModal')).hide();
                    loadStudentSubjects();
                } else {
                    showNotification('error', data.error || 'Failed to remove subject');
                }
            })
            .catch(error => {
                showNotification('error', 'An error occurred');
            });
        }

        function autoAssignCompulsory() {
            if (!confirm('This will automatically assign all compulsory subjects to all students in your class. Continue?')) {
                return;
            }

            const formData = new FormData();
            formData.append('auto_assign_compulsory', '1');
            formData.append('class_id', <?php echo $teacher_class_id; ?>);
            <?php if ($teacher_stream_id): ?>
            formData.append('stream_id', <?php echo $teacher_stream_id; ?>);
            <?php endif; ?>

            fetch('api/student-subjects.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('success', 'Successfully assigned compulsory subjects to students');
                    loadStudentSubjects();
                } else {
                    showNotification('error', data.error || 'Failed to assign compulsory subjects');
                }
            })
            .catch(error => {
                showNotification('error', 'An error occurred');
            });
        }
    </script>

    <?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
