<?php
$teacher_id = (int) ($_SESSION['teacher_id'] ?? 0);
$school_id = (int) ($_SESSION['school_id'] ?? 0);
$teacher_name = (string) ($_SESSION['teacher_name'] ?? 'Teacher');
$active_page = 'settings';
$teacherSettings = [];
$teacherLoginEmail = '';
try {
    $stmt = $pdo->prepare('SELECT t.first_name, t.last_name, t.phone, t.email, t.teacher_type, t.status, s.school_name FROM teachers t LEFT JOIN schools s ON s.id = t.school_id WHERE t.id = ? AND t.school_id = ? LIMIT 1');
    $stmt->execute([$teacher_id, $school_id]);
    $teacherSettings = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $stmt = $pdo->prepare('SELECT email FROM teacher_logins WHERE teacher_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1');
    $stmt->execute([$teacher_id]);
    $teacherLoginEmail = (string) ($stmt->fetchColumn() ?: '');
} catch (Throwable $e) {
    error_log('Teacher settings page could not load account details: ' . $e->getMessage());
}
$teacherDisplayName = trim((string) (($teacherSettings['first_name'] ?? '') . ' ' . ($teacherSettings['last_name'] ?? ''))) ?: $teacher_name;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title>Settings - <?php echo htmlspecialchars($teacherDisplayName, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <style>
        body { margin: 0; background: #F0F4F9; color: #202124; font: 14px Roboto, Arial, sans-serif; }
        #mainContent { min-height: calc(100vh - 64px); padding-top: 30px; }
        .teacher-page-heading { margin: 0 0 6px; font-size: 25px; font-weight: 500; }
        .teacher-page-intro { color: #5f6368; margin: 0 0 22px; }
        .teacher-settings-section { padding: 20px 0; border-top: 1px solid #dadce0; }
        .teacher-settings-section h2 { font-size: 16px; font-weight: 600; margin: 0 0 5px; }
        .teacher-settings-section > p { color: #5f6368; margin: 0 0 14px; }
        .teacher-settings-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 26px; }
        .teacher-setting-row { padding: 12px 0; border-bottom: 1px solid #e8eaed; }
        .teacher-setting-row span { display: block; color: #5f6368; font-size: 12px; margin-bottom: 4px; }
        .teacher-setting-row strong { font-weight: 500; overflow-wrap: anywhere; }
        .teacher-settings-link { display: inline-flex; align-items: center; gap: 9px; color: #b64a0b; text-decoration: none; font-weight: 600; padding: 9px 0; }
        .teacher-settings-link:hover { text-decoration: underline; }
        .teacher-settings-link .material-symbols-outlined { font-size: 20px; }
        @media (max-width: 768px) { #mainContent { padding: 22px 16px 70px; } .teacher-settings-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main-content" id="mainContent">
        <h1 class="teacher-page-heading">Settings</h1>
        <p class="teacher-page-intro">Review your teacher account and manage the details available to you.</p>
        <section class="teacher-settings-section">
            <h2>Account details</h2>
            <p>These details identify your account and help the school reach you.</p>
            <div class="teacher-settings-grid">
                <div class="teacher-setting-row"><span>Name</span><strong><?php echo htmlspecialchars($teacherDisplayName, ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div class="teacher-setting-row"><span>Sign-in email</span><strong><?php echo htmlspecialchars($teacherLoginEmail ?: (string) ($teacherSettings['email'] ?? 'Not set'), ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div class="teacher-setting-row"><span>Phone</span><strong><?php echo htmlspecialchars((string) ($teacherSettings['phone'] ?? 'Not set'), ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div class="teacher-setting-row"><span>School</span><strong><?php echo htmlspecialchars((string) ($teacherSettings['school_name'] ?? 'Not available'), ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div class="teacher-setting-row"><span>Role</span><strong><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($teacherSettings['teacher_type'] ?? 'Teacher'))), ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div class="teacher-setting-row"><span>Account status</span><strong><?php echo htmlspecialchars(ucfirst((string) ($teacherSettings['status'] ?? 'Active')), ENT_QUOTES, 'UTF-8'); ?></strong></div>
            </div>
            <a class="teacher-settings-link" href="profile"><span class="material-symbols-outlined">manage_accounts</span>Update profile details</a>
        </section>
        <section class="teacher-settings-section">
            <h2>Account access</h2>
            <p>Your school manages teacher sign-in access. Contact the school administrator if you need help changing your login or restoring access.</p>
            <a class="teacher-settings-link" href="help"><span class="material-symbols-outlined">help_outline</span>Read the teacher support guide</a>
        </section>
        <section class="teacher-settings-section">
            <h2>Messages and notifications</h2>
            <p>School SMS notices addressed to your teacher phone number appear in Messages. Opening that page clears the unread badge for your current sign-in session.</p>
            <a class="teacher-settings-link" href="messages"><span class="material-symbols-outlined">notifications</span>Open messages</a>
        </section>
    </main>
    <?php require __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
