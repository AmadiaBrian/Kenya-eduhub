<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($pdo)) {
    require_once __DIR__ . '/../config.php';
}
if (!isset($_SESSION['school_id'], $_SESSION['school_token'])) {
    header('Location: index.php?route=login');
    exit;
}

$school_id = (int)$_SESSION['school_id'];
$student_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($student_id === false || $student_id === null || $student_id < 1) {
    http_response_code(400);
    exit('A valid student ID is required.');
}

$studentStmt = $pdo->prepare(
    "SELECT s.*, c.class_name, st.stream_name
     FROM students s
     LEFT JOIN classes c ON c.id = s.class_id
     LEFT JOIN streams st ON st.id = s.stream_id
     WHERE s.id = ? AND s.school_id = ?"
);
$studentStmt->execute([$student_id, $school_id]);
$student = $studentStmt->fetch();
if (!$student) {
    http_response_code(404);
    exit('Student not found.');
}

$history_error = null;
$enrollments = [];
$performance_by_year = [];
$attendance_by_year = [];
$invoices_by_year = [];
$payments_by_year = [];

try {
    $stmt = $pdo->prepare(
        "SELECT ay.year, se.class_id, c.class_name, se.stream_id, st.stream_name, se.status, se.created_at
         FROM student_enrollments se
         JOIN academic_years ay ON ay.id = se.academic_year_id
         LEFT JOIN classes c ON c.id = se.class_id
         LEFT JOIN streams st ON st.id = se.stream_id
         WHERE se.school_id = ? AND se.student_id = ?
         ORDER BY ay.year DESC"
    );
    $stmt->execute([$school_id, $student_id]);
    $enrollments = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        "SELECT year, term, COUNT(*) AS result_count, ROUND(AVG(marks), 2) AS average_marks
         FROM academic_performance
         WHERE student_id = ?
         GROUP BY year, term
         ORDER BY year DESC, term"
    );
    $stmt->execute([$student_id]);
    foreach ($stmt->fetchAll() as $row) {
        $performance_by_year[(int)$row['year']][] = $row;
    }

    $stmt = $pdo->prepare(
        "SELECT YEAR(date) AS year,
                COUNT(*) AS total_days,
                SUM(status = 'present') AS present_days,
                SUM(status = 'late') AS late_days,
                SUM(status = 'absent') AS absent_days,
                SUM(status = 'excused') AS excused_days
         FROM attendance
         WHERE student_id = ?
         GROUP BY YEAR(date)
         ORDER BY year DESC"
    );
    $stmt->execute([$student_id]);
    foreach ($stmt->fetchAll() as $row) {
        $attendance_by_year[(int)$row['year']] = $row;
    }

    $stmt = $pdo->prepare(
        "SELECT year, COUNT(*) AS invoice_count,
                COALESCE(SUM(total_amount), 0) AS total_amount,
                COALESCE(SUM(paid_amount), 0) AS paid_amount,
                COALESCE(SUM(balance_amount), 0) AS balance_amount
         FROM invoices
         WHERE school_id = ? AND student_id = ?
         GROUP BY year
         ORDER BY year DESC"
    );
    $stmt->execute([$school_id, $student_id]);
    foreach ($stmt->fetchAll() as $row) {
        $invoices_by_year[(int)$row['year']] = $row;
    }

    $stmt = $pdo->prepare(
        "SELECT year, COUNT(*) AS payment_count, COALESCE(SUM(amount), 0) AS paid_amount
         FROM fee_payments
         WHERE school_id = ? AND student_id = ? AND status = 'completed'
         GROUP BY year
         ORDER BY year DESC"
    );
    $stmt->execute([$school_id, $student_id]);
    foreach ($stmt->fetchAll() as $row) {
        $payments_by_year[(int)$row['year']] = $row;
    }
} catch (PDOException $e) {
    error_log('Failed to load student history: ' . $e->getMessage());
    $history_error = 'Student history is unavailable. Ensure the enrollment migration has been run.';
}

$enrollment_by_year = [];
foreach ($enrollments as $enrollment) {
    $enrollment_by_year[(int)$enrollment['year']] = $enrollment;
}
$history_years = array_unique(array_merge(
    array_map('intval', array_keys($enrollment_by_year)),
    array_map('intval', array_keys($performance_by_year)),
    array_map('intval', array_keys($attendance_by_year)),
    array_map('intval', array_keys($invoices_by_year)),
    array_map('intval', array_keys($payments_by_year))
));
rsort($history_years);

$escape = static function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$school_name = $_SESSION['school_name'] ?? 'School';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student History - <?php echo $escape($school_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #F0F4F9; color: #202124; font-family: Arial, sans-serif; font-size: 14px; }
        .card { border: 1px solid #e8eaed; border-radius: 12px; margin-bottom: 20px; padding: 20px; }
        .history-year { border-left: 3px solid #1a73e8; padding-left: 16px; margin-bottom: 24px; }
        .table th, .table td { vertical-align: middle; }
    </style>
</head>
<body class="dashboard-page">
    <?php require_once 'includes/header.php'; ?>
    <?php $active_page = 'students'; require_once 'includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <p><a href="students">&larr; Back to Students</a></p>
        <div class="card">
            <h1 class="h4"><?php echo $escape($student['first_name'] . ' ' . $student['last_name']); ?></h1>
            <div class="text-muted">
                Admission No: <?php echo $escape($student['admission_number']); ?> ·
                Current placement: <?php echo $escape($student['class_name'] ?? 'Not assigned'); ?>
                <?php if (!empty($student['stream_name'])): ?> - <?php echo $escape($student['stream_name']); ?><?php endif; ?> ·
                Status: <?php echo $escape(ucfirst($student['status'])); ?>
            </div>
        </div>

        <?php if ($history_error): ?>
            <div class="alert alert-warning"><?php echo $escape($history_error); ?></div>
        <?php endif; ?>

        <div class="card">
            <h2 class="h5">Enrollment history</h2>
            <p class="text-muted">Class and stream placements are retained by academic year.</p>
            <?php if (!$history_error && !$enrollments): ?>
                <div class="alert alert-info mb-0">No enrollment history is recorded yet. Run the migration to save the current placement as the starting year.</div>
            <?php elseif ($enrollments): ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead><tr><th>Academic year</th><th>Class</th><th>Stream</th><th>Outcome</th></tr></thead>
                        <tbody>
                            <?php foreach ($enrollments as $enrollment): ?>
                                <tr>
                                    <td><?php echo $escape($enrollment['year']); ?></td>
                                    <td><?php echo $escape($enrollment['class_name'] ?? 'Not assigned'); ?></td>
                                    <td><?php echo $escape($enrollment['stream_name'] ?? '-'); ?></td>
                                    <td><?php echo $escape(ucfirst($enrollment['status'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!$history_error): ?>
            <div class="card">
                <h2 class="h5">Records by academic year</h2>
                <?php if (!$history_years): ?>
                    <p class="text-muted mb-0">No year-based academic, attendance, or invoice records are available.</p>
                <?php endif; ?>
                <?php foreach ($history_years as $year): ?>
                    <?php
                    $year_enrollment = $enrollment_by_year[$year] ?? null;
                    $class_label = $year_enrollment['class_name'] ?? 'Class placement not recorded';
                    ?>
                    <section class="history-year">
                        <h3 class="h6"><?php echo $escape($year); ?> · <?php echo $escape($class_label); ?></h3>
                        <?php if (!empty($year_enrollment['stream_name'])): ?>
                            <p class="text-muted">Stream: <?php echo $escape($year_enrollment['stream_name']); ?></p>
                        <?php endif; ?>

                        <?php if (!empty($performance_by_year[$year])): ?>
                            <h4 class="h6 mt-3">Academic results</h4>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead><tr><th>Term</th><th>Recorded subject results</th><th>Average marks</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($performance_by_year[$year] as $result): ?>
                                            <tr>
                                                <td><?php echo $escape($result['term']); ?></td>
                                                <td><?php echo $escape($result['result_count']); ?></td>
                                                <td><?php echo $escape($result['average_marks']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($attendance_by_year[$year])): ?>
                            <?php $attendance = $attendance_by_year[$year]; ?>
                            <h4 class="h6 mt-3">Attendance</h4>
                            <p><?php echo $escape($attendance['present_days']); ?> present,
                                <?php echo $escape($attendance['late_days']); ?> late,
                                <?php echo $escape($attendance['absent_days']); ?> absent,
                                <?php echo $escape($attendance['excused_days']); ?> excused
                                (<?php echo $escape($attendance['total_days']); ?> recorded days)</p>
                        <?php endif; ?>

                        <?php if (isset($invoices_by_year[$year]) || isset($payments_by_year[$year])): ?>
                            <h4 class="h6 mt-3">Fees</h4>
                            <p>
                                Invoiced: KES <?php echo $escape(number_format((float)($invoices_by_year[$year]['total_amount'] ?? 0), 2)); ?>;
                                paid on invoices: KES <?php echo $escape(number_format((float)($invoices_by_year[$year]['paid_amount'] ?? 0), 2)); ?>;
                                completed payments: KES <?php echo $escape(number_format((float)($payments_by_year[$year]['paid_amount'] ?? 0), 2)); ?>.
                            </p>
                        <?php endif; ?>

                        <?php if (
                            empty($performance_by_year[$year])
                            && !isset($attendance_by_year[$year])
                            && !isset($invoices_by_year[$year])
                            && !isset($payments_by_year[$year])
                        ): ?>
                            <p class="text-muted mb-0">No academic, attendance, or fee records are available for this year.</p>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            </div>
            <div class="alert alert-info">
                Existing results, attendance, and fees can be summarized by year, but records created before enrollment history was introduced may not identify the class they belonged to. Future promotions retain class placement by year.
            </div>
        <?php endif; ?>
    </main>
    <?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
