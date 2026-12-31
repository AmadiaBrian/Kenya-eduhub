<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$meetingId = filter_var($_POST['meeting_id'] ?? null, FILTER_VALIDATE_INT);
$attendanceId = (int) ($_SESSION['live_meeting_attendance'][(int) $meetingId] ?? 0);
$csrfToken = (string) ($_SESSION['live_meeting_csrf'] ?? '');
$postedCsrf = (string) ($_POST['csrf_token'] ?? '');
if (!$meetingId || !$attendanceId || $csrfToken === '' || !hash_equals($csrfToken, $postedCsrf)) {
    http_response_code(403);
    exit;
}

try {
    $stmt = $pdo->prepare('UPDATE school_live_meeting_attendance SET left_at = COALESCE(left_at, NOW()) WHERE id = ? AND meeting_id = ?');
    $stmt->execute([$attendanceId, (int) $meetingId]);
    unset($_SESSION['live_meeting_attendance'][(int) $meetingId]);
    http_response_code(204);
} catch (Throwable $e) {
    error_log('Live meeting attendance close failed: ' . $e->getMessage());
    http_response_code(500);
}
