<?php
$examiner_page_title = 'Profile';
$examiner_page_body = htmlspecialchars($examiner_name ?? 'Examiner', ENT_QUOTES, 'UTF-8');
require __DIR__ . '/portal_info_page.php';
