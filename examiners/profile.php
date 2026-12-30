<?php
$examiner_id = (int) ($_SESSION['examiner_id'] ?? 0);
$examiner_name = (string) ($_SESSION['examiner_name'] ?? 'Examiner');
$examinerProfile = [];
$examinerSchoolName = 'School record unavailable';

try {
    $stmt = $pdo->prepare('SELECT h.*, s.school_name FROM examination_department_heads h LEFT JOIN schools s ON s.id = h.school_id WHERE h.id = ? LIMIT 1');
    $stmt->execute([$examiner_id]);
    $examinerProfile = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $examiner_name = (string) ($examinerProfile['name'] ?? $examiner_name);
    $examinerSchoolName = (string) ($examinerProfile['school_name'] ?? $examinerSchoolName);
} catch (Throwable $e) {
    error_log('Failed to load examiner profile: ' . $e->getMessage());
}

$examinerStatus = (string) ($examinerProfile['status'] ?? 'unknown');
$examinerStatusLabel = ucwords(str_replace('_', ' ', $examinerStatus));
$examiner_page_title = 'Profile';
$examiner_page_intro = 'Review the examiner account and school assignment connected to your sign-in.';
$examiner_page_sections = [
    [
        'title' => 'Personal details',
        'icon' => 'fa-user',
        'description' => 'Identity and contact details held for this examiner account.',
        'items' => [
            ['label' => 'Full name', 'value' => $examiner_name],
            ['label' => 'Email address', 'value' => (string) ($examinerProfile['email'] ?? 'Not available')],
        ],
    ],
    [
        'title' => 'School assignment',
        'icon' => 'fa-school',
        'description' => 'School whose examination records are available in this portal.',
        'items' => [
            ['label' => 'School', 'value' => $examinerSchoolName],
            ['label' => 'Portal role', 'value' => 'Examination department'],
        ],
    ],
    [
        'title' => 'Account status',
        'icon' => 'fa-shield-halved',
        'description' => 'Your access is checked when you sign in to the examiner portal.',
        'items' => [
            ['label' => 'Status', 'value' => $examinerStatusLabel],
            ['label' => 'Signed-in account', 'value' => (string) ($examinerProfile['email'] ?? 'Not available')],
            ['label' => 'Access scope', 'value' => 'Education and examination information'],
        ],
    ],
];
require __DIR__ . '/portal_info_page.php';
