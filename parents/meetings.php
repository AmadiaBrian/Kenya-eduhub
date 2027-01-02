<?php
date_default_timezone_set('Africa/Nairobi');
$parent_id = (int) ($_SESSION['parent_id'] ?? 0);
$school_id = (int) ($_SESSION['school_id'] ?? 0);
$parent_name = (string) ($_SESSION['parent_name'] ?? 'Parent');
$active_page = 'meetings';
$meetings = [];
$meetingsReady = true;
$meetingsLoadFailed = false;

try {
    $stmt = $pdo->prepare("SELECT DISTINCT m.id, m.title, m.meeting_type, m.audience_type, m.audience_label, m.description, m.starts_at, m.ends_at, m.status, m.provider, c.class_name, st.stream_name
        FROM school_live_meetings m
        LEFT JOIN classes c ON c.id = m.class_id
        LEFT JOIN streams st ON st.id = m.stream_id
        WHERE m.school_id = ?
          AND m.status IN ('scheduled', 'live')
          AND m.approval_status = 'approved'
          AND m.ends_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
          AND (m.created_by_type <> 'teacher' OR m.status = 'live')
          AND (
              (m.audience_type = 'school_students' AND EXISTS (
                  SELECT 1 FROM student_parents sp
                  JOIN students s ON s.id = sp.student_id
                  WHERE sp.parent_id = ? AND s.school_id = m.school_id AND s.status = 'active'
              ))
              OR (m.audience_type = 'stream_students' AND EXISTS (
                  SELECT 1 FROM student_parents sp
                  JOIN students s ON s.id = sp.student_id
                  WHERE sp.parent_id = ? AND s.school_id = m.school_id
                    AND s.status = 'active' AND s.class_id = m.class_id AND s.stream_id = m.stream_id
              ))
              OR (m.audience_type = 'selected_students' AND EXISTS (
                  SELECT 1 FROM school_live_meeting_invites mi
                  JOIN student_parents sp ON sp.student_id = mi.invitee_id
                  JOIN students s ON s.id = sp.student_id AND s.school_id = m.school_id
                  WHERE mi.meeting_id = m.id AND mi.invitee_type = 'student' AND mi.status = 'invited' AND sp.parent_id = ? AND s.status = 'active'
              ))
              OR
              m.audience_type = 'school_parents'
              OR (m.audience_type IN ('class_parents','class_students') AND EXISTS (
                  SELECT 1 FROM student_parents sp
                  JOIN students s ON s.id = sp.student_id
                  WHERE sp.parent_id = ? AND s.school_id = m.school_id
                    AND s.status = 'active' AND s.class_id = m.class_id
                    AND (m.stream_id IS NULL OR s.stream_id = m.stream_id)
              ))
          )
        ORDER BY m.starts_at ASC, m.id ASC");
    $stmt->execute([$school_id, $parent_id, $parent_id, $parent_id, $parent_id]);
    $meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    if (stripos($e->getMessage(), 'school_live_meetings') !== false || stripos($e->getMessage(), 'doesn\'t exist') !== false || stripos($e->getMessage(), 'does not exist') !== false) {
        $meetingsReady = false;
    } else {
        $meetingsLoadFailed = true;
        error_log('Parent live meetings load failed: ' . $e->getMessage());
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title>Live Meetings - <?php echo htmlspecialchars($parent_name, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        html, body { min-height: 100%; }
        body { min-height: 100vh; display: flex; flex-direction: column; margin: 0; background: #F0F4F9; color: #202124; font: 14px Roboto, Arial, sans-serif; }
        .main-content { flex: 1 0 auto; min-height: calc(100vh - 64px); margin: 0 0 0 256px; padding: 112px 32px 36px !important; transition: margin-left .3s ease; }
        .main-content.expanded { margin-left: 0; }
        body > .kenya-eduhub-footer-unique-2026 { flex: 0 0 auto; display: block; position: static !important; inset: auto !important; transform: none !important; clear: both; width: calc(100% - 256px); margin: 20px 0 0 256px !important; }
        .meetings-wrap { width: min(100%, 1040px); margin: 0 auto; }
        .page-heading { margin: 0 0 22px; }
        .page-heading h1 { margin: 0 0 6px; font-size: 25px; font-weight: 500; }
        .page-heading p { margin: 0; color: #5f6368; }
        .meeting-panel { padding: 20px; border: 1px solid #dfe4eb; border-radius: 14px; background: #F0F4F9; }
        .meeting-list { display: grid; gap: 12px; }
        .meeting-item { display: flex; align-items: center; justify-content: space-between; gap: 18px; padding: 16px 0; border-bottom: 1px solid #dadce0; }
        .meeting-item:last-child { padding-bottom: 0; border-bottom: 0; }
        .meeting-item h2 { margin: 0 0 5px; font-size: 16px; font-weight: 600; }
        .meeting-meta, .meeting-description { margin: 0; color: #5f6368; line-height: 1.5; }
        .meeting-description { margin-top: 7px; white-space: pre-wrap; overflow-wrap: anywhere; }
        .meeting-state { display: inline-flex; align-items: center; gap: 5px; margin-top: 8px; padding: 4px 9px; border-radius: 20px; background: #e8eaed; color: #3c4043; font-size: 12px; }
        .meeting-state.live { background: #fce8e6; color: #b3261e; }
        .meeting-server { display: inline-flex; align-items: center; gap: 5px; margin-top: 8px; margin-right: 6px; padding: 4px 9px; border: 1px solid #dfe4eb; border-radius: 20px; background: #F0F4F9; color: #3c4043; font-size: 12px; }
        .join-meeting { flex: 0 0 auto; display: inline-flex; align-items: center; gap: 7px; min-height: 42px; padding: 9px 16px; border: 0; border-radius: 22px; background: #e87524; color: #fff; text-decoration: none; font-weight: 600; }
        .join-meeting:hover { background: #cf6218; color: #fff; }
        .empty-state { padding: 30px 10px; color: #5f6368; text-align: center; }
        .empty-state .material-symbols-outlined { display: block; margin: 0 auto 8px; color: #7b8490; font-size: 34px; }
        @media(max-width:768px) { .main-content { min-height: 0; margin-left: 0; padding: 104px 14px 28px !important; } body > .kenya-eduhub-footer-unique-2026 { position: static !important; inset: auto !important; transform: none !important; flex: 0 0 auto; width: 100%; margin: 0 !important; padding: 1rem 0.5rem; } body > .kenya-eduhub-footer-unique-2026 .kenya-eduhub-footer-text-unique-2026 { flex-direction: row !important; flex-wrap: nowrap !important; justify-content: center; gap: 2px !important; white-space: nowrap; font-size: clamp(9px, 2.6vw, 12px); } .meeting-panel { padding: 16px 13px; } .meeting-item { align-items: flex-start; flex-direction: column; gap: 12px; } .join-meeting { width: 100%; justify-content: center; } .page-heading h1 { font-size: 22px; } }
    </style>
</head>
<body>
    <br>
    <br>
    <br>
    <br>
    <br>
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main-content" id="mainContent">
        <div class="meetings-wrap">
            <header class="page-heading"><h1>Live Meetings</h1><p>Join school meetings for your children. Teacher tutoring appears here after school approval and when the teacher opens it on a live server.</p></header>
            <?php if (!$meetingsReady): ?>
                <section class="meeting-panel"><h2 class="h5">Meeting setup is pending</h2><p class="mb-0">The school needs to apply <code>live/migrate_live_meetings.sql</code> before meetings can appear here.</p></section>
            <?php elseif ($meetingsLoadFailed): ?>
                <section class="meeting-panel"><p class="mb-0">We could not load meetings right now. Please refresh this page in a moment.</p></section>
            <?php elseif (!$meetings): ?>
                <section class="meeting-panel empty-state"><span class="material-symbols-outlined" aria-hidden="true">video_call</span><p class="mb-0">There are no upcoming meetings for your children at this time.</p></section>
            <?php else: ?>
                <section class="meeting-panel meeting-list" aria-label="Meetings available to your family">
                    <?php foreach ($meetings as $meeting): ?>
                        <?php $isLive = $meeting['status'] === 'live' || (strtotime($meeting['starts_at']) <= time() && strtotime($meeting['ends_at']) >= time()); $meetingServerNumber = ($meeting['provider'] ?? 'livekit') === 'zego' ? '2' : '1'; ?>
                        <article class="meeting-item">
                            <div>
                                <h2><?php echo htmlspecialchars($meeting['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                                <p class="meeting-meta"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $meeting['meeting_type'])), ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars(date('D, M j, Y · g:i a', strtotime($meeting['starts_at'])) . ' – ' . date('g:i a', strtotime($meeting['ends_at'])), ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="meeting-meta"><?php
                                    if ($meeting['audience_type'] === 'school_parents') {
                                        $meetingAudienceLabel = 'For all school parents';
                                    } elseif ($meeting['audience_type'] === 'school_students') {
                                        $meetingAudienceLabel = 'Tutoring open to all school students';
                                    } elseif ($meeting['audience_type'] === 'stream_students') {
                                        $meetingAudienceLabel = 'Tutoring for ' . ($meeting['class_name'] ?? 'your child’s class') . (!empty($meeting['stream_name']) ? ' · ' . $meeting['stream_name'] : ' stream');
                                    } elseif ($meeting['audience_type'] === 'selected_students') {
                                        $meetingAudienceLabel = 'Tutoring invitation for your child';
                                    } elseif ($meeting['audience_type'] === 'class_parents') {
                                        $meetingAudienceLabel = 'For parents of ' . ($meeting['class_name'] ?? 'your child’s class') . (!empty($meeting['stream_name']) ? ' · ' . $meeting['stream_name'] : '');
                                    } elseif ($meeting['audience_type'] === 'class_students') {
                                        $meetingAudienceLabel = 'Tutoring for ' . ($meeting['class_name'] ?? 'your child’s class') . (!empty($meeting['stream_name']) ? ' · ' . $meeting['stream_name'] : '');
                                    }
                                    echo htmlspecialchars($meetingAudienceLabel, ENT_QUOTES, 'UTF-8');
                                ?></p>
                                <span class="meeting-server"><span class="material-symbols-outlined" aria-hidden="true">dns</span>Server <?php echo $meetingServerNumber; ?></span>
                                <?php if (!empty($meeting['description'])): ?><p class="meeting-description"><?php echo htmlspecialchars($meeting['description'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
                                <span class="meeting-state<?php echo $isLive ? ' live' : ''; ?>"><?php echo $isLive ? 'Live now' : 'Scheduled'; ?></span>
                            </div>
                            <a class="join-meeting" href="../live/meeting?id=<?php echo (int) $meeting['id']; ?>" aria-label="<?php echo $isLive ? 'Join' : 'Open'; ?> meeting using Server <?php echo $meetingServerNumber; ?>"><span class="material-symbols-outlined" aria-hidden="true">video_call</span><?php echo $isLive ? 'Join' : 'Open'; ?> Server <?php echo $meetingServerNumber; ?></a>
                        </article>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
        </div>
    </main>
    <?php require __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
