<?php
date_default_timezone_set('Africa/Nairobi');
require_once __DIR__ . '/../live/live_meeting_livekit.php';
require_once __DIR__ . '/../live/zego_meeting_zego.php';
$server1Available = liveMeetingIsConfigured();
$server2Available = zegoMeetingIsConfigured();
$school_id = (int) ($_SESSION['school_id'] ?? 0);
$school_name = (string) ($_SESSION['school_name'] ?? 'School');
$active_page = 'meetings';
$meetingTableReady = false;
$meetingServer2SchemaReady = false;
$meetingApprovalSchemaReady = false;
$meetingFlash = $_SESSION['school_live_meeting_flash'] ?? null;
unset($_SESSION['school_live_meeting_flash']);
$meetingShareLink = $_SESSION['school_live_meeting_share_link'] ?? null;
unset($_SESSION['school_live_meeting_share_link']);
if (empty($_SESSION['school_live_meeting_csrf'])) {
    $_SESSION['school_live_meeting_csrf'] = bin2hex(random_bytes(32));
}
$meetingCsrf = (string) $_SESSION['school_live_meeting_csrf'];
$classes = [];
$streams = [];
$meetings = [];
try {
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'school_live_meetings'");
    $meetingTableReady = $tableCheck && $tableCheck->fetchColumn() !== false;
    if ($meetingTableReady) {
        $providerColumn = $pdo->query("SHOW COLUMNS FROM school_live_meetings LIKE 'provider'")->fetch(PDO::FETCH_ASSOC);
        $meetingServer2SchemaReady = isset($providerColumn['Type']) && strpos((string) $providerColumn['Type'], "'zego'") !== false;
        $approvalColumn = $pdo->query("SHOW COLUMNS FROM school_live_meetings LIKE 'approval_status'")->fetch(PDO::FETCH_ASSOC);
        $meetingApprovalSchemaReady = (bool)$approvalColumn;
        $stmt = $pdo->prepare('SELECT id, class_name FROM classes WHERE school_id = ? ORDER BY class_name');
        $stmt->execute([$school_id]);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt = $pdo->prepare('SELECT st.id, st.class_id, st.stream_name FROM streams st JOIN classes c ON c.id = st.class_id WHERE c.school_id = ? ORDER BY c.class_name, st.stream_name');
        $stmt->execute([$school_id]);
        $streams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    error_log('School live meetings setup check failed: ' . $e->getMessage());
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $meetingTableReady) {
    $postedCsrf = (string) ($_POST['csrf_token'] ?? '');
    $action = (string) ($_POST['meeting_action'] ?? 'create');
    if ($postedCsrf === '' || !hash_equals($meetingCsrf, $postedCsrf)) {
        $_SESSION['school_live_meeting_flash'] = 'Your session expired. Refresh the page and try again.';
    } elseif ($action === 'open_on_server') {
        $meetingId = filter_var($_POST['meeting_id'] ?? null, FILTER_VALIDATE_INT);
        $requestedServer = (string)($_POST['video_server'] ?? '');
        $provider = $requestedServer === 'server_2' ? 'zego' : 'livekit';
        if (!$meetingId || !in_array($requestedServer, ['server_1', 'server_2'], true)) {
            $_SESSION['school_live_meeting_flash'] = 'Choose a valid meeting and live server.';
        } elseif (($requestedServer === 'server_1' && !$server1Available) || ($requestedServer === 'server_2' && (!$server2Available || !$meetingServer2SchemaReady))) {
            $_SESSION['school_live_meeting_flash'] = $requestedServer === 'server_2' && !$meetingServer2SchemaReady
                ? 'Apply live/migrate_live_meeting_server2.sql to users_db before using Server 2.'
                : 'That live server is not configured. Ask the administrator to check Admin Settings.';
        } else {
            $eligibilitySql = "SELECT id FROM school_live_meetings WHERE id = ? AND school_id = ? AND status IN ('scheduled','live')";
            if ($meetingApprovalSchemaReady) $eligibilitySql .= " AND (approval_status = 'approved' OR created_by_type = 'school' OR approval_status IS NULL)";
            $eligibleStmt = $pdo->prepare($eligibilitySql . ' LIMIT 1');
            $eligibleStmt->execute([(int)$meetingId, $school_id]);
            if ($eligibleStmt->fetchColumn()) {
                $stmt = $pdo->prepare('UPDATE school_live_meetings SET provider = ? WHERE id = ? AND school_id = ?');
                $stmt->execute([$provider, (int)$meetingId, $school_id]);
                header('Location: ../live/meeting?id=' . (int)$meetingId);
                exit;
            }
            $_SESSION['school_live_meeting_flash'] = 'That meeting is not approved or is no longer available to open.';
        }
    } elseif (in_array($action, ['approve', 'reject'], true)) {
        $meetingId = filter_var($_POST['meeting_id'] ?? null, FILTER_VALIDATE_INT);
        $rejectionReason = trim((string)($_POST['rejection_reason'] ?? ''));
        if (!$meetingApprovalSchemaReady) {
            $_SESSION['school_live_meeting_flash'] = 'Apply live/migrate_teacher_meeting_approval.sql to approve teacher tutoring requests.';
        } elseif (!$meetingId) {
            $_SESSION['school_live_meeting_flash'] = 'Choose a valid meeting request.';
        } elseif ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE school_live_meetings SET approval_status = 'approved', approved_by_school_id = ?, approved_at = NOW(), rejection_reason = NULL WHERE id = ? AND school_id = ? AND approval_status = 'pending'");
            $stmt->execute([$school_id, (int)$meetingId, $school_id]);
            $_SESSION['school_live_meeting_flash'] = $stmt->rowCount() ? 'Tutoring meeting approved and published to eligible families.' : 'That request is no longer pending.';
        } else {
            $stmt = $pdo->prepare("UPDATE school_live_meetings SET approval_status = 'rejected', approved_by_school_id = ?, approved_at = NOW(), rejection_reason = ? WHERE id = ? AND school_id = ? AND approval_status = 'pending'");
            $stmt->execute([$school_id, $rejectionReason !== '' ? substr($rejectionReason, 0, 500) : null, (int)$meetingId, $school_id]);
            $_SESSION['school_live_meeting_flash'] = $stmt->rowCount() ? 'Tutoring request rejected. The teacher can see the decision in their requests.' : 'That request is no longer pending.';
        }
    } elseif ($action === 'cancel') {
        $meetingId = filter_var($_POST['meeting_id'] ?? null, FILTER_VALIDATE_INT);
        if ($meetingId) {
            $stmt = $pdo->prepare("UPDATE school_live_meetings SET status = 'cancelled' WHERE id = ? AND school_id = ? AND status = 'scheduled'");
            $stmt->execute([(int) $meetingId, $school_id]);
            $_SESSION['school_live_meeting_flash'] = $stmt->rowCount() ? 'Meeting cancelled.' : 'That meeting could not be cancelled.';
        }
    } elseif ($action === 'delete') {
        $meetingId = filter_var($_POST['meeting_id'] ?? null, FILTER_VALIDATE_INT);
        if ($meetingId) {
            try {
                $pdo->beginTransaction();
                $ownedStmt = $pdo->prepare('SELECT id FROM school_live_meetings WHERE id = ? AND school_id = ? LIMIT 1');
                $ownedStmt->execute([(int)$meetingId, $school_id]);
                if (!$ownedStmt->fetchColumn()) {
                    throw new RuntimeException('Meeting not found for this school.');
                }
                foreach (['school_live_meeting_attendance', 'school_live_meeting_invites'] as $relatedTable) {
                    $deleteRelated = $pdo->prepare("DELETE FROM {$relatedTable} WHERE meeting_id = ?");
                    $deleteRelated->execute([(int)$meetingId]);
                }
                $deleteMeeting = $pdo->prepare('DELETE FROM school_live_meetings WHERE id = ? AND school_id = ?');
                $deleteMeeting->execute([(int)$meetingId, $school_id]);
                $pdo->commit();
                $_SESSION['school_live_meeting_flash'] = 'Meeting deleted.';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('School live meeting delete failed: ' . $e->getMessage());
                $_SESSION['school_live_meeting_flash'] = 'The meeting could not be deleted.';
            }
        }
    } elseif ($action === 'edit') {
        $meetingId = filter_var($_POST['meeting_id'] ?? null, FILTER_VALIDATE_INT);
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $startAt = DateTime::createFromFormat('Y-m-d\\TH:i', (string)($_POST['starts_at'] ?? ''), new DateTimeZone('Africa/Nairobi'));
        $endAt = DateTime::createFromFormat('Y-m-d\\TH:i', (string)($_POST['ends_at'] ?? ''), new DateTimeZone('Africa/Nairobi'));
        $titleLength = function_exists('mb_strlen') ? mb_strlen($title) : strlen($title);
        if (!$meetingId || $title === '' || $titleLength > 200 || !$startAt || !$endAt || $endAt <= $startAt) {
            $_SESSION['school_live_meeting_flash'] = 'Enter a title and valid start and end times.';
        } else {
            $stmt = $pdo->prepare("UPDATE school_live_meetings SET title = ?, description = ?, starts_at = ?, ends_at = ? WHERE id = ? AND school_id = ? AND status = 'scheduled'");
            $stmt->execute([$title, $description !== '' ? $description : null, $startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s'), (int)$meetingId, $school_id]);
            $_SESSION['school_live_meeting_flash'] = $stmt->rowCount() ? 'Meeting updated.' : 'Meeting was not changed or is no longer scheduled.';
        }
    } elseif ($action === 'create_link') {
        $meetingId = filter_var($_POST['meeting_id'] ?? null, FILTER_VALIDATE_INT);
        $stmt = $meetingId ? $pdo->prepare("SELECT id, status FROM school_live_meetings WHERE id = ? AND school_id = ? LIMIT 1") : null;
        if (!$stmt) {
            $_SESSION['school_live_meeting_flash'] = 'Choose a valid meeting.';
        } else {
            $stmt->execute([(int) $meetingId, $school_id]);
            $meetingForLink = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$meetingForLink || $meetingForLink['status'] === 'cancelled') {
                $_SESSION['school_live_meeting_flash'] = 'An access link cannot be created for that meeting.';
            } else {
                $rawInviteToken = bin2hex(random_bytes(32));
                $stmt = $pdo->prepare("INSERT INTO school_live_meeting_invites (meeting_id, invitee_type, invitee_name, access_token_hash, status) VALUES (?, 'guest', 'Shared meeting link', ?, 'invited')");
                $stmt->execute([(int) $meetingId, hash('sha256', $rawInviteToken)]);
                $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/schools/index.php'));
                $appRoot = rtrim(str_replace('\\', '/', dirname(dirname($scriptName))), '/');
                $hostName = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
                $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
                $scheme = $forwardedProto === 'https' || (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
                $joinUrl = $scheme . '://' . $hostName . $appRoot . '/live/meeting?id=' . (int) $meetingId . '&invite=' . rawurlencode($rawInviteToken);
                $_SESSION['school_live_meeting_share_link'] = $joinUrl;
                $_SESSION['school_live_meeting_flash'] = 'Anyone with this link can join while the meeting is active. Share it only with intended participants.';
            }
        }
    } else {
        $title = trim((string) ($_POST['title'] ?? ''));
        $meetingType = (string) ($_POST['meeting_type'] ?? 'other');
        $audienceType = (string) ($_POST['audience_type'] ?? 'invited_only');
        $meetingProvider = 'livekit';
        $audienceLabel = trim((string) ($_POST['audience_label'] ?? ''));
        $classId = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $streamId = filter_var($_POST['stream_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $description = trim((string) ($_POST['description'] ?? ''));
        $startInput = (string) ($_POST['starts_at'] ?? '');
        $endInput = (string) ($_POST['ends_at'] ?? '');
        $meetingTimezone = new DateTimeZone('Africa/Nairobi');
        $startAt = DateTime::createFromFormat('Y-m-d\\TH:i', $startInput, $meetingTimezone);
        $endAt = DateTime::createFromFormat('Y-m-d\\TH:i', $endInput, $meetingTimezone);
        $allowedTypes = ['student_tutoring', 'parent_meeting', 'organization_meeting', 'other'];
        $allowedAudiences = ['class_students', 'class_parents', 'school_parents', 'school_staff', 'organization', 'invited_only'];
        $error = '';

        $titleLength = function_exists('mb_strlen') ? mb_strlen($title) : strlen($title);
        if ($title === '' || $titleLength > 200) {
            $error = 'Enter a meeting title of 200 characters or fewer.';
        } elseif (!in_array($meetingType, $allowedTypes, true) || !in_array($audienceType, $allowedAudiences, true)) {
            $error = 'Choose a valid meeting type and audience.';
        } elseif (!$startAt || !$endAt || $endAt <= $startAt) {
            $error = 'Choose a valid start and end time. The end must be after the start.';
        } elseif (in_array($audienceType, ['class_students', 'class_parents'], true) && !$classId) {
            $error = 'Choose the class for this meeting.';
        } elseif ($audienceType === 'organization' && $audienceLabel === '') {
            $error = 'Enter the organization or group name.';
        }

        if ($error === '' && $classId) {
            $stmt = $pdo->prepare('SELECT id FROM classes WHERE id = ? AND school_id = ? LIMIT 1');
            $stmt->execute([(int) $classId, $school_id]);
            if (!$stmt->fetchColumn()) {
                $error = 'That class does not belong to your school.';
            }
        }
        if ($error === '' && $streamId) {
            $stmt = $pdo->prepare('SELECT st.id FROM streams st JOIN classes c ON c.id = st.class_id WHERE st.id = ? AND c.school_id = ? AND st.class_id = ? LIMIT 1');
            $stmt->execute([(int) $streamId, $school_id, (int) $classId]);
            if (!$stmt->fetchColumn()) {
                $error = 'Choose a stream from the selected class.';
            }
        }

        if ($error !== '') {
            $_SESSION['school_live_meeting_flash'] = $error;
        } else {
            try {
                $roomName = 'kehub-' . $school_id . '-' . bin2hex(random_bytes(10));
                $stmt = $pdo->prepare("INSERT INTO school_live_meetings (school_id, title, meeting_type, audience_type, audience_label, class_id, stream_id, description, starts_at, ends_at, provider, provider_room_name, status, created_by_type, created_by_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled', 'school', ?)");
                $stmt->execute([
                    $school_id,
                    $title,
                    $meetingType,
                    $audienceType,
                    $audienceLabel !== '' ? $audienceLabel : null,
                    $classId,
                    $streamId,
                    $description !== '' ? $description : null,
                    $startAt->format('Y-m-d H:i:s'),
                    $endAt->format('Y-m-d H:i:s'),
                    $meetingProvider,
                    $roomName,
                    $school_id
                ]);
                $_SESSION['school_live_meeting_flash'] = 'Meeting scheduled.';
            } catch (Throwable $e) {
                error_log('School live meeting create failed: ' . $e->getMessage());
                $_SESSION['school_live_meeting_flash'] = 'The meeting could not be saved. Check the database setup and try again.';
            }
        }
    }
    header('Location: meetings');
    exit;
}

if ($meetingTableReady) {
    try {
        $stmt = $pdo->prepare('SELECT m.*, c.class_name, st.stream_name, CONCAT_WS(\' \', t.first_name, t.last_name) AS proposing_teacher_name FROM school_live_meetings m LEFT JOIN classes c ON c.id = m.class_id LEFT JOIN streams st ON st.id = m.stream_id LEFT JOIN teachers t ON m.created_by_type = \'teacher\' AND t.id = m.created_by_id WHERE m.school_id = ? ORDER BY m.starts_at DESC, m.id DESC LIMIT 100');
        $stmt->execute([$school_id]);
        $meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('School live meeting list failed: ' . $e->getMessage());
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title>Live Meetings - <?php echo htmlspecialchars($school_name, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        body { margin: 0; background: #F0F4F9; color: #202124; font: 14px Roboto, Arial, sans-serif; }
        #mainContent { padding-top: 112px !important; padding-bottom: 32px; }
        .meetings-title { margin: 0 0 6px; font-size: 25px; font-weight: 500; }
        .meetings-intro { color: #5f6368; margin: 0 0 22px; }
        .meeting-panel { margin-bottom: 20px; padding: 20px; border: 1px solid #dadce0; border-radius: 12px; background: #F0F4F9; }
        .meeting-panel h2 { margin: 0 0 6px; font-size: 18px; font-weight: 500; }
        .meeting-panel > p { margin: 0 0 16px; color: #5f6368; }
        .meeting-panel .form-control, .meeting-panel .form-select { min-height: 44px; border-color: #c8cdd2; background: #F0F4F9; }
        .meeting-panel textarea.form-control { min-height: 90px; }
        .server-badge { display: inline-flex; margin-top: 7px; padding: 3px 9px; border-radius: 12px; background: #e8eaed; color: #3c4043; font-size: 11px; }
        .meeting-create-button { min-height: 42px; padding: 9px 18px; border: 0; border-radius: 22px; background: #e87524; color: #fff; font-weight: 500; }
        .meeting-create-button:hover { background: #cf6218; color: #fff; }
        .meeting-list { display: grid; gap: 10px; }
        .meeting-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 14px; align-items: center; padding: 14px 0; border-top: 1px solid #dadce0; }
        .meeting-row h3 { margin: 0 0 4px; font-size: 15px; font-weight: 600; }
        .meeting-row p { margin: 0; color: #5f6368; }
        .meeting-status { display: inline-block; margin-top: 7px; padding: 3px 9px; border-radius: 12px; background: #e8eaed; color: #3c4043; font-size: 11px; }
        .meeting-cancel { min-height: 38px; padding: 7px 12px; border: 1px solid #dadce0; border-radius: 20px; background: transparent; color: #5f6368; }
        .meeting-edit { position: relative; }
        .meeting-edit summary { display: inline-flex; align-items: center; cursor: pointer; list-style: none; }
        .meeting-edit summary::-webkit-details-marker { display: none; }
        .meeting-edit-form { width: min(320px, calc(100vw - 40px)); display: grid; gap: 10px; margin-top: 10px; padding: 14px; border: 1px solid #dadce0; border-radius: 12px; background: #F0F4F9; }
        .meeting-edit-form label { display: grid; gap: 4px; color: #5f6368; font-size: 12px; }
        .meeting-delete { color: #b3261e; border-color: #f2b8b5; }
        .meeting-delete-backdrop { position: fixed; inset: 0; z-index: 2000; display: grid; place-items: center; padding: 20px; background: rgba(32, 33, 36, .42); }
        .meeting-delete-backdrop[hidden] { display: none; }
        .meeting-delete-dialog { width: min(100%, 440px); padding: 24px; border: 1px solid #dadce0; border-radius: 18px; background: #F0F4F9; box-shadow: 0 12px 36px rgba(32, 33, 36, .24); }
        .meeting-delete-icon { width: 44px; height: 44px; display: grid; place-items: center; margin-bottom: 16px; border-radius: 50%; background: #fce8e6; color: #b3261e; }
        .meeting-delete-dialog h2 { margin: 0 0 8px; font-size: 20px; font-weight: 600; }
        .meeting-delete-dialog p { color: #5f6368; line-height: 1.5; }
        .meeting-delete-name { margin: 12px 0 0; color: #202124 !important; font-weight: 600; overflow-wrap: anywhere; }
        .meeting-delete-actions { display: flex; justify-content: flex-end; gap: 9px; margin-top: 22px; }
        .meeting-delete-actions button { min-height: 40px; padding: 8px 15px; border: 0; border-radius: 22px; font-weight: 600; }
        .meeting-delete-cancel { background: #e8eaed; color: #3c4043; }
        .meeting-delete-confirm { background: #b3261e; color: #fff; }
        body.meeting-delete-open { overflow: hidden; }
        @media(max-width:768px) { #mainContent { padding: 104px 14px 28px !important; } .meeting-panel { padding: 16px 12px; } .meeting-row { grid-template-columns: 1fr; } .meeting-cancel { justify-self: start; } .meetings-title { font-size: 22px; } .meeting-edit-form { width: min(100%, calc(100vw - 56px)); } }
    </style>
</head>
<body>
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main-content" id="mainContent">
        <h1 class="meetings-title">Live Meetings</h1>
        <p class="meetings-intro">Schedule tutoring sessions, parent meetings, or meetings with organizations.</p>
        <?php if ($meetingFlash): ?><div class="alert alert-info" role="status"><?php echo htmlspecialchars((string) $meetingFlash, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <?php if ($meetingShareLink): ?><div class="meeting-panel"><label class="form-label" for="meetingShareLink">Meeting invitation link</label><div class="input-group"><input class="form-control" id="meetingShareLink" readonly value="<?php echo htmlspecialchars((string) $meetingShareLink, ENT_QUOTES, 'UTF-8'); ?>"><button class="meeting-cancel" type="button" onclick="navigator.clipboard.writeText(document.getElementById('meetingShareLink').value)">Copy link</button></div><small class="text-muted d-block mt-2">Anyone with this link can join while the meeting is active. Share it only with intended participants.</small></div><?php endif; ?>
        <?php if (!$meetingTableReady): ?>
            <section class="meeting-panel"><h2>Database setup needed</h2><p>Apply <code>live/migrate_live_meetings.sql</code> to <code>users_db</code> before scheduling meetings. This page does not run SQL automatically.</p></section>
        <?php else: ?>
            <?php if (!$meetingApprovalSchemaReady): ?><div class="alert alert-warning">Apply <code>live/migrate_teacher_meeting_approval.sql</code> to enable teacher tutoring proposals and school approval.</div><?php endif; ?>
            <section class="meeting-panel">
                <h2>Schedule a meeting</h2><p>Choose the server from the meeting card when you are ready to open it.</p>
                <p>Choose the live server for this meeting. Participants will join through the server you select.</p>
                <form method="post" action="meetings">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($meetingCsrf, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="row g-3">
                        <div class="col-12 col-lg-6"><label class="form-label" for="meetingTitle">Title</label><input class="form-control" id="meetingTitle" name="title" maxlength="200" required placeholder="Example: Grade 8 holiday mathematics tutoring"></div>
                        <div class="col-12 col-sm-6 col-lg-3"><label class="form-label" for="meetingType">Meeting type</label><select class="form-select" id="meetingType" name="meeting_type"><option value="student_tutoring">Student tutoring</option><option value="parent_meeting">Parent meeting</option><option value="organization_meeting">Organization meeting</option><option value="other">Other</option></select></div>
                        <div class="col-12 col-sm-6 col-lg-3"><label class="form-label" for="audienceType">Audience</label><select class="form-select" id="audienceType" name="audience_type"><option value="class_students">Students in a class</option><option value="class_parents">Parents of a class</option><option value="school_parents">All school parents</option><option value="school_staff">School staff</option><option value="organization">Organization</option><option value="invited_only">Invited participants</option></select></div>
                        <div class="col-12 col-sm-6 col-lg-4" id="meetingClassWrap"><label class="form-label" for="meetingClass">Class</label><select class="form-select" id="meetingClass" name="class_id"><option value="">Select class</option><?php foreach ($classes as $class): ?><option value="<?php echo (int) $class['id']; ?>"><?php echo htmlspecialchars($class['class_name'], ENT_QUOTES, 'UTF-8'); ?></option><?php endforeach; ?></select></div>
                        <div class="col-12 col-sm-6 col-lg-4" id="meetingStreamWrap"><label class="form-label" for="meetingStream">Stream (optional)</label><select class="form-select" id="meetingStream" name="stream_id"><option value="">All streams</option></select></div>
                        <div class="col-12 col-lg-4 d-none" id="meetingAudienceLabelWrap"><label class="form-label" for="meetingAudienceLabel">Organization or group</label><input class="form-control" id="meetingAudienceLabel" name="audience_label" maxlength="180" placeholder="Organization name"></div>
                        <div class="col-12 col-sm-6"><label class="form-label" for="meetingStarts">Starts</label><input class="form-control" type="datetime-local" id="meetingStarts" name="starts_at" required></div>
                        <div class="col-12 col-sm-6"><label class="form-label" for="meetingEnds">Ends</label><input class="form-control" type="datetime-local" id="meetingEnds" name="ends_at" required></div>
                        <div class="col-12"><label class="form-label" for="meetingDescription">Details</label><textarea class="form-control" id="meetingDescription" name="description" placeholder="What participants should prepare or know"></textarea></div>
                        <div class="col-12"><button class="meeting-create-button" type="submit"><span class="material-symbols-outlined align-middle me-1" aria-hidden="true">event_available</span>Schedule meeting</button></div>
                    </div>
                </form>
            </section>
            <section class="meeting-panel">
                <h2>Scheduled meetings</h2>
                <?php if (!$meetings): ?><p class="mb-0">No meetings have been scheduled yet.</p><?php else: ?>
                    <div class="meeting-list">
                        <?php foreach ($meetings as $meeting): ?>
                            <article class="meeting-row">
                                <div><h3><?php echo htmlspecialchars($meeting['title'], ENT_QUOTES, 'UTF-8'); ?></h3><p><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $meeting['meeting_type'])), ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $meeting['audience_type'])), ENT_QUOTES, 'UTF-8'); ?><?php if (!empty($meeting['class_name'])): ?> · <?php echo htmlspecialchars($meeting['class_name'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?><?php if (!empty($meeting['stream_name'])): ?> — <?php echo htmlspecialchars($meeting['stream_name'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?><?php if (!empty($meeting['audience_label'])): ?> · <?php echo htmlspecialchars($meeting['audience_label'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></p><p><?php echo htmlspecialchars(date('M j, Y · g:i a', strtotime($meeting['starts_at'])), ENT_QUOTES, 'UTF-8'); ?> – <?php echo htmlspecialchars(date('g:i a', strtotime($meeting['ends_at'])), ENT_QUOTES, 'UTF-8'); ?></p><span class="server-badge">Server <?php echo ($meeting['provider'] ?? 'livekit') === 'zego' ? '2' : '1'; ?></span> <span class="meeting-status"><?php echo htmlspecialchars(ucfirst($meeting['status']), ENT_QUOTES, 'UTF-8'); ?></span><?php if (isset($meeting['approval_status'])): ?> <span class="meeting-status"><?php echo htmlspecialchars(ucfirst($meeting['approval_status']), ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?><?php if (($meeting['created_by_type'] ?? '') === 'teacher'): ?><p>Proposed by <?php echo htmlspecialchars($meeting['proposing_teacher_name'] ?: 'teacher', ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars((string)($meeting['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?></div>
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <?php if ($meeting['status'] === 'scheduled' || $meeting['status'] === 'live'): ?>
                                        <?php if (($meeting['approval_status'] ?? '') === 'pending'): ?>
                                            <form method="post" action="meetings"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($meetingCsrf, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="meeting_action" value="approve"><input type="hidden" name="meeting_id" value="<?php echo (int)$meeting['id']; ?>"><button class="meeting-create-button" type="submit">Approve</button></form>
                                            <form method="post" action="meetings" class="meeting-reject-form"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($meetingCsrf, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="meeting_action" value="reject"><input type="hidden" name="meeting_id" value="<?php echo (int)$meeting['id']; ?>"><input class="form-control" name="rejection_reason" maxlength="500" placeholder="Reason for rejection (optional)"><button class="meeting-cancel" type="submit">Reject</button></form>
                                        <?php endif; ?>
                                        <?php if (($meeting['approval_status'] ?? 'approved') !== 'pending'): ?>
                                            <form method="post" action="meetings"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($meetingCsrf, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="meeting_action" value="open_on_server"><input type="hidden" name="meeting_id" value="<?php echo (int)$meeting['id']; ?>"><input type="hidden" name="video_server" value="server_1"><button class="meeting-cancel" type="submit" <?php echo $server1Available ? '' : 'disabled title="Server 1 is not configured"'; ?>>Open on Server 1</button></form>
                                            <form method="post" action="meetings"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($meetingCsrf, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="meeting_action" value="open_on_server"><input type="hidden" name="meeting_id" value="<?php echo (int)$meeting['id']; ?>"><input type="hidden" name="video_server" value="server_2"><button class="meeting-cancel" type="submit" <?php echo ($server2Available && $meetingServer2SchemaReady) ? '' : 'disabled title="Server 2 is not configured or its database update is missing"'; ?>>Open on Server 2</button></form>
                                        <?php endif; ?>
                                        <form method="post" action="meetings"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($meetingCsrf, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="meeting_action" value="create_link"><input type="hidden" name="meeting_id" value="<?php echo (int) $meeting['id']; ?>"><button class="meeting-cancel" type="submit">Create invite link</button></form>
                                        <?php if ($meeting['status'] === 'scheduled'): ?>
                                            <details class="meeting-edit"><summary class="meeting-cancel">Edit</summary><form method="post" action="meetings" class="meeting-edit-form"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($meetingCsrf, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="meeting_action" value="edit"><input type="hidden" name="meeting_id" value="<?php echo (int)$meeting['id']; ?>"><label>Title<input class="form-control" name="title" maxlength="200" required value="<?php echo htmlspecialchars($meeting['title'], ENT_QUOTES, 'UTF-8'); ?>"></label><label>Starts<input class="form-control" type="datetime-local" name="starts_at" required value="<?php echo htmlspecialchars(date('Y-m-d\\TH:i', strtotime($meeting['starts_at'])), ENT_QUOTES, 'UTF-8'); ?>"></label><label>Ends<input class="form-control" type="datetime-local" name="ends_at" required value="<?php echo htmlspecialchars(date('Y-m-d\\TH:i', strtotime($meeting['ends_at'])), ENT_QUOTES, 'UTF-8'); ?>"></label><label>Details<textarea class="form-control" name="description"><?php echo htmlspecialchars((string)($meeting['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea></label><button class="meeting-create-button" type="submit">Save changes</button></form></details>
                                        <?php endif; ?>
                                        <form method="post" action="meetings" class="delete-meeting-form" data-meeting-title="<?php echo htmlspecialchars($meeting['title'], ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($meetingCsrf, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="meeting_action" value="delete"><input type="hidden" name="meeting_id" value="<?php echo (int)$meeting['id']; ?>"><button class="meeting-cancel meeting-delete" type="submit">Delete</button></form>
                                        <?php if ($meeting['status'] === 'scheduled'): ?><form method="post" action="meetings"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($meetingCsrf, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="meeting_action" value="cancel"><input type="hidden" name="meeting_id" value="<?php echo (int) $meeting['id']; ?>"><button class="meeting-cancel" type="submit">Cancel</button></form><?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
    <div class="meeting-delete-backdrop" id="meetingDeleteDialog" hidden>
        <section class="meeting-delete-dialog" role="dialog" aria-modal="true" aria-labelledby="meetingDeleteTitle" aria-describedby="meetingDeleteDescription">
            <div class="meeting-delete-icon"><span class="material-symbols-outlined" aria-hidden="true">delete</span></div>
            <h2 id="meetingDeleteTitle">Delete this meeting?</h2>
            <p id="meetingDeleteDescription">This meeting, its invitations, and attendance records will be permanently removed.</p>
            <p class="meeting-delete-name" id="meetingDeleteName"></p>
            <div class="meeting-delete-actions"><button type="button" class="meeting-delete-cancel" id="cancelMeetingDelete">Keep meeting</button><button type="button" class="meeting-delete-confirm" id="confirmMeetingDelete">Delete meeting</button></div>
        </section>
    </div>
    <?php require __DIR__ . '/../includes/copywrite.php'; ?>
    <script>
        const meetingStreams = <?php echo json_encode($streams, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
        const meetingDeleteDialog = document.getElementById('meetingDeleteDialog');
        const meetingDeleteName = document.getElementById('meetingDeleteName');
        let pendingMeetingDeleteForm = null;
        document.querySelectorAll('.delete-meeting-form').forEach((form) => form.addEventListener('submit', (event) => {
            event.preventDefault();
            pendingMeetingDeleteForm = form;
            meetingDeleteName.textContent = form.dataset.meetingTitle || 'Selected meeting';
            meetingDeleteDialog.hidden = false;
            document.body.classList.add('meeting-delete-open');
            document.getElementById('cancelMeetingDelete').focus();
        }));
        function closeMeetingDeleteDialog() {
            meetingDeleteDialog.hidden = true;
            document.body.classList.remove('meeting-delete-open');
            pendingMeetingDeleteForm = null;
        }
        document.getElementById('cancelMeetingDelete').addEventListener('click', closeMeetingDeleteDialog);
        document.getElementById('confirmMeetingDelete').addEventListener('click', () => pendingMeetingDeleteForm?.submit());
        meetingDeleteDialog.addEventListener('click', (event) => { if (event.target === meetingDeleteDialog) closeMeetingDeleteDialog(); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !meetingDeleteDialog.hidden) closeMeetingDeleteDialog(); });
        const meetingAudienceType = document.getElementById('audienceType');
        const meetingClass = document.getElementById('meetingClass');
        const meetingStream = document.getElementById('meetingStream');
        const meetingClassWrap = document.getElementById('meetingClassWrap');
        const meetingStreamWrap = document.getElementById('meetingStreamWrap');
        const meetingAudienceLabelWrap = document.getElementById('meetingAudienceLabelWrap');
        const meetingAudienceLabel = document.getElementById('meetingAudienceLabel');
        function refreshMeetingAudience() {
            if (!meetingAudienceType) return;
            const classAudience = ['class_students', 'class_parents'].includes(meetingAudienceType.value);
            meetingClassWrap.classList.toggle('d-none', !classAudience);
            meetingStreamWrap.classList.toggle('d-none', !classAudience);
            meetingClass.required = classAudience;
            const organizationAudience = meetingAudienceType.value === 'organization';
            meetingAudienceLabelWrap.classList.toggle('d-none', !organizationAudience);
            meetingAudienceLabel.required = organizationAudience;
            meetingStream.replaceChildren(new Option('All streams', ''));
            meetingStreams.filter((stream) => String(stream.class_id) === String(meetingClass.value)).forEach((stream) => meetingStream.add(new Option(stream.stream_name, stream.id)));
        }
        meetingAudienceType?.addEventListener('change', refreshMeetingAudience);
        meetingClass?.addEventListener('change', refreshMeetingAudience);
        refreshMeetingAudience();
    </script>
</body>
</html>
