<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['examiner_id']) || empty($_SESSION['examiner_token']) || empty($_SESSION['examiner_school_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Examiner session required']);
    exit;
}

try {
    $sessionStmt = $pdo->prepare('SELECT 1 FROM examiner_sessions WHERE examiner_id = ? AND session_token = ? AND expires_at > NOW() LIMIT 1');
    $sessionStmt->execute([(int) $_SESSION['examiner_id'], (string) $_SESSION['examiner_token']]);
    if (!$sessionStmt->fetchColumn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Examiner session expired']);
        exit;
    }

    $schoolId = (int) $_SESSION['examiner_school_id'];
    $stmt = $pdo->prepare("SELECT s.id, s.admission_number, s.first_name, s.last_name, s.gender, s.status,
                                  COALESCE(se.class_id, s.class_id) AS class_id,
                                  COALESCE(se.stream_id, s.stream_id) AS stream_id,
                                  c.class_name, c.class_level, st.stream_name
                           FROM students s
                           LEFT JOIN student_enrollments se ON se.id = (
                               SELECT se2.id
                               FROM student_enrollments se2
                               JOIN academic_years ay2 ON ay2.id = se2.academic_year_id AND ay2.school_id = se2.school_id
                               WHERE se2.school_id = s.school_id AND se2.student_id = s.id
                               ORDER BY ay2.year DESC, se2.id DESC
                               LIMIT 1
                           )
                           LEFT JOIN classes c ON c.id = COALESCE(se.class_id, s.class_id)
                           LEFT JOIN streams st ON st.id = COALESCE(se.stream_id, s.stream_id)
                           WHERE s.school_id = ?
                           ORDER BY c.sort_order, c.class_name, st.stream_name, s.admission_number");
    $stmt->execute([$schoolId]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $classStmt = $pdo->prepare("SELECT id, class_name, class_level
                                FROM classes
                                WHERE school_id = ?
                                ORDER BY sort_order, class_name");
    $classStmt->execute([$schoolId]);
    $classes = $classStmt->fetchAll(PDO::FETCH_ASSOC);

    $streamStmt = $pdo->prepare("SELECT st.id, st.stream_name, st.class_id, c.class_name
                                 FROM streams st
                                 JOIN classes c ON c.id = st.class_id AND c.school_id = ?
                                 ORDER BY c.sort_order, c.class_name, st.stream_name");
    $streamStmt->execute([$schoolId]);
    $streams = $streamStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $students, 'classes' => $classes, 'streams' => $streams]);
} catch (Throwable $e) {
    error_log('Examiners students API failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not load student records']);
}
