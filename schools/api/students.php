<?php
// Students Management API
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json');

// Get current school ID
$school_id = get_current_school_id();

function getStudentEnrollmentYearId($pdo, $school_id) {
    $stmt = $pdo->prepare(
        "SELECT year FROM terms
         WHERE school_id = ? AND status = 'active'
         ORDER BY start_date DESC
         LIMIT 1"
    );
    $stmt->execute([$school_id]);
    $year = $stmt->fetchColumn();
    $year = $year ? (int)$year : (int)date('Y');

    $stmt = $pdo->prepare(
        "INSERT INTO academic_years (school_id, year, is_active)
         VALUES (?, ?, 0)
         ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)"
    );
    $stmt->execute([$school_id, $year]);

    $stmt = $pdo->prepare("SELECT id FROM academic_years WHERE school_id = ? AND year = ?");
    $stmt->execute([$school_id, $year]);
    return (int)$stmt->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Check auth without strict token verification for debugging
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['school_id'])) {
        error_response('Unauthorized - No school session found', 401);
    }
    
    // require_school_auth();
    
    // Get filter parameters
    $class_id = $_GET['class_id'] ?? null;
    $stream_id = $_GET['stream_id'] ?? null;
    $requestedEnrollmentYear = filter_var($_GET['enrollment_year'] ?? null, FILTER_VALIDATE_INT);
    
    // Get all students for the school
    try {
        $yearsStmt = $pdo->prepare("SELECT DISTINCT ay.year
                                    FROM academic_years ay
                                    JOIN student_enrollments se ON se.academic_year_id = ay.id AND se.school_id = ay.school_id
                                    WHERE ay.school_id = ?
                                    ORDER BY ay.year DESC");
        $yearsStmt->execute([$school_id]);
        $enrollmentYearOptions = array_map('intval', $yearsStmt->fetchAll(PDO::FETCH_COLUMN));
        $selectedEnrollmentYear = ($requestedEnrollmentYear !== false && in_array((int)$requestedEnrollmentYear, $enrollmentYearOptions, true))
            ? (int)$requestedEnrollmentYear
            : null;
        $enrollmentYearClause = $selectedEnrollmentYear !== null
            ? 'AND ay.year = ?'
            : "AND se.status = 'active'";
        $enrollmentJoinType = $selectedEnrollmentYear !== null ? 'INNER JOIN' : 'LEFT JOIN';

        $query = "SELECT s.*, current_enrollment.class_id AS current_enrollment_class_id,
                  current_enrollment.stream_id AS current_enrollment_stream_id,
                  current_enrollment.status AS enrollment_status,
                  current_ay.year AS enrollment_year,
                  c.class_name, st.stream_name,
                  CONCAT(p.first_name, ' ', p.last_name) as parent_name
                  FROM students s
                  $enrollmentJoinType student_enrollments current_enrollment
                    ON current_enrollment.id = (
                        SELECT se.id
                        FROM student_enrollments se
                        JOIN academic_years ay ON ay.id = se.academic_year_id AND ay.school_id = se.school_id
                        WHERE se.school_id = s.school_id
                          AND se.student_id = s.id
                          $enrollmentYearClause
                        ORDER BY ay.year DESC, se.id DESC
                        LIMIT 1
                    )
                  LEFT JOIN academic_years current_ay ON current_ay.id = current_enrollment.academic_year_id
                  LEFT JOIN classes c ON c.id = COALESCE(current_enrollment.class_id, s.class_id)
                  LEFT JOIN streams st ON st.id = COALESCE(current_enrollment.stream_id, s.stream_id)
                  LEFT JOIN student_parents sp ON s.id = sp.student_id AND sp.is_primary = 1
                  LEFT JOIN parents p ON sp.parent_id = p.id
                  WHERE s.school_id = ?";
        $params = [];
        if ($selectedEnrollmentYear !== null) {
            $params[] = $selectedEnrollmentYear;
        }
        $params[] = $school_id;
        
        if ($class_id) {
            $query .= " AND s.class_id = ?";
            $params[] = $class_id;
        }
        
        if ($stream_id) {
            $query .= " AND s.stream_id = ?";
            $params[] = $stream_id;
        }
        
        $query .= " ORDER BY s.created_at DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $students = $stmt->fetchAll();
        
        // Show cumulative balances through the selected enrollment year.
        $feeBalanceStmt = $pdo->prepare("SELECT
                COALESCE(SUM(COALESCE(fs.total_fees, 0)), 0) AS total_fees,
                COALESCE(SUM(COALESCE(fp.total_paid, 0)), 0) AS total_paid
            FROM student_enrollments se
            JOIN academic_years ay ON ay.id = se.academic_year_id AND ay.school_id = se.school_id
            LEFT JOIN (
                SELECT school_id, class_id, year, SUM(amount) AS total_fees
                FROM fee_structure
                GROUP BY school_id, class_id, year
            ) fs ON fs.school_id = se.school_id AND fs.class_id = se.class_id AND fs.year = ay.year
            LEFT JOIN (
                SELECT student_id, year, SUM(amount) AS total_paid
                FROM fee_payments
                WHERE status = 'completed'
                GROUP BY student_id, year
            ) fp ON fp.student_id = se.student_id AND fp.year = ay.year
            WHERE se.school_id = ? AND se.student_id = ? AND ay.year <= ?");

        foreach ($students as &$student) {
            if ($student['current_enrollment_class_id'] !== null) {
                $student['class_id'] = (int)$student['current_enrollment_class_id'];
                $student['stream_id'] = $student['current_enrollment_stream_id'] !== null
                    ? (int)$student['current_enrollment_stream_id']
                    : null;
                $student['status'] = $student['enrollment_status'] ?: $student['status'];
            }
            $student_id = $student['id'];
            $current_year = (int)($student['enrollment_year'] ?? date('Y'));
            $student['enrollment_year_options'] = $enrollmentYearOptions;
            $feeBalanceStmt->execute([$school_id, $student_id, $current_year]);
            $balanceTotals = $feeBalanceStmt->fetch() ?: ['total_fees' => 0, 'total_paid' => 0];
            $student['total_fees'] = (float)$balanceTotals['total_fees'];
            $student['total_paid'] = (float)$balanceTotals['total_paid'];
            $student['fee_balance'] = $student['total_fees'] - $student['total_paid'];
            $student['fee_balances'] = [
                'Cumulative' => [
                    'total_fees' => $student['total_fees'],
                    'total_paid' => $student['total_paid'],
                    'balance' => $student['fee_balance']
                ]
            ];
        }
        
        success_response($students, 'Students retrieved successfully');
        
    } catch (PDOException $e) {
        error_log("Failed to fetch students: " . $e->getMessage());
        error_response('Failed to fetch students', 500);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_school_auth();
    
    // Rate limiting
    $ip = $_SERVER['REMOTE_ADDR'];
    if (!check_rate_limit('add_student_' . $school_id . '_' . $ip, 20, 300)) {
        error_response('Too many requests. Please try again later.', 429);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        error_response('Invalid input data');
    }
    
    // Validate required fields
    $required_fields = ['first_name', 'last_name', 'gender', 'date_of_birth', 'admission_date'];
    foreach ($required_fields as $field) {
        if (empty($input[$field])) {
            error_response("Field '$field' is required");
        }
    }
    
    // Sanitize inputs
    $first_name = sanitize_input($input['first_name']);
    $last_name = sanitize_input($input['last_name']);
    $gender = sanitize_input($input['gender']);
    $date_of_birth = sanitize_input($input['date_of_birth']);
    $admission_date = sanitize_input($input['admission_date']);
    $class_id = !empty($input['class_id']) ? (int)$input['class_id'] : null;
    $stream_id = !empty($input['stream_id']) ? (int)$input['stream_id'] : null;
    
    // Validate gender
    if (!in_array($gender, ['Male', 'Female'])) {
        error_response('Invalid gender');
    }

    if ($stream_id !== null && $class_id === null) {
        error_response('Select a class before choosing a stream');
    }

    try {
        if ($class_id !== null) {
            $stmt = $pdo->prepare("SELECT id FROM classes WHERE id = ? AND school_id = ? AND is_active = 1");
            $stmt->execute([$class_id, $school_id]);
            if (!$stmt->fetchColumn()) {
                error_response('Selected class is not available for this school');
            }
        }
        if ($stream_id !== null) {
            $stmt = $pdo->prepare("SELECT id FROM streams WHERE id = ? AND class_id = ?");
            $stmt->execute([$stream_id, $class_id]);
            if (!$stmt->fetchColumn()) {
                error_response('Selected stream does not belong to the selected class');
            }
        }
    } catch (PDOException $e) {
        error_log("Student class validation failed: " . $e->getMessage());
        error_response('Could not validate the selected class and stream', 500);
    }
    
    // Generate admission number
    $year = date('Y', strtotime($admission_date));
    $admission_number = generate_admission_number($school_id, $year);
    
    try {
        $pdo->beginTransaction();
        $academic_year_id = getStudentEnrollmentYearId($pdo, $school_id);
        $stmt = $pdo->prepare("INSERT INTO students (school_id, admission_number, first_name, last_name, gender, date_of_birth, class_id, stream_id, admission_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$school_id, $admission_number, $first_name, $last_name, $gender, $date_of_birth, $class_id, $stream_id, $admission_date]);
        
        $student_id = $pdo->lastInsertId();
        $stmt = $pdo->prepare(
            "INSERT INTO student_enrollments
                (school_id, student_id, academic_year_id, class_id, stream_id, status)
             VALUES (?, ?, ?, ?, ?, 'active')"
        );
        $stmt->execute([$school_id, $student_id, $academic_year_id, $class_id, $stream_id]);
        $pdo->commit();
        
        log_security_event('STUDENT_ADDED', "Student added: $admission_number (School ID: $school_id)");
        
        success_response([
            'student_id' => $student_id,
            'admission_number' => $admission_number
        ], 'Student added successfully');
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Failed to add student: " . $e->getMessage());
        error_response('Failed to add student', 500);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    require_school_auth();
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || empty($input['student_id'])) {
        error_response('Student ID is required');
    }
    
    $student_id = (int)$input['student_id'];
    
    // Verify student belongs to this school and read the current class placement.
    try {
        $stmt = $pdo->prepare("SELECT id, class_id, stream_id, status FROM students WHERE id = ? AND school_id = ?");
        $stmt->execute([$student_id, $school_id]);
        $existing_student = $stmt->fetch();
        if (!$existing_student) {
            error_response('Student not found', 404);
        }
    } catch (PDOException $e) {
        error_log("Student verification failed: " . $e->getMessage());
        error_response('Database error', 500);
    }
    
    // Build update query dynamically
    $update_fields = [];
    $params = [];
    
    if (!empty($input['first_name'])) {
        $update_fields[] = "first_name = ?";
        $params[] = sanitize_input($input['first_name']);
    }
    if (!empty($input['last_name'])) {
        $update_fields[] = "last_name = ?";
        $params[] = sanitize_input($input['last_name']);
    }
    if (!empty($input['gender'])) {
        if (!in_array($input['gender'], ['Male', 'Female'])) {
            error_response('Invalid gender');
        }
        $update_fields[] = "gender = ?";
        $params[] = sanitize_input($input['gender']);
    }
    if (!empty($input['date_of_birth'])) {
        $update_fields[] = "date_of_birth = ?";
        $params[] = sanitize_input($input['date_of_birth']);
    }
    if (isset($input['class_id'])) {
        $update_fields[] = "class_id = ?";
        $params[] = $input['class_id'] ? (int)$input['class_id'] : null;
    }
    if (isset($input['stream_id'])) {
        $update_fields[] = "stream_id = ?";
        $params[] = $input['stream_id'] ? (int)$input['stream_id'] : null;
    }
    if (isset($input['status'])) {
        $valid_statuses = ['active', 'inactive', 'transferred', 'graduated'];
        if (!in_array($input['status'], $valid_statuses)) {
            error_response('Invalid status');
        }
        $update_fields[] = "status = ?";
        $params[] = sanitize_input($input['status']);
    }
    
    if (empty($update_fields)) {
        error_response('No fields to update');
    }

    $placement_changed = isset($input['class_id'])
        || isset($input['stream_id'])
        || isset($input['status']);
    $next_class_id = isset($input['class_id'])
        ? (!empty($input['class_id']) ? (int)$input['class_id'] : null)
        : ($existing_student['class_id'] === null ? null : (int)$existing_student['class_id']);
    $next_stream_id = isset($input['stream_id'])
        ? (!empty($input['stream_id']) ? (int)$input['stream_id'] : null)
        : ($existing_student['stream_id'] === null ? null : (int)$existing_student['stream_id']);
    $next_status = isset($input['status'])
        ? sanitize_input($input['status'])
        : $existing_student['status'];

    if ($next_class_id === null && $next_stream_id !== null) {
        error_response('A student cannot be assigned a stream without a class');
    }

    if ($next_class_id !== null) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM classes WHERE id = ? AND school_id = ? AND is_active = 1");
            $stmt->execute([$next_class_id, $school_id]);
            if (!$stmt->fetchColumn()) {
                error_response('Selected class is not available for this school');
            }
            if ($next_stream_id !== null) {
                $stmt = $pdo->prepare("SELECT id FROM streams WHERE id = ? AND class_id = ?");
                $stmt->execute([$next_stream_id, $next_class_id]);
                if (!$stmt->fetchColumn()) {
                    if (isset($input['stream_id'])) {
                        error_response('Selected stream does not belong to the selected class');
                    }
                    $next_stream_id = null;
                    $update_fields[] = "stream_id = ?";
                    $params[] = null;
                }
            }
        } catch (PDOException $e) {
            error_log("Student placement validation failed: " . $e->getMessage());
            error_response('Could not validate the selected class and stream', 500);
        }
    }
    
    try {
        $pdo->beginTransaction();
        $academic_year_id = $placement_changed ? getStudentEnrollmentYearId($pdo, $school_id) : null;
        $params[] = $student_id;
        $params[] = $school_id;
        $query = "UPDATE students SET " . implode(', ', $update_fields) . " WHERE id = ? AND school_id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);

        if ($placement_changed) {
            $stmt = $pdo->prepare(
                "INSERT INTO student_enrollments
                    (school_id, student_id, academic_year_id, class_id, stream_id, status)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    class_id = VALUES(class_id),
                    stream_id = VALUES(stream_id),
                    status = VALUES(status)"
            );
            $stmt->execute([
                $school_id,
                $student_id,
                $academic_year_id,
                $next_class_id,
                $next_stream_id,
                $next_status
            ]);
        }
        $pdo->commit();
        
        log_security_event('STUDENT_UPDATED', "Student updated: ID $student_id (School ID: $school_id)");
        
        success_response([], 'Student updated successfully');
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Failed to update student: " . $e->getMessage());
        error_response('Failed to update student', 500);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    require_school_auth();
    
    $student_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    
    if (!$student_id) {
        error_response('Student ID is required');
    }
    
    // Verify student belongs to this school
    try {
        $stmt = $pdo->prepare("SELECT id FROM students WHERE id = ? AND school_id = ?");
        $stmt->execute([$student_id, $school_id]);
        if (!$stmt->fetch()) {
            error_response('Student not found', 404);
        }
        
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$student_id]);
        
        log_security_event('STUDENT_DELETED', "Student deleted: ID $student_id (School ID: $school_id)");
        
        success_response([], 'Student deleted successfully');
        
    } catch (PDOException $e) {
        error_log("Failed to delete student: " . $e->getMessage());
        error_response('Failed to delete student', 500);
    }
    
} else {
    error_response('Invalid request method', 405);
}
?>
