<?php
$examiner_id = (int) ($_SESSION['examiner_id'] ?? 0);
$examiner_name = (string) ($_SESSION['examiner_name'] ?? 'Examiner');
$examinerStatus = 'unknown';
$examinerEmail = 'Not available';
$examinerSchoolName = 'School record unavailable';
$examinerSessionExpiry = 'Not available';

try {
    $stmt = $pdo->prepare('SELECT h.name, h.email, h.status, s.school_name FROM examination_department_heads h LEFT JOIN schools s ON s.id = h.school_id WHERE h.id = ? LIMIT 1');
    $stmt->execute([$examiner_id]);
    $settingsAccount = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $examiner_name = (string) ($settingsAccount['name'] ?? $examiner_name);
    $examinerEmail = (string) ($settingsAccount['email'] ?? $examinerEmail);
    $examinerStatus = ucwords(str_replace('_', ' ', (string) ($settingsAccount['status'] ?? $examinerStatus)));
    $examinerSchoolName = (string) ($settingsAccount['school_name'] ?? $examinerSchoolName);
} catch (Throwable $e) {
    error_log('Failed to load examiner settings: ' . $e->getMessage());
}

try {
    $stmt = $pdo->prepare('SELECT expires_at FROM examiner_sessions WHERE examiner_id = ? AND session_token = ? LIMIT 1');
    $stmt->execute([$examiner_id, (string) ($_SESSION['examiner_token'] ?? '')]);
    $expiry = $stmt->fetchColumn();
    if ($expiry) {
        $examinerSessionExpiry = date('M j, Y g:i A', strtotime((string) $expiry));
    }
} catch (Throwable $e) {
    error_log('Failed to load examiner session details: ' . $e->getMessage());
}

$examiner_page_title = 'Settings';
$examiner_page_intro = 'Review your account access, education notifications, and available support.';
$examiner_page_sections = [
    [
        'title' => 'Account',
        'icon' => 'fa-user-gear',
        'description' => 'Your sign-in identity and account status.',
        'items' => [
            ['label' => 'Name', 'value' => $examiner_name],
            ['label' => 'Email', 'value' => $examinerEmail],
            ['label' => 'Account status', 'value' => $examinerStatus],
        ],
        'link' => ['label' => 'View profile', 'href' => 'profile', 'icon' => 'fa-arrow-right'],
    ],
    [
        'title' => 'School access',
        'icon' => 'fa-school',
        'description' => 'The school assignment controls which examination records you can open.',
        'items' => [
            ['label' => 'Assigned school', 'value' => $examinerSchoolName],
            ['label' => 'Portal access', 'value' => 'Examination and education records'],
            ['label' => 'Access changes', 'value' => 'Managed by your school administrator'],
        ],
    ],
    [
        'title' => 'Education notifications',
        'icon' => 'fa-bell',
        'description' => 'School updates related to education are shown in your Messages screen.',
        'items' => [
            ['label' => 'Messages', 'value' => 'Education and examination updates'],
            ['label' => 'Financial messages', 'value' => 'Not shown in the examiner portal'],
            ['label' => 'Open messages', 'value' => 'Review the latest notices from your school'],
        ],
        'link' => ['label' => 'Go to messages', 'href' => 'messages', 'icon' => 'fa-arrow-right'],
    ],
    [
        'title' => 'Sign-in and security',
        'icon' => 'fa-lock',
        'description' => 'Your examiner session is protected by a sign-in token.',
        'items' => [
            ['label' => 'Current session expires', 'value' => $examinerSessionExpiry],
            ['label' => 'Password or access changes', 'value' => 'Contact your school administrator'],
            ['label' => 'Sign out', 'value' => 'End this session from the account menu or sidebar'],
        ],
        'link' => ['label' => 'Log out', 'href' => 'logout', 'icon' => 'fa-right-from-bracket'],
    ],
];
require __DIR__ . '/portal_info_page.php';
