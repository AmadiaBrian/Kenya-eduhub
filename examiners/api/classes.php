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
    $stmt = $pdo->prepare("SELECT c.id, c.class_name, c.class_level, c.capacity, c.sort_order,
                                  (SELECT COUNT(*) FROM streams st WHERE st.class_id = c.id) AS stream_count,
                                  (SELECT COUNT(*) FROM students s WHERE s.school_id = c.school_id AND s.class_id = c.id) AS student_count
                           FROM classes c
                           WHERE c.school_id = ?
                           ORDER BY c.sort_order, c.class_name");
    $stmt->execute([$schoolId]);
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (Throwable $e) {
    error_log('Examiners classes API failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not load class records']);
}
