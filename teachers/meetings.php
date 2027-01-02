<?php
date_default_timezone_set('Africa/Nairobi');
require_once __DIR__ . '/../live/live_meeting_livekit.php';
require_once __DIR__ . '/../live/zego_meeting_zego.php';
$active_page = 'meetings';
$teacherId = (int)($_SESSION['teacher_id'] ?? 0);
$schoolId = (int)($_SESSION['school_id'] ?? 0);
$teacherName = (string)($_SESSION['teacher_name'] ?? 'Teacher');
$meetingCsrf = $_SESSION['teacher_meeting_csrf'] ??= bin2hex(random_bytes(32));
$classOptions = [];
$studentOptions = [];
$teacherMeetings = [];
$meetingSchemaReady = false;
$meetingServer2SchemaReady = false;
$teacherClassId = 0;
$teacherStreamId = 0;
$meetingFlash = $_SESSION['teacher_meeting_flash'] ?? '';
unset($_SESSION['teacher_meeting_flash']);

try {
    $schemaCheck = $pdo->query("SHOW COLUMNS FROM school_live_meetings LIKE 'approval_status'");
    $meetingSchemaReady = (bool)$schemaCheck->fetch(PDO::FETCH_ASSOC);
    if ($meetingSchemaReady) {
        $providerColumn = $pdo->query("SHOW COLUMNS FROM school_live_meetings LIKE 'provider'")->fetch(PDO::FETCH_ASSOC);
        $meetingServer2SchemaReady = isset($providerColumn['Type']) && strpos((string)$providerColumn['Type'], "'zego'") !== false;
        $teacherContextStmt = $pdo->prepare('SELECT class_id, stream_id FROM teachers WHERE id = ? AND school_id = ? LIMIT 1');
        $teacherContextStmt->execute([$teacherId, $schoolId]);
        $teacherContext = $teacherContextStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $teacherClassId = (int)($teacherContext['class_id'] ?? 0);
        $teacherStreamId = (int)($teacherContext['stream_id'] ?? 0);
        $classStmt = $pdo->prepare("SELECT DISTINCT c.id, c.class_name FROM classes c LEFT JOIN teachers t ON t.class_id = c.id AND t.id = ? LEFT JOIN teacher_subjects ts ON ts.class_id = c.id AND ts.teacher_id = ? WHERE c.school_id = ? AND (t.id IS NOT NULL OR ts.teacher_id IS NOT NULL) ORDER BY c.class_name");
        $classStmt->execute([$teacherId, $teacherId, $schoolId]);
        $classOptions = $classStmt->fetchAll(PDO::FETCH_ASSOC);
        $studentStmt = $pdo->prepare("SELECT s.id, s.first_name, s.last_name, s.admission_number, c.class_name FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.school_id=? AND s.status='active' ORDER BY c.class_name,s.first_name,s.last_name");
        $studentStmt->execute([$schoolId]);
        $studentOptions = $studentStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    error_log('Teacher meeting setup failed: ' . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $meetingSchemaReady) {
    if (!hash_equals((string)$meetingCsrf, (string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['teacher_meeting_flash'] = 'Your session expired. Refresh the page and try again.';
    } else {
        $meetingAction = (string)($_POST['meeting_action'] ?? 'propose');
        if ($meetingAction === 'open_on_server') {
            $meetingId = filter_var($_POST['meeting_id'] ?? null, FILTER_VALIDATE_INT);
            $requestedServer = (string)($_POST['video_server'] ?? '');
            $provider = $requestedServer === 'server_2' ? 'zego' : 'livekit';
            if (!$meetingId || !in_array($requestedServer, ['server_1','server_2'], true)) {
                $_SESSION['teacher_meeting_flash'] = 'Choose a valid meeting and live server.';
            } elseif (($requestedServer === 'server_1' && !liveMeetingIsConfigured()) || ($requestedServer === 'server_2' && (!zegoMeetingIsConfigured() || !$meetingServer2SchemaReady))) {
                $_SESSION['teacher_meeting_flash'] = $requestedServer === 'server_2' && !$meetingServer2SchemaReady
                    ? 'Server 2 needs its database migration before it can be used.'
                    : 'That live server is not configured. Ask the school administrator to check Admin Settings.';
            } else {
                $stmt = $pdo->prepare("UPDATE school_live_meetings SET provider = ?, status = 'live' WHERE id = ? AND school_id = ? AND created_by_type = 'teacher' AND created_by_id = ? AND approval_status = 'approved' AND status IN ('scheduled','live') AND starts_at <= DATE_ADD(NOW(), INTERVAL 30 MINUTE) AND ends_at >= NOW()");
                $stmt->execute([$provider, (int)$meetingId, $schoolId, $teacherId]);
                if ($stmt->rowCount() || $stmt->errorCode() === '00000') {
                    $check = $pdo->prepare("SELECT id FROM school_live_meetings WHERE id = ? AND school_id = ? AND created_by_type = 'teacher' AND created_by_id = ? AND approval_status = 'approved' AND status = 'live' AND provider = ? LIMIT 1");
                    $check->execute([(int)$meetingId, $schoolId, $teacherId, $provider]);
                    if ($check->fetchColumn()) {
                        header('Location: ../live/meeting?id=' . (int)$meetingId);
                        exit;
                    }
                }
                $_SESSION['teacher_meeting_flash'] = 'This meeting can be opened only after school approval and within 30 minutes of its start time.';
            }
            header('Location: meetings');
            exit;
        }
        $title = trim((string)($_POST['title'] ?? ''));
        $audienceType = (string)($_POST['audience_type'] ?? '');
        $selectedStudentIds = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['student_ids'] ?? [])), static fn($id) => $id > 0)));
        $description = trim((string)($_POST['description'] ?? ''));
        $startAt = DateTime::createFromFormat('Y-m-d\\TH:i', (string)($_POST['starts_at'] ?? ''), new DateTimeZone('Africa/Nairobi'));
        $endAt = DateTime::createFromFormat('Y-m-d\\TH:i', (string)($_POST['ends_at'] ?? ''), new DateTimeZone('Africa/Nairobi'));
        $allowedClassIds = array_map(static fn($row) => (int)$row['id'], $classOptions);
        $titleLength = function_exists('mb_strlen') ? mb_strlen($title) : strlen($title);
        $allowedStudentIds = array_map(static fn($row) => (int)$row['id'], $studentOptions);
        $selectedStudentsValid = $audienceType !== 'selected_students' || ($selectedStudentIds && !array_diff($selectedStudentIds, $allowedStudentIds));
        $streamAudienceValid = $audienceType !== 'stream_students' || ($teacherClassId > 0 && $teacherStreamId > 0);
        if ($title === '' || $titleLength > 200 || !$startAt || !$endAt || $endAt <= $startAt || !in_array($audienceType, ['stream_students','school_students','selected_students'], true) || !$selectedStudentsValid || !$streamAudienceValid) {
            $_SESSION['teacher_meeting_flash'] = 'Enter valid meeting details and choose your stream, all school students, or selected students.';
        } else {
            try {
                $roomName = 'kehub-' . $schoolId . '-' . bin2hex(random_bytes(10));
                $pdo->beginTransaction();
                $meetingClassId = $audienceType === 'stream_students' ? $teacherClassId : null;
                $meetingStreamId = $audienceType === 'stream_students' ? $teacherStreamId : null;
                $stmt = $pdo->prepare("INSERT INTO school_live_meetings (school_id,title,meeting_type,audience_type,class_id,stream_id,description,starts_at,ends_at,provider,provider_room_name,status,approval_status,created_by_type,created_by_id) VALUES (?,?,'student_tutoring',?,?,?,?,?,?, 'livekit',?,'scheduled','pending','teacher',?)");
                $stmt->execute([$schoolId, $title, $audienceType, $meetingClassId, $meetingStreamId, $description !== '' ? $description : null, $startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s'), $roomName, $teacherId]);
                $meetingId = (int)$pdo->lastInsertId();
                if ($audienceType === 'selected_students') {
                    $inviteStmt = $pdo->prepare("INSERT INTO school_live_meeting_invites (meeting_id,invitee_type,invitee_id,invitee_name,status) SELECT ?, 'student', s.id, CONCAT_WS(' ',s.first_name,s.last_name), 'invited' FROM students s WHERE s.id=? AND s.school_id=? AND s.status='active'");
                    foreach ($selectedStudentIds as $studentId) $inviteStmt->execute([$meetingId, $studentId, $schoolId]);
                }
                $pdo->commit();
                $_SESSION['teacher_meeting_flash'] = 'Tutoring request sent to the school for approval. Parents and students will see it after approval.';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Teacher meeting proposal failed: ' . $e->getMessage());
                $_SESSION['teacher_meeting_flash'] = 'The tutoring request could not be submitted.';
            }
        }
    }
    header('Location: meetings');
    exit;
}

if ($meetingSchemaReady) {
    try {
        $stmt = $pdo->prepare('SELECT m.*, c.class_name, st.stream_name FROM school_live_meetings m LEFT JOIN classes c ON c.id=m.class_id LEFT JOIN streams st ON st.id=m.stream_id WHERE m.school_id=? AND m.created_by_type=\'teacher\' AND m.created_by_id=? ORDER BY m.created_at DESC LIMIT 100');
        $stmt->execute([$schoolId, $teacherId]);
        $teacherMeetings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('Teacher meeting list failed: ' . $e->getMessage());
    }
}
?>
<!doctype html>
<html lang="en"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#FF6B35">
    <title>Tutoring Meetings - <?php echo htmlspecialchars($teacherName, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        body{margin:0;background:#F0F4F9;color:#202124;font:14px Roboto,Arial,sans-serif}.teacher-meetings{padding:92px 28px 32px;margin-left:256px}.teacher-meeting-panel{margin:0 0 18px;padding:20px;border:1px solid #dadce0;border-radius:14px;background:#F0F4F9}.teacher-meeting-panel h2{font-size:18px;font-weight:600}.teacher-meeting-panel .form-control,.teacher-meeting-panel .form-select{min-height:44px;background:#F0F4F9;border-color:#c8cdd2}.teacher-meeting-list{display:grid;gap:12px}.teacher-meeting-row{padding:14px 0;border-top:1px solid #dadce0}.teacher-meeting-row h3{margin:0 0 5px;font-size:16px}.teacher-meeting-meta{color:#5f6368;margin:0}.teacher-meeting-state{display:inline-flex;margin-top:8px;padding:4px 10px;border-radius:20px;background:#e8eaed;color:#3c4043;font-size:12px}.teacher-meeting-state.pending{background:#fef7e0;color:#8a5b00}.teacher-meeting-state.approved{background:#e6f4ea;color:#137333}.teacher-meeting-state.rejected{background:#fce8e6;color:#b3261e}.teacher-meeting-submit{min-height:42px;padding:9px 18px;border:0;border-radius:22px;background:#e87524;color:white;font-weight:600}@media(max-width:768px){.teacher-meetings{margin-left:0;padding:88px 14px 28px}.teacher-meeting-panel{padding:16px 13px}}
    </style>
</head><body>
<?php require __DIR__ . '/includes/header.php'; require __DIR__ . '/includes/sidebar.php'; ?>
<main class="teacher-meetings" id="mainContent">
    <h1>Tutoring Meetings</h1><p>Propose a session for your stream, the whole school, or selected students. After school approval, open it on a live server so students and parents can join.</p>
    <?php if ($meetingFlash): ?><div class="alert alert-info"><?php echo htmlspecialchars($meetingFlash, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <?php if (!$meetingSchemaReady): ?>
        <section class="teacher-meeting-panel"><h2>Meeting approval setup needed</h2><p>Apply <code>live/migrate_teacher_meeting_approval.sql</code> to <code>users_db</code> after the live meetings migration.</p></section>
    <?php else: ?>
        <section class="teacher-meeting-panel"><h2>Propose tutoring</h2><p>Choose your stream, all students in the school, or specific students. The school reviews the request before families can see it.</p>
            <?php if (!$classOptions): ?><p>You do not have an assigned class available for tutoring.</p><?php else: ?>
            <form method="post" class="row g-3"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)$meetingCsrf, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="col-12 col-md-6"><label class="form-label" for="tutoringTitle">Session title</label><input class="form-control" id="tutoringTitle" name="title" maxlength="200" required placeholder="Example: Grade 8 Mathematics revision"></div>
                <div class="col-12 col-md-6"><label class="form-label" for="tutoringAudience">Students invited</label><select class="form-select" id="tutoringAudience" name="audience_type" required><option value="">Choose students</option><?php if ($teacherClassId > 0 && $teacherStreamId > 0): ?><option value="stream_students">Students in my stream</option><?php endif; ?><option value="school_students">All students in the school</option><option value="selected_students">Selected students</option></select></div>
                <div class="col-12 d-none" id="selectedStudentsWrap"><label class="form-label" for="tutoringStudents">Select any students in this school</label><select class="form-select" id="tutoringStudents" name="student_ids[]" multiple size="6"><?php foreach($studentOptions as $student): ?><option value="<?php echo (int)$student['id']; ?>"><?php echo htmlspecialchars(($student['class_name'] ?? 'No class') . ' · ' . $student['first_name'] . ' ' . $student['last_name'] . (!empty($student['admission_number']) ? ' · ' . $student['admission_number'] : ''), ENT_QUOTES, 'UTF-8'); ?></option><?php endforeach; ?></select><small class="form-text">Hold Ctrl or Command to select multiple students.</small></div>
                <div class="col-12 col-sm-6"><label class="form-label" for="tutoringStart">Starts</label><input class="form-control" type="datetime-local" id="tutoringStart" name="starts_at" required></div>
                <div class="col-12 col-sm-6"><label class="form-label" for="tutoringEnd">Ends</label><input class="form-control" type="datetime-local" id="tutoringEnd" name="ends_at" required></div>
                <div class="col-12"><label class="form-label" for="tutoringDetails">Purpose and topics</label><textarea class="form-control" id="tutoringDetails" name="description" maxlength="2000" placeholder="Explain what students will work on and what they should prepare."></textarea></div>
                <div class="col-12"><button class="teacher-meeting-submit" type="submit"><span class="material-symbols-outlined align-middle">send</span> Send for school approval</button></div>
            </form><?php endif; ?>
        </section>
        <section class="teacher-meeting-panel"><h2>My requests</h2><?php if (!$teacherMeetings): ?><p>No tutoring requests yet.</p><?php else: ?><div class="teacher-meeting-list"><?php foreach($teacherMeetings as $meeting): ?><article class="teacher-meeting-row"><h3><?php echo htmlspecialchars($meeting['title'], ENT_QUOTES, 'UTF-8'); ?></h3><p class="teacher-meeting-meta"><?php echo htmlspecialchars($meeting['audience_type'] === 'stream_students' ? (($meeting['class_name'] ?? 'Class') . ' · ' . ($meeting['stream_name'] ?? 'My stream')) : ($meeting['audience_type'] === 'school_students' ? 'All students in the school' : 'Selected students'), ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars(date('D, M j, Y · g:i a', strtotime($meeting['starts_at'])), ENT_QUOTES, 'UTF-8'); ?></p><span class="teacher-meeting-state <?php echo htmlspecialchars($meeting['approval_status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(ucfirst(str_replace('_',' ',$meeting['approval_status'])), ENT_QUOTES, 'UTF-8'); ?></span><?php if (!empty($meeting['rejection_reason'])): ?><p class="teacher-meeting-meta mt-2">School note: <?php echo htmlspecialchars($meeting['rejection_reason'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?><?php if ($meeting['approval_status'] === 'approved' && $meeting['status'] !== 'ended' && $meeting['status'] !== 'cancelled'): ?><div class="d-flex flex-wrap gap-2 mt-3"><form method="post"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)$meetingCsrf, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="meeting_action" value="open_on_server"><input type="hidden" name="meeting_id" value="<?php echo (int)$meeting['id']; ?>"><input type="hidden" name="video_server" value="server_1"><button class="teacher-meeting-submit" type="submit" <?php echo liveMeetingIsConfigured() ? '' : 'disabled title="Server 1 is not configured"'; ?>>Open on Server 1</button></form><form method="post"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)$meetingCsrf, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="meeting_action" value="open_on_server"><input type="hidden" name="meeting_id" value="<?php echo (int)$meeting['id']; ?>"><input type="hidden" name="video_server" value="server_2"><button class="teacher-meeting-submit" type="submit" <?php echo (zegoMeetingIsConfigured() && $meetingServer2SchemaReady) ? '' : 'disabled title="Server 2 is not configured or its database update is missing"'; ?>>Open on Server 2</button></form></div><?php endif; ?></article><?php endforeach; ?></div><?php endif; ?></section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/copywrite.php'; ?>
<script>
const tutoringAudience = document.getElementById('tutoringAudience');
const selectedStudentsWrap = document.getElementById('selectedStudentsWrap');
const tutoringStudents = document.getElementById('tutoringStudents');
if (tutoringAudience) tutoringAudience.addEventListener('change', () => {
    const selecting = tutoringAudience.value === 'selected_students';
    selectedStudentsWrap.classList.toggle('d-none', !selecting);
    tutoringStudents.required = selecting;
});
</script>
</body></html>
