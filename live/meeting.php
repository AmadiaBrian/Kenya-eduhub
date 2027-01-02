<?php
date_default_timezone_set('Africa/Nairobi');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/live_meeting_livekit.php';
require_once __DIR__ . '/zego_meeting_zego.php';

$meetingId = filter_var($_GET['id'] ?? $_POST['meeting_id'] ?? null, FILTER_VALIDATE_INT);
if (!$meetingId) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
try {
    $stmt = $pdo->prepare('SELECT * FROM school_live_meetings WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $meetingId]);
    $meeting = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Live meeting lookup failed: ' . $e->getMessage());
    http_response_code(503);
    $meetingSetupError = 'Live meeting database setup is not available yet. Ask the school administrator to apply live/migrate_live_meetings.sql.';
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#FF6B35"><title>Meeting setup needed</title></head><body style="margin:0;padding:32px;background:#F0F4F9;color:#202124;font:16px Arial,sans-serif"><main style="max-width:640px;margin:10vh auto;padding:24px;border:1px solid #dadce0;border-radius:14px"><h1>Meeting setup needed</h1><p><?php echo htmlspecialchars($meetingSetupError, ENT_QUOTES, 'UTF-8'); ?></p></main></body></html><?php
    exit;
}
if (!$meeting) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
$failureMessage = '';
$teacherMeetingJoinable = (string)($meeting['created_by_type'] ?? '') !== 'teacher'
    || ((string)($meeting['approval_status'] ?? '') === 'approved' && (string)($meeting['status'] ?? '') === 'live');
$isServer2Meeting = (string) ($meeting['provider'] ?? 'livekit') === 'zego';
$meetingServerConfigured = $isServer2Meeting ? zegoMeetingIsConfigured() : liveMeetingIsConfigured();
$inviteRecord = null;
$inviteToken = trim((string) ($_GET['invite'] ?? $_POST['invite'] ?? ''));
if ($inviteToken !== '' && preg_match('/^[a-f0-9]{64}$/i', $inviteToken)) {
    try {
        $stmt = $pdo->prepare("SELECT id, invitee_name FROM school_live_meeting_invites WHERE meeting_id = ? AND invitee_type = 'guest' AND access_token_hash = ? AND status = 'invited' LIMIT 1");
        $stmt->execute([(int) $meetingId, hash('sha256', $inviteToken)]);
        $inviteRecord = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) {
        error_log('Meeting invitation lookup failed: ' . $e->getMessage());
    }
}

$participant = null;
$isHost = false;
$schoolId = (int) $meeting['school_id'];
if (!empty($_SESSION['school_id']) && (int) $_SESSION['school_id'] === $schoolId && !empty($_SESSION['school_token'])) {
    try {
        $stmt = $pdo->prepare('SELECT id FROM school_sessions WHERE session_token = ? AND expires_at > NOW() LIMIT 1');
        $stmt->execute([(string) $_SESSION['school_token']]);
        if ($stmt->fetchColumn()) {
            $participant = ['type' => 'school', 'id' => $schoolId, 'name' => (string) ($_SESSION['school_name'] ?? 'School host')];
            $isHost = true;
        }
    } catch (Throwable $e) {
        error_log('School meeting session check failed: ' . $e->getMessage());
    }
}

if (!$participant && !empty($_SESSION['teacher_id']) && !empty($_SESSION['teacher_session_token'])) {
    try {
        $stmt = $pdo->prepare("SELECT t.id, t.school_id, t.teacher_type, t.class_id, t.stream_id, CONCAT_WS(' ', t.first_name, t.last_name) AS full_name FROM teacher_sessions ts JOIN teachers t ON t.id = ts.teacher_id WHERE ts.teacher_id = ? AND ts.session_token = ? AND ts.expires_at > NOW() AND t.school_id = ? LIMIT 1");
        $stmt->execute([(int) $_SESSION['teacher_id'], (string) $_SESSION['teacher_session_token'], $schoolId]);
        $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($teacher) {
            $teacherAllowed = $meeting['audience_type'] === 'school_staff'
                || (($meeting['created_by_type'] ?? '') === 'teacher' && (int)($meeting['created_by_id'] ?? 0) === (int)$teacher['id'] && $teacherMeetingJoinable);
            if (!$teacherAllowed && in_array($meeting['audience_type'], ['class_students', 'class_parents', 'stream_students'], true)) {
                if ($teacher['teacher_type'] === 'class_teacher' && (int) $teacher['class_id'] === (int) $meeting['class_id'] && (empty($meeting['stream_id']) || (int) $teacher['stream_id'] === (int) $meeting['stream_id'])) {
                    $teacherAllowed = true;
                } elseif ($teacher['teacher_type'] === 'subject_teacher') {
                    $stmt = $pdo->prepare('SELECT 1 FROM teacher_subjects WHERE teacher_id = ? AND class_id = ? LIMIT 1');
                    $stmt->execute([(int) $teacher['id'], (int) $meeting['class_id']]);
                    $teacherAllowed = (bool) $stmt->fetchColumn();
                }
            }
            if ($teacherAllowed) {
                $participant = ['type' => 'teacher', 'id' => (int) $teacher['id'], 'name' => (string) $teacher['full_name']];
            }
        }
    } catch (Throwable $e) {
        error_log('Teacher meeting access check failed: ' . $e->getMessage());
    }
}

if (!$participant && !empty($_SESSION['parent_id']) && !empty($_SESSION['parent_session_token'])) {
    try {
        $stmt = $pdo->prepare("SELECT p.id, p.school_id, CONCAT_WS(' ', p.first_name, p.last_name) AS full_name FROM parent_sessions ps JOIN parents p ON p.id = ps.parent_id WHERE ps.parent_id = ? AND ps.session_token = ? AND ps.expires_at > NOW() AND p.school_id = ? LIMIT 1");
        $stmt->execute([(int) $_SESSION['parent_id'], (string) $_SESSION['parent_session_token'], $schoolId]);
        $parent = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($parent && $teacherMeetingJoinable) {
            $parentAllowed = $meeting['audience_type'] === 'school_parents';
            if (!$parentAllowed && $meeting['audience_type'] === 'school_students') {
                $stmt = $pdo->prepare("SELECT 1 FROM student_parents sp JOIN students s ON s.id = sp.student_id WHERE sp.parent_id = ? AND s.school_id = ? AND s.status = 'active' LIMIT 1");
                $stmt->execute([(int)$parent['id'], $schoolId]);
                $parentAllowed = (bool)$stmt->fetchColumn();
            }
            if (!$parentAllowed && $meeting['audience_type'] === 'selected_students') {
                $stmt = $pdo->prepare("SELECT 1 FROM school_live_meeting_invites mi JOIN student_parents sp ON sp.student_id = mi.invitee_id JOIN students s ON s.id = sp.student_id WHERE mi.meeting_id = ? AND mi.invitee_type = 'student' AND mi.status = 'invited' AND sp.parent_id = ? AND s.school_id = ? AND s.status = 'active' LIMIT 1");
                $stmt->execute([(int)$meetingId, (int)$parent['id'], $schoolId]);
                $parentAllowed = (bool)$stmt->fetchColumn();
            }
            if (!$parentAllowed && in_array($meeting['audience_type'], ['class_parents', 'class_students', 'stream_students'], true)) {
                $sql = "SELECT 1 FROM student_parents sp JOIN students s ON s.id = sp.student_id WHERE sp.parent_id = ? AND s.school_id = ? AND s.class_id = ? AND s.status = 'active'";
                $params = [(int) $parent['id'], $schoolId, (int) $meeting['class_id']];
                if (!empty($meeting['stream_id'])) {
                    $sql .= ' AND s.stream_id = ?';
                    $params[] = (int) $meeting['stream_id'];
                }
                $sql .= ' LIMIT 1';
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $parentAllowed = (bool) $stmt->fetchColumn();
            }
            if ($parentAllowed) {
                $participant = ['type' => 'parent', 'id' => (int) $parent['id'], 'name' => (string) $parent['full_name']];
            }
        }
    } catch (Throwable $e) {
        error_log('Parent meeting access check failed: ' . $e->getMessage());
    }
}

if (!$participant && $teacherMeetingJoinable && !empty($_SESSION['user_id']) && in_array($meeting['audience_type'], ['class_students','stream_students','school_students','selected_students'], true)) {
    try {
        $stmt = $pdo->prepare("SELECT u.id, u.name, sa.student_id FROM school_student_accounts sa JOIN users u ON u.id = sa.user_id WHERE sa.user_id = ? AND sa.school_id = ? AND sa.status = 'active' AND u.role = 'user' LIMIT 1");
        $stmt->execute([(int) $_SESSION['user_id'], $schoolId]);
        $studentAccount = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($studentAccount) {
            if ($meeting['audience_type'] === 'selected_students') {
                $stmt = $pdo->prepare("SELECT s.id FROM students s JOIN school_live_meeting_invites mi ON mi.invitee_id=s.id AND mi.meeting_id=? AND mi.invitee_type='student' AND mi.status='invited' WHERE s.id=? AND s.school_id=? AND s.status='active' LIMIT 1");
                $stmt->execute([(int)$meetingId, (int)$studentAccount['student_id'], $schoolId]);
            } elseif ($meeting['audience_type'] === 'school_students') {
                $stmt = $pdo->prepare("SELECT s.id FROM students s WHERE s.id=? AND s.school_id=? AND s.status='active' LIMIT 1");
                $stmt->execute([(int)$studentAccount['student_id'], $schoolId]);
            } else {
                $stmt = $pdo->prepare("SELECT s.id FROM students s WHERE s.id = ? AND s.school_id = ? AND s.class_id = ? AND s.status = 'active' AND (? IS NULL OR s.stream_id = ?) LIMIT 1");
                $streamId = !empty($meeting['stream_id']) ? (int) $meeting['stream_id'] : null;
                $stmt->execute([(int) $studentAccount['student_id'], $schoolId, (int) $meeting['class_id'], $streamId, $streamId]);
            }
            if ($stmt->fetchColumn()) {
                $participant = ['type' => 'student', 'id' => (int) $studentAccount['student_id'], 'name' => (string) $studentAccount['name']];
            }
        }
    } catch (Throwable $e) {
        error_log('Student meeting account check failed: ' . $e->getMessage());
    }
}

$isGuest = false;
if (!$participant && $inviteRecord) {
    $isGuest = true;
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_meeting'])) {
        $guestName = trim((string) ($_POST['participant_name'] ?? ''));
        $guestNameLength = function_exists('mb_strlen') ? mb_strlen($guestName) : strlen($guestName);
        if ($guestName === '' || $guestNameLength > 100) {
            $failureMessage = 'Enter your name (up to 100 characters) to join.';
        } else {
            $_SESSION['live_meeting_guest_names'][(int) $meetingId] = $guestName;
            $guestIdentityKey = 'live_meeting_guest_identity_' . (int) $meetingId . '_' . (int) $inviteRecord['id'];
            if (empty($_SESSION[$guestIdentityKey])) {
                $_SESSION[$guestIdentityKey] = 'guest-' . (int) $inviteRecord['id'] . '-' . bin2hex(random_bytes(8));
            }
            $participant = ['type' => 'guest', 'id' => (int) $inviteRecord['id'], 'name' => $guestName, 'identity' => (string) $_SESSION[$guestIdentityKey]];
        }
    }
}

if (!$participant && !$isGuest) {
    http_response_code(403);
    $failureMessage = 'This meeting requires a valid invitation or an eligible signed-in account.';
}
if ($meeting['status'] === 'cancelled') {
    http_response_code(410);
    $failureMessage = 'This meeting has been cancelled.';
    $participant = null;
    $isGuest = false;
}
$nowTimestamp = time();
$startTimestamp = strtotime((string) $meeting['starts_at']);
$endTimestamp = strtotime((string) $meeting['ends_at']);
if ($meeting['status'] === 'ended' || $nowTimestamp > $endTimestamp + 1800) {
    http_response_code(410);
    $failureMessage = 'This meeting has ended.';
    $participant = null;
    $isGuest = false;
} elseif ($nowTimestamp < $startTimestamp - 1800) {
    $failureMessage = 'This meeting room opens 30 minutes before its scheduled start.';
    $participant = null;
    $isGuest = false;
}

$csrfToken = $_SESSION['live_meeting_csrf'] ?? '';
if ($csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['live_meeting_csrf'] = $csrfToken;
}
$liveKitToken = null;
$zegoToken = null;
$attendanceId = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_meeting']) && $participant && !$failureMessage) {
    if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
        $failureMessage = 'Your session expired. Refresh the page and try again.';
        $participant = null;
    } elseif (!$meetingServerConfigured) {
        $failureMessage = ($isServer2Meeting ? 'Server 2' : 'Server 1') . ' is not configured. Ask the school administrator to check Admin Settings.';
    }
}
if ($participant && !$failureMessage && $meetingServerConfigured) {
    try {
        $participantIdentity = (string) ($participant['identity'] ?? ($participant['type'] . '-' . (int) $participant['id']));
        if ($isServer2Meeting) {
            $zegoToken = createZegoToken04((int) $zegoConfig['app_id'], $participantIdentity, (string) $zegoConfig['server_secret'], 3600);
        } else {
            $liveKitToken = createLiveMeetingToken((string) $meeting['provider_room_name'], $participantIdentity, (string) $participant['name'], true, $isHost);
        }
        $stmt = $pdo->prepare('INSERT INTO school_live_meeting_attendance (meeting_id, participant_type, participant_id, participant_identity, participant_name, joined_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $stmt->execute([(int) $meetingId, (string) $participant['type'], (int) $participant['id'], $participantIdentity, (string) $participant['name']]);
        $attendanceId = (int) $pdo->lastInsertId();
        $_SESSION['live_meeting_attendance'][(int) $meetingId] = $attendanceId;
        if ($meeting['status'] === 'scheduled') {
            $stmt = $pdo->prepare("UPDATE school_live_meetings SET status = 'live' WHERE id = ? AND status = 'scheduled'");
            $stmt->execute([(int) $meetingId]);
        }
    } catch (Throwable $e) {
        error_log('Live meeting token or attendance creation failed: ' . $e->getMessage());
        $liveKitToken = null;
        $zegoToken = null;
        $failureMessage = 'The live meeting could not start. Check the selected server settings and try again.';
    }
}
$meetingTokenReady = $isServer2Meeting ? $zegoToken !== null : $liveKitToken !== null;

$appRootPath = rtrim(str_replace('\\', '/', dirname(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/live/meeting.php')))), '/');
$meetingBackRole = (string) ($participant['type'] ?? '');
if ($meetingBackRole === '' && !empty($_SESSION['parent_id'])) {
    $meetingBackRole = 'parent';
}
$meetingBackPath = match ($meetingBackRole) {
    'school' => '/schools/meetings',
    'parent' => '/parents/meetings',
    'teacher' => '/teachers/dashboard',
    'student' => '/dashboard/dashboard',
    default => '/',
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title><?php echo htmlspecialchars($meeting['title'], ENT_QUOTES, 'UTF-8'); ?> - Live Meeting</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; background: #0f1115; color: #f1f3f4; font: 14px Roboto, Arial, sans-serif; }
        .meeting-shell { min-height: 100vh; display: flex; flex-direction: column; }
        .meeting-topbar { min-height: 64px; display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 12px 20px; border-bottom: 1px solid #292d34; background: #17191e; }
        .meeting-title { min-width: 0; }
        .meeting-title h1 { margin: 0; font-size: 17px; font-weight: 500; overflow-wrap: anywhere; }
        .meeting-subtitle { margin-top: 4px; color: #aeb4bf; font-size: 12px; }
        .meeting-topbar a { color: #d5d9e0; text-decoration: none; }
        .meeting-content { width: min(100%, 1280px); margin: 0 auto; padding: 24px; flex: 1; }
        .meeting-setup, .meeting-status-card { max-width: 620px; margin: 8vh auto 0; padding: 24px; border: 1px solid #343941; border-radius: 16px; background: #1a1d23; }
        .meeting-setup h2, .meeting-status-card h2 { margin: 0 0 8px; font-size: 21px; font-weight: 500; }
        .meeting-setup p, .meeting-status-card p { color: #b5bac4; line-height: 1.55; }
        .meeting-setup .form-control { width: 100%; min-height: 46px; margin: 12px 0; padding: 10px 12px; border: 1px solid #505762; border-radius: 8px; background: #17191e; color: #fff; font: inherit; }
        .meeting-button { min-height: 42px; padding: 9px 16px; border: 0; border-radius: 22px; background: #e87524; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        .meeting-button:hover { background: #cf6218; }
        .meeting-error { padding: 12px 14px; border: 1px solid #5a302c; border-radius: 10px; background: #2c1c1b; color: #f6b9b3; line-height: 1.5; }
        .meeting-layout { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 16px; min-height: calc(100vh - 145px); }
        .server2-meeting-room { width: 100%; height: min(80vh, 900px); min-height: 560px; overflow: hidden; border: 1px solid #343941; border-radius: 14px; background: #1a1d23; }
        .meeting-stage { min-width: 0; display: flex; flex-direction: column; gap: 12px; }
        .meeting-grid { flex: 1; min-height: 320px; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); align-content: center; gap: 12px; }
        .meeting-tile { position: relative; min-height: 210px; overflow: hidden; border: 1px solid #353a43; border-radius: 14px; background: #20242b; }
        .meeting-tile video { width: 100%; height: 100%; min-height: 210px; display: block; object-fit: cover; }
        .meeting-tile audio { display: none; }
        .meeting-tile-name { position: absolute; left: 10px; bottom: 10px; padding: 5px 9px; border-radius: 12px; background: rgba(12,14,18,.72); color: #fff; font-size: 12px; }
        .meeting-controls { display: flex; justify-content: center; flex-wrap: wrap; gap: 9px; padding: 12px; border: 1px solid #343941; border-radius: 14px; background: #1a1d23; }
        .meeting-controls button { min-width: 44px; min-height: 44px; padding: 8px 13px; border: 1px solid #444a54; border-radius: 22px; background: #272b33; color: #f1f3f4; font: inherit; cursor: pointer; }
        .meeting-controls button:hover { background: #343a45; }
        .meeting-controls .leave-button { border-color: #c5221f; background: #c5221f; }
        .meeting-chat { min-height: 0; display: flex; flex-direction: column; border: 1px solid #343941; border-radius: 14px; background: #1a1d23; overflow: hidden; }
        .meeting-chat h2 { margin: 0; padding: 14px; border-bottom: 1px solid #343941; font-size: 15px; font-weight: 500; }
        .meeting-chat-list { flex: 1; min-height: 200px; max-height: calc(100vh - 270px); overflow-y: auto; padding: 12px; }
        .meeting-chat-item { margin-bottom: 11px; overflow-wrap: anywhere; line-height: 1.45; }
        .meeting-chat-item strong { display: block; margin-bottom: 2px; color: #ffb184; font-size: 12px; }
        .meeting-chat-form { display: flex; gap: 6px; padding: 10px; border-top: 1px solid #343941; }
        .meeting-chat-form input { min-width: 0; flex: 1; height: 40px; padding: 8px 10px; border: 1px solid #444a54; border-radius: 20px; background: #111318; color: #fff; font: inherit; }
        .meeting-chat-form button { width: 40px; height: 40px; border: 0; border-radius: 50%; background: #e87524; color: #fff; cursor: pointer; }
        .meeting-footer { padding: 10px; color: #9298a2; font-size: 11px; text-align: center; }
        @media(max-width:850px) { .meeting-layout { grid-template-columns: 1fr; } .meeting-chat-list { max-height: 260px; } }
        @media(max-width:560px) { .meeting-topbar { padding: 10px 12px; } .meeting-content { padding: 12px; } .meeting-grid { min-height: 230px; } .meeting-tile, .meeting-tile video { min-height: 190px; } .server2-meeting-room { height: 78vh; min-height: 520px; } .meeting-setup, .meeting-status-card { margin-top: 4vh; padding: 19px 15px; } .meeting-controls button { flex: 1 1 42%; } }
    </style>
</head>
<body>
<div class="meeting-shell">
    <header class="meeting-topbar">
        <div class="meeting-title"><h1><?php echo htmlspecialchars($meeting['title'], ENT_QUOTES, 'UTF-8'); ?></h1><div class="meeting-subtitle"><?php echo htmlspecialchars(date('M j, Y · g:i a', strtotime($meeting['starts_at'])) . '–' . date('g:i a', strtotime($meeting['ends_at'])), ENT_QUOTES, 'UTF-8'); ?></div></div>
        <a href="<?php echo htmlspecialchars($appRootPath . $meetingBackPath, ENT_QUOTES, 'UTF-8'); ?>">Close</a>
    </header>
    <main class="meeting-content">
        <?php if ($failureMessage): ?>
            <section class="meeting-status-card"><h2>Meeting not ready</h2><div class="meeting-error"><?php echo htmlspecialchars($failureMessage, ENT_QUOTES, 'UTF-8'); ?></div><?php if ($inviteRecord && !$participant && $meeting['status'] !== 'cancelled' && $meeting['status'] !== 'ended' && $nowTimestamp <= $endTimestamp + 1800 && $nowTimestamp >= $startTimestamp - 1800 && $meetingServerConfigured): ?><form method="post" class="meeting-setup"><input type="hidden" name="meeting_id" value="<?php echo (int) $meetingId; ?>"><input type="hidden" name="invite" value="<?php echo htmlspecialchars($inviteToken, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"><label for="guestName">Your name</label><input class="form-control" id="guestName" name="participant_name" maxlength="100" required autocomplete="name" placeholder="Enter your name"><button class="meeting-button" type="submit" name="join_meeting" value="1">Join meeting</button></form><?php endif; ?></section>
        <?php elseif (!$meetingTokenReady): ?>
            <section class="meeting-status-card"><h2>Live meeting setup needed</h2><p>Server <?php echo $isServer2Meeting ? '2' : '1'; ?> is not configured in Admin Settings. Ask the school administrator to save its credentials before joining.</p><?php if ($isGuest): ?><form method="post" class="meeting-setup"><input type="hidden" name="meeting_id" value="<?php echo (int) $meetingId; ?>"><input type="hidden" name="invite" value="<?php echo htmlspecialchars($inviteToken, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"><label for="guestName">Your name</label><input class="form-control" id="guestName" name="participant_name" maxlength="100" required autocomplete="name" placeholder="Enter your name"><button class="meeting-button" type="submit" name="join_meeting" value="1">Join meeting</button></form><?php else: ?><form method="post" class="meeting-setup"><input type="hidden" name="meeting_id" value="<?php echo (int) $meetingId; ?>"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"><button class="meeting-button" type="submit" name="join_meeting" value="1">Connect to meeting</button></form><?php endif; ?></section>
        <?php else: ?>
            <?php if ($isServer2Meeting): ?>
                <div id="server2MeetingRoom" class="server2-meeting-room" aria-label="Live video meeting"></div>
            <?php else: ?>
            <div class="meeting-layout">
                <section class="meeting-stage" aria-label="Live video meeting">
                    <div class="meeting-grid" id="meetingGrid"><div class="meeting-tile" id="localTile"><video id="localVideo" autoplay muted playsinline aria-label="Your camera preview"></video><div class="meeting-tile-name"><?php echo htmlspecialchars((string) $participant['name'], ENT_QUOTES, 'UTF-8'); ?> (you)</div></div></div>
                    <div class="meeting-controls"><button type="button" id="micButton" aria-label="Turn microphone on">Mic off</button><button type="button" id="cameraButton" aria-label="Turn camera on">Camera off</button><button type="button" id="screenButton">Share screen</button><button type="button" class="leave-button" id="leaveButton">Leave meeting</button></div>
                    <div id="connectionStatus" role="status" aria-live="polite">Connecting to the live room…</div>
                </section>
                <aside class="meeting-chat" aria-label="Live meeting chat"><h2>Live chat</h2><div class="meeting-chat-list" id="chatList" aria-live="polite"></div><form class="meeting-chat-form" id="chatForm"><input id="chatInput" maxlength="500" autocomplete="off" placeholder="Send a message" aria-label="Chat message"><button type="submit" aria-label="Send"><span class="material-symbols-outlined">send</span></button></form></aside>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
    <footer class="meeting-footer">Live audio, video, and chat are provided through the selected live server.</footer>
</div>
<?php if ($zegoToken): ?>
<script src="https://unpkg.com/@zegocloud/zego-uikit-prebuilt/zego-uikit-prebuilt.js"></script>
<script>
(() => {
    const appID = <?php echo json_encode((int) $zegoConfig['app_id']); ?>;
    const token = <?php echo json_encode($zegoToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const roomID = <?php echo json_encode((string) $meeting['provider_room_name'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const userID = <?php echo json_encode($participantIdentity, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const userName = <?php echo json_encode((string) $participant['name'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const attendanceUrl = <?php echo json_encode($appRootPath . '/live/meeting-attendance'); ?>;
    let attendanceClosed = false;
    function closeAttendance() {
        if (attendanceClosed) return;
        attendanceClosed = true;
        const formData = new URLSearchParams({ meeting_id: <?php echo (int) $meetingId; ?>, csrf_token: <?php echo json_encode($csrfToken); ?> });
        navigator.sendBeacon(attendanceUrl, formData);
    }
    if (!window.ZegoUIKitPrebuilt) {
        document.getElementById('server2MeetingRoom').textContent = 'The live room could not load. Check your internet connection and try again.';
        return;
    }
    window.addEventListener('pagehide', closeAttendance, { once: true });
    const kitToken = ZegoUIKitPrebuilt.generateKitTokenForProduction(appID, token, roomID, userID, userName);
    const kit = ZegoUIKitPrebuilt.create(kitToken);
    kit.joinRoom({
        container: document.getElementById('server2MeetingRoom'),
        scenario: { mode: ZegoUIKitPrebuilt.VideoConference },
        showPreJoinView: true,
        turnOnCameraWhenJoining: true,
        turnOnMicrophoneWhenJoining: true,
        showRoomDetailsButton: true,
        showUserList: true,
        showTextChat: true,
        showScreenSharingButton: true,
        showLeavingView: true,
        maxUsers: 100,
        onLeaveRoom: closeAttendance,
        sharedLinks: [{ name: 'Join this meeting', url: window.location.href }]
    });
})();
</script>
<?php elseif ($liveKitToken): ?>
<script type="module">
    import { Room, RoomEvent, Track } from 'https://cdn.jsdelivr.net/npm/livekit-client@2.26.3/dist/livekit-client.esm.mjs';
    const liveKitUrl = <?php echo json_encode(LIVEKIT_URL); ?>;
    const liveKitToken = <?php echo json_encode($liveKitToken); ?>;
    const room = new Room({ adaptiveStream: true, dynacast: true });
    const grid = document.getElementById('meetingGrid');
    const localTile = document.getElementById('localTile');
    const status = document.getElementById('connectionStatus');
    const micButton = document.getElementById('micButton');
    const cameraButton = document.getElementById('cameraButton');
    const screenButton = document.getElementById('screenButton');
    const tileByIdentity = new Map();
    let micEnabled = false;
    let cameraEnabled = false;
    let screenEnabled = false;
    function getTile(identity, name, isLocal = false) {
        if (isLocal) return localTile;
        if (tileByIdentity.has(identity)) return tileByIdentity.get(identity);
        const tile = document.createElement('div');
        tile.className = 'meeting-tile';
        const caption = document.createElement('div');
        caption.className = 'meeting-tile-name';
        caption.textContent = name || 'Participant';
        tile.append(caption);
        grid.append(tile);
        tileByIdentity.set(identity, tile);
        return tile;
    }
    function attachTrack(track, participant, isLocal = false) {
        const tile = getTile(participant.identity, participant.name, isLocal);
        const element = track.attach();
        if (track.kind === Track.Kind.Video) {
            element.playsInline = true;
            element.autoplay = true;
            element.style.width = '100%';
            element.style.height = '100%';
            element.style.minHeight = '190px';
            element.style.objectFit = 'cover';
        }
        tile.prepend(element);
        return element;
    }
    function showLocalCamera(publication) {
        const track = publication?.track;
        const video = document.getElementById('localVideo');
        if (!track || !video || video.srcObject) return;
        video.muted = true;
        video.autoplay = true;
        video.playsInline = true;
        track.attach(video);
        video.play().catch(() => {
            status.textContent = 'Your camera is on. Tap the preview if your browser needs permission to play it.';
        });
    }
    function requireSecureCameraAccess() {
        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            throw new Error('This browser cannot access a camera on this connection. Open the parent portal over HTTPS, then allow camera access. Localhost is allowed for local testing.');
        }
    }
    function addChatMessage(name, message) {
        const line = document.createElement('div');
        line.className = 'meeting-chat-item';
        const sender = document.createElement('strong');
        sender.textContent = name || 'Participant';
        const text = document.createElement('span');
        text.textContent = message;
        line.append(sender, text);
        document.getElementById('chatList').append(line);
        line.scrollIntoView({ block: 'end' });
    }
    room.on(RoomEvent.TrackSubscribed, (track, publication, participant) => attachTrack(track, participant));
    room.on(RoomEvent.LocalTrackPublished, (publication) => {
        if (publication.source === Track.Source.Camera) showLocalCamera(publication);
    });
    room.on(RoomEvent.LocalTrackUnpublished, (publication) => {
        if (publication.source === Track.Source.Camera) {
            const video = document.getElementById('localVideo');
            if (video) {
                publication.track?.detach(video);
                video.srcObject = null;
            }
        }
    });
    room.on(RoomEvent.TrackUnsubscribed, (track) => track.detach().forEach((element) => element.remove()));
    room.on(RoomEvent.ParticipantDisconnected, (participant) => {
        const tile = tileByIdentity.get(participant.identity);
        tile?.remove();
        tileByIdentity.delete(participant.identity);
    });
    room.on(RoomEvent.DataReceived, (payload, participant) => {
        try {
            const message = JSON.parse(new TextDecoder().decode(payload));
            if (message.kind === 'chat' && typeof message.text === 'string') addChatMessage(participant?.name || 'Participant', message.text);
        } catch (error) { /* Ignore non-chat realtime data. */ }
    });
    room.on(RoomEvent.Disconnected, () => { status.textContent = 'Disconnected from the meeting.'; });
    try {
        await room.connect(liveKitUrl, liveKitToken);
        status.textContent = 'Connected. Turn on your camera and microphone when ready.';
        let mediaNotice = '';
        try {
            requireSecureCameraAccess();
            await room.localParticipant.setCameraEnabled(true);
            cameraEnabled = room.localParticipant.isCameraEnabled;
            if (!cameraEnabled) throw new Error('The browser did not publish a camera track. Check camera permission and select an available camera.');
            const cameraPublication = room.localParticipant.getTrackPublication(Track.Source.Camera);
            showLocalCamera(cameraPublication);
            cameraButton.textContent = cameraEnabled ? 'Camera on' : 'Camera off';
            cameraButton.setAttribute('aria-label', cameraEnabled ? 'Turn camera off' : 'Turn camera on');
        } catch (cameraError) {
            mediaNotice = `Camera unavailable: ${cameraError?.message || 'Allow camera access and check the selected device.'}`;
        }
        try {
            await room.localParticipant.setMicrophoneEnabled(true);
            micEnabled = room.localParticipant.isMicrophoneEnabled;
            micButton.textContent = micEnabled ? 'Mic on' : 'Mic off';
            micButton.setAttribute('aria-label', micEnabled ? 'Mute microphone' : 'Turn microphone on');
        } catch (microphoneError) {
            mediaNotice = `Microphone unavailable: ${microphoneError?.message || 'Check browser permission and device settings.'}`;
        }
        if (!mediaNotice) status.textContent = `Connected. Participants: ${room.remoteParticipants.size + 1}`;
    } catch (error) {
        status.textContent = `Could not connect: ${error?.message || 'Check your connection and device permissions.'}`;
    }
    micButton.addEventListener('click', async () => {
        const nextEnabled = !micEnabled;
        try {
            await room.localParticipant.setMicrophoneEnabled(nextEnabled);
            micEnabled = nextEnabled;
            micButton.textContent = micEnabled ? 'Mic on' : 'Mic off';
            micButton.setAttribute('aria-label', micEnabled ? 'Mute microphone' : 'Turn microphone on');
        } catch (error) {
            status.textContent = `Microphone unavailable: ${error?.message || 'Check browser permission and device settings.'}`;
        }
    });
    cameraButton.addEventListener('click', async () => {
        const nextEnabled = !cameraEnabled;
        try {
            if (nextEnabled) requireSecureCameraAccess();
            await room.localParticipant.setCameraEnabled(nextEnabled);
            cameraEnabled = nextEnabled;
            cameraButton.textContent = cameraEnabled ? 'Camera on' : 'Camera off';
            cameraButton.setAttribute('aria-label', cameraEnabled ? 'Turn camera off' : 'Turn camera on');
            if (cameraEnabled) {
                showLocalCamera(room.localParticipant.getTrackPublication(Track.Source.Camera));
                status.textContent = 'Camera is on and publishing.';
            } else {
                status.textContent = 'Camera is off.';
            }
        } catch (error) {
            status.textContent = `Camera unavailable: ${error?.message || 'Allow camera access and check the selected device.'}`;
        }
    });
    screenButton.addEventListener('click', async () => {
        screenEnabled = !screenEnabled;
        await room.localParticipant.setScreenShareEnabled(screenEnabled);
        screenButton.textContent = screenEnabled ? 'Stop sharing' : 'Share screen';
    });
    document.getElementById('chatForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const input = document.getElementById('chatInput');
        const message = input.value.trim();
        if (!message) return;
        const payload = new TextEncoder().encode(JSON.stringify({ kind: 'chat', text: message }));
        await room.localParticipant.publishData(payload, { reliable: true });
        addChatMessage('You', message);
        input.value = '';
    });
    async function leaveMeeting() {
        await room.disconnect();
        const leaveData = new URLSearchParams({ meeting_id: <?php echo (int) $meetingId; ?>, csrf_token: <?php echo json_encode($csrfToken); ?> });
        navigator.sendBeacon(<?php echo json_encode($appRootPath . '/live/meeting-attendance'); ?>, leaveData);
        window.location.href = <?php echo json_encode($appRootPath . $meetingBackPath); ?>;
    }
    document.getElementById('leaveButton').addEventListener('click', leaveMeeting);
    window.addEventListener('pagehide', () => {
        const leaveData = new URLSearchParams({ meeting_id: <?php echo (int) $meetingId; ?>, csrf_token: <?php echo json_encode($csrfToken); ?> });
        navigator.sendBeacon(<?php echo json_encode($appRootPath . '/live/meeting-attendance'); ?>, leaveData);
    });
</script>
<?php endif; ?>
</body>
</html>
