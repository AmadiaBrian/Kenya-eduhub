<?php
date_default_timezone_set('Africa/Nairobi');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/zego_meeting_zego.php';

$schoolId = 0;
$participantName = '';
$participantType = '';
try {
    if (!empty($_SESSION['school_id']) && !empty($_SESSION['school_token'])) {
        $stmt = $pdo->prepare('SELECT id, school_name FROM schools WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['school_id']]);
        $school = $stmt->fetch(PDO::FETCH_ASSOC);
        $sessionStmt = $pdo->prepare('SELECT 1 FROM school_sessions WHERE school_id = ? AND session_token = ? AND expires_at > NOW() LIMIT 1');
        $sessionStmt->execute([(int) $_SESSION['school_id'], (string) $_SESSION['school_token']]);
        if ($school && $sessionStmt->fetchColumn()) {
            $schoolId = (int) $school['id'];
            $participantName = trim((string) ($school['school_name'] ?? $_SESSION['school_name'] ?? 'School host'));
            $participantType = 'school';
        }
    }
    if ($schoolId === 0 && !empty($_SESSION['parent_id']) && !empty($_SESSION['parent_session_token'])) {
        $stmt = $pdo->prepare("SELECT p.id, p.school_id, CONCAT_WS(' ', p.first_name, p.last_name) AS full_name FROM parent_sessions ps JOIN parents p ON p.id = ps.parent_id WHERE ps.parent_id = ? AND ps.session_token = ? AND ps.expires_at > NOW() LIMIT 1");
        $stmt->execute([(int) $_SESSION['parent_id'], (string) $_SESSION['parent_session_token']]);
        $parent = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($parent) {
            $schoolId = (int) $parent['school_id'];
            $participantName = trim((string) $parent['full_name']);
            $participantType = 'parent';
        }
    }
} catch (Throwable $e) {
    error_log('Live room account validation failed: ' . $e->getMessage());
}

if ($schoolId <= 0 || $participantType === '') {
    http_response_code(403);
    $pageError = 'Sign in to a school or parent account to open the Live Room.';
} elseif (!zegoMeetingIsConfigured()) {
    $pageError = 'Server 2 is not configured yet. Ask the administrator to add its App ID and 32-character server secret in Admin Settings.';
} else {
    $pageError = '';
}

$zegoAppId = (int) ($zegoConfig['app_id'] ?? 0);
$zegoRoomId = $schoolId > 0 ? 'kenyaeduhub-live-room-' . $schoolId : '';
$zegoUserId = $participantType !== '' ? $participantType . '-' . ($participantType === 'school' ? $schoolId : (int) ($_SESSION['parent_id'] ?? 0)) : '';
$zegoDisplayName = $participantName !== '' ? $participantName : ucfirst($participantType);
$zegoToken = '';
if ($pageError === '') {
    try {
        $zegoToken = createZegoToken04($zegoAppId, $zegoUserId, (string) $zegoConfig['server_secret'], 3600);
    } catch (Throwable $e) {
        error_log('Live room token generation failed: ' . $e->getMessage());
        $pageError = 'The Live Room could not start. Check that PHP OpenSSL is enabled and Server 2 is configured in Admin Settings.';
    }
}

$appRoot = rtrim(str_replace('\\', '/', dirname(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/live/room.php')))), '/');
$backUrl = $participantType === 'parent' ? $appRoot . '/parents/meetings' : $appRoot . '/schools/meetings';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title>Live Room - Kenya EduHub</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #111318; color: #f3f4f6; font: 15px Arial, sans-serif; }
        header { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:14px 20px; background:#1b1d23; border-bottom:1px solid #343740; }
        header h1 { margin:0; font-size:18px; font-weight:600; }
        header a { color:#ff9a59; text-decoration:none; }
        main { width:min(1200px,100%); margin:auto; padding:20px; }
        .notice { max-width:760px; margin:8vh auto; padding:22px; border:1px solid #444853; border-radius:14px; background:#1b1d23; line-height:1.55; }
        .notice h2 { margin-top:0; }
        .notice code { color:#ffd0b0; overflow-wrap:anywhere; }
        #zegoRoom { width:100%; height:min(78vh,820px); min-height:520px; border:1px solid #343740; border-radius:14px; overflow:hidden; background:#1b1d23; }
        .room-help { margin:12px 2px; color:#bbc0ca; line-height:1.5; }
        @media(max-width:640px) { header { padding:12px 14px; } main { padding:12px; } #zegoRoom { min-height:72vh; height:72vh; } }
    </style>
</head>
<body>
<header><h1>Live Room</h1><a href="<?php echo htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8'); ?>">Back to meetings</a></header>
<main>
<?php if ($pageError !== ''): ?>
    <section class="notice"><h2>Live setup</h2><p><?php echo htmlspecialchars($pageError, ENT_QUOTES, 'UTF-8'); ?></p><p>This room uses Server 2. Its credentials stay on the PHP server; the browser receives only a short-lived room token.</p></section>
<?php else: ?>
    <p class="room-help">Signed in as <?php echo htmlspecialchars($zegoDisplayName, ENT_QUOTES, 'UTF-8'); ?>. Allow camera and microphone access when the browser asks. School and parent accounts from this school share this room.</p>
    <div id="zegoRoom" aria-label="ZEGO video conference"></div>
    <script src="https://unpkg.com/@zegocloud/zego-uikit-prebuilt/zego-uikit-prebuilt.js"></script>
    <script>
        (() => {
            const appID = <?php echo json_encode($zegoAppId); ?>;
            const token = <?php echo json_encode($zegoToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            const roomID = <?php echo json_encode($zegoRoomId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            const userID = <?php echo json_encode($zegoUserId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            const userName = <?php echo json_encode($zegoDisplayName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            function startRoom() {
                if (!window.ZegoUIKitPrebuilt) {
                    document.getElementById('zegoRoom').textContent = 'The live room could not load. Check your internet connection or try again.';
                    return;
                }
                const kitToken = ZegoUIKitPrebuilt.generateKitTokenForProduction(appID, token, roomID, userID, userName);
                const kit = ZegoUIKitPrebuilt.create(kitToken);
                kit.joinRoom({
                    container: document.getElementById('zegoRoom'),
                    scenario: { mode: ZegoUIKitPrebuilt.VideoConference },
                    showPreJoinView: true,
                    turnOnCameraWhenJoining: true,
                    turnOnMicrophoneWhenJoining: true,
                    showRoomDetailsButton: true,
                    showUserList: true,
                    showTextChat: true,
                    showScreenSharingButton: true,
                    showLeavingView: true,
                    maxUsers: 20,
                    sharedLinks: [{ name: 'Join this Live Room', url: window.location.href }]
                });
            }
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', startRoom); else startRoom();
        })();
    </script>
<?php endif; ?>
</main>
</body>
</html>
