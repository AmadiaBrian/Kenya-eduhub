<?php
require_once __DIR__ . '/auth.php';

$school_id = get_current_school_id();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['template'])) {
    require_school_auth();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="students_import_template.csv"');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, [
        'first_name',
        'last_name',
        'gender',
        'date_of_birth (DD/MM/YY)'
    ]);
    fclose($output);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

function respondStudentCsvImport($success, $message, $status = 200, $errors = []) {
    http_response_code($status);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'error' => $success ? null : $message,
        'errors' => $errors
    ]);
    exit;
}

function isValidStudentImportDate($value) {
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    $date_errors = DateTime::getLastErrors();

    return $date !== false
        && $date->format('Y-m-d') === $value
        && ($date_errors === false || ($date_errors['warning_count'] === 0 && $date_errors['error_count'] === 0));
}

function parseStudentImportDateOfBirth($value) {
    if (!preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{2}|\d{4})$/', $value, $matches)) {
        return false;
    }

    $day = (int)$matches[1];
    $month = (int)$matches[2];
    $year_value = $matches[3];
    $year = (int)$year_value;

    if (strlen($year_value) === 2) {
        $current_year = (int)date('Y');
        $current_century = $current_year - ($current_year % 100);
        $year = $current_century + $year;

        if ((int)$year_value > ($current_year % 100)) {
            $year -= 100;
        }
    }

    if (!checkdate($month, $day, $year)) {
        return false;
    }

    return sprintf('%04d-%02d-%02d', $year, $month, $day);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_response('Invalid request method', 405);
}

require_school_auth();

$csrf_token = $_POST['csrf_token'] ?? '';
if (
    empty($_SESSION['student_import_csrf_token'])
    || !is_string($csrf_token)
    || !hash_equals($_SESSION['student_import_csrf_token'], $csrf_token)
) {
    respondStudentCsvImport(false, 'Your session expired. Refresh the page and try again.', 403);
}

$admission_date = $_POST['admission_date'] ?? '';
if (!is_string($admission_date)) {
    respondStudentCsvImport(false, 'Select a valid admission date.', 422);
}
$admission_date = trim($admission_date);
if (!isValidStudentImportDate($admission_date)) {
    respondStudentCsvImport(false, 'Select a valid admission date.', 422);
}

$class_value = $_POST['class_id'] ?? null;
if (!is_string($class_value) && !is_int($class_value)) {
    respondStudentCsvImport(false, 'Select a class for the imported students.', 422);
}
$class_id = filter_var($class_value, FILTER_VALIDATE_INT);
if ($class_id === false || $class_id === null || $class_id < 1) {
    respondStudentCsvImport(false, 'Select a class for the imported students.', 422);
}
$class_id = (int)$class_id;

$stream_value = $_POST['stream_id'] ?? '';
if (!is_string($stream_value)) {
    respondStudentCsvImport(false, 'Select a valid stream.', 422);
}
$stream_value = trim($stream_value);
$stream_id = null;
if ($stream_value !== '') {
    $stream_id = filter_var($stream_value, FILTER_VALIDATE_INT);
    if ($stream_id === false || $stream_id < 1) {
        respondStudentCsvImport(false, 'Select a valid stream.', 422);
    }
    $stream_id = (int)$stream_id;
}

try {
    $stmt = $pdo->prepare("SELECT id, class_name FROM classes WHERE id = ? AND school_id = ? AND is_active = 1");
    $stmt->execute([$class_id, $school_id]);
    $selected_class = $stmt->fetch();
    if (!$selected_class) {
        respondStudentCsvImport(false, 'The selected class does not belong to this school.', 422);
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM streams WHERE class_id = ?");
    $stmt->execute([$class_id]);
    $class_stream_count = (int)$stmt->fetchColumn();
    if ($class_stream_count > 0 && $stream_id === null) {
        respondStudentCsvImport(false, 'Select a stream for the selected class.', 422);
    }

    $selected_stream = null;
    if ($stream_id !== null) {
        $stmt = $pdo->prepare("SELECT id, stream_name FROM streams WHERE id = ? AND class_id = ?");
        $stmt->execute([$stream_id, $class_id]);
        $selected_stream = $stmt->fetch();
        if (!$selected_stream) {
            respondStudentCsvImport(false, 'The selected stream does not belong to the selected class.', 422);
        }
    }
} catch (PDOException $e) {
    error_log('Failed to validate class selection for student CSV import: ' . $e->getMessage());
    respondStudentCsvImport(false, 'Could not validate the selected class and stream.', 500);
}

if (!isset($_FILES['students_file'])) {
    respondStudentCsvImport(false, 'Choose a CSV file to upload.', 400);
}

$file = $_FILES['students_file'];
if (
    !is_array($file)
    || !isset($file['error'], $file['name'], $file['tmp_name'], $file['size'])
    || !is_int($file['error'])
    || !is_string($file['name'])
    || !is_string($file['tmp_name'])
    || !is_numeric($file['size'])
) {
    respondStudentCsvImport(false, 'The uploaded file data is invalid.', 400);
}
if ($file['error'] !== UPLOAD_ERR_OK) {
    $upload_errors = [
        UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the server upload limit.',
        UPLOAD_ERR_FORM_SIZE => 'The uploaded file is too large.',
        UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded. Try again.',
        UPLOAD_ERR_NO_FILE => 'Choose a CSV file to upload.'
    ];
    respondStudentCsvImport(false, $upload_errors[$file['error']] ?? 'The file could not be uploaded.', 400);
}

if ($file['size'] > 5 * 1024 * 1024) {
    respondStudentCsvImport(false, 'CSV files must be 5 MB or smaller.', 413);
}

if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv' || !is_uploaded_file($file['tmp_name'])) {
    respondStudentCsvImport(false, 'Upload a valid CSV file.', 400);
}

$handle = fopen($file['tmp_name'], 'r');
if ($handle === false) {
    respondStudentCsvImport(false, 'The uploaded CSV could not be read.', 400);
}

$headers = fgetcsv($handle);
if ($headers === false) {
    fclose($handle);
    respondStudentCsvImport(false, 'The CSV file is empty.', 400);
}

$column_indexes = [];
$header_errors = [];
foreach ($headers as $index => $header) {
    $header = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header);
    $header = strtolower(trim($header));
    $header = preg_replace('/\s*\(dd\/mm\/yy\)$/', '', $header);
    if ($header === '') {
        continue;
    }
    if (isset($column_indexes[$header])) {
        $header_errors[] = "The column '$header' appears more than once.";
        continue;
    }
    $column_indexes[$header] = $index;
}

$required_headers = ['first_name', 'last_name', 'gender', 'date_of_birth'];
foreach ($required_headers as $required_header) {
    if (!isset($column_indexes[$required_header])) {
        $header_errors[] = "The required column '$required_header' is missing.";
    }
}
foreach (array_keys($column_indexes) as $column) {
    if (!in_array($column, $required_headers, true)) {
        $header_errors[] = "The column '$column' is not supported. Use the latest template.";
    }
}

if ($header_errors) {
    fclose($handle);
    respondStudentCsvImport(false, 'The CSV header does not match the template.', 422, $header_errors);
}

$import_rows = [];
$row_errors = [];
$data_row_count = 0;
$line_number = 1;

while (($csv_row = fgetcsv($handle)) !== false) {
    $line_number++;
    $has_values = false;
    foreach ($csv_row as $value) {
        if (trim((string)$value) !== '') {
            $has_values = true;
            break;
        }
    }
    if (!$has_values) {
        continue;
    }

    $data_row_count++;
    if ($data_row_count > 1000) {
        $row_errors[] = 'The file exceeds the 1,000 student limit. Split it into smaller files.';
        break;
    }

    $values = [];
    foreach ($column_indexes as $column => $index) {
        $values[$column] = trim((string)($csv_row[$index] ?? ''));
    }

    $current_errors = [];
    foreach ($required_headers as $required_header) {
        if (empty($values[$required_header])) {
            $current_errors[] = "$required_header is required.";
        }
    }

    $gender_value = strtolower(trim($values['gender'] ?? ''));
    $gender = in_array($gender_value, ['male', 'm'], true)
        ? 'Male'
        : (in_array($gender_value, ['female', 'f'], true) ? 'Female' : '');
    if ($gender !== 'Male' && $gender !== 'Female') {
        $current_errors[] = 'gender must be Male, Female, M, or F.';
    }
    $date_of_birth = parseStudentImportDateOfBirth($values['date_of_birth'] ?? '');
    if ($date_of_birth === false) {
        $current_errors[] = 'date_of_birth must use DD/MM/YY, for example 23/04/12. DD/MM/YYYY is also accepted.';
    }
    if ($current_errors) {
        if (count($row_errors) < 50) {
            foreach ($current_errors as $current_error) {
                $row_errors[] = "Row $line_number: $current_error";
            }
        }
        continue;
    }

    $import_rows[] = [
        'first_name' => sanitize_input($values['first_name']),
        'last_name' => sanitize_input($values['last_name']),
        'gender' => $gender,
        'date_of_birth' => $date_of_birth
    ];
}

fclose($handle);

if ($data_row_count === 0) {
    $row_errors[] = 'The CSV contains no student rows.';
}
if ($row_errors) {
    respondStudentCsvImport(false, 'No students were imported. Fix the following CSV issues and upload again.', 422, $row_errors);
}

try {
    $pdo->beginTransaction();
    $yearStmt = $pdo->prepare(
        "SELECT year FROM terms
         WHERE school_id = ? AND status = 'active'
         ORDER BY start_date DESC
         LIMIT 1"
    );
    $yearStmt->execute([$school_id]);
    $enrollment_year = $yearStmt->fetchColumn();
    $enrollment_year = $enrollment_year ? (int)$enrollment_year : (int)date('Y');

    $yearStmt = $pdo->prepare(
        "INSERT INTO academic_years (school_id, year, is_active)
         VALUES (?, ?, 0)
         ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)"
    );
    $yearStmt->execute([$school_id, $enrollment_year]);
    $yearStmt = $pdo->prepare("SELECT id FROM academic_years WHERE school_id = ? AND year = ?");
    $yearStmt->execute([$school_id, $enrollment_year]);
    $academic_year_id = (int)$yearStmt->fetchColumn();

    $stmt = $pdo->prepare(
        "INSERT INTO students
            (school_id, admission_number, first_name, last_name, gender, date_of_birth, class_id, stream_id, admission_date)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $enrollmentStmt = $pdo->prepare(
        "INSERT INTO student_enrollments
            (school_id, student_id, academic_year_id, class_id, stream_id, status)
         VALUES (?, ?, ?, ?, ?, 'active')"
    );

    foreach ($import_rows as $student) {
        $year = (int)substr($admission_date, 0, 4);
        $admission_number = generate_admission_number($school_id, $year);
        $stmt->execute([
            $school_id,
            $admission_number,
            $student['first_name'],
            $student['last_name'],
            $student['gender'],
            $student['date_of_birth'],
            $class_id,
            $stream_id,
            $admission_date
        ]);
        $student_id = (int)$pdo->lastInsertId();
        $enrollmentStmt->execute([
            $school_id,
            $student_id,
            $academic_year_id,
            $class_id,
            $stream_id
        ]);
    }

    $pdo->commit();
    log_security_event('STUDENTS_IMPORTED', count($import_rows) . " students imported (School ID: $school_id)");
    $placement = $selected_class['class_name'];
    if ($selected_stream) {
        $placement .= ' - ' . $selected_stream['stream_name'];
    }
    respondStudentCsvImport(true, 'Successfully imported ' . count($import_rows) . ' students into ' . $placement . '.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Student CSV import failed: ' . $e->getMessage());
    respondStudentCsvImport(false, 'The import failed and no students were added. Check for duplicate data and try again.', 500);
}
