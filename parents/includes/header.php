<?php
// Parent Header Include
// Include this file from an authenticated parent page.
// Requires $parent_name variable to be set with parent name
$parent_message_count = 0;
if (isset($pdo, $_SESSION['parent_id'])) {
    if (empty($_SESSION['parent_messages_seen_at'])) {
        $_SESSION['parent_messages_seen_at'] = date('Y-m-d H:i:s');
    }
    try {
        $stmt = $pdo->prepare("SELECT p.school_id, p.phone FROM parents p WHERE p.id = ? LIMIT 1");
        $stmt->execute([(int) $_SESSION['parent_id']]);
        $parentHeaderRecord = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($parentHeaderRecord && !empty($parentHeaderRecord['phone'])) {
            $stmt = $pdo->prepare("SELECT s.first_name, s.last_name, s.admission_number FROM students s JOIN student_parents sp ON sp.student_id = s.id WHERE sp.parent_id = ? AND s.school_id = ? AND s.status = 'active'");
            $stmt->execute([(int) $_SESSION['parent_id'], (int) $parentHeaderRecord['school_id']]);
            $linkedChildrenForMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($linkedChildrenForMessages) {
                $stmt = $pdo->prepare("SELECT message FROM sms_logs WHERE school_id = ? AND recipient_phone = ? AND recipient_type = 'parent' AND sent_at > ? ORDER BY sent_at DESC LIMIT 300");
                $stmt->execute([(int) $parentHeaderRecord['school_id'], $parentHeaderRecord['phone'], $_SESSION['parent_messages_seen_at']]);
                foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $parentMessageBody) {
                    foreach ($linkedChildrenForMessages as $linkedChild) {
                        $linkedChildName = trim(($linkedChild['first_name'] ?? '') . ' ' . ($linkedChild['last_name'] ?? ''));
                        $linkedChildAdmission = trim((string) ($linkedChild['admission_number'] ?? ''));
                        if (($linkedChildAdmission !== '' && stripos($parentMessageBody, $linkedChildAdmission) !== false)
                            || ($linkedChildName !== '' && stripos($parentMessageBody, $linkedChildName) !== false)) {
                            $parent_message_count++;
                            break;
                        }
                    }
                }
            }
        }
    } catch (Throwable $e) {
        // Keep the shared parent header available if message logs are unavailable.
    }
}
?>

<!-- Material Symbols Icons -->
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

<!-- Header -->
<header class="header">
    <div class="header-left">
        <button class="menu-btn" onclick="toggleSidebar()">
            <span class="parent-menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>
        </button>
        <div class="logo">
            <?php require_once dirname(__DIR__) . '/../includes/logo.php'; ?>
        </div>
    </div>
    <div class="header-right">
        <?php $parent_message_count = (int) ($parent_message_count ?? 0); ?>
        <a class="parent-messages-action" href="messages" aria-label="Messages<?php echo $parent_message_count > 0 ? ', ' . $parent_message_count . ' new messages' : ''; ?>" title="Messages<?php echo $parent_message_count > 0 ? ' · ' . $parent_message_count . ' new' : ''; ?>">
            <span class="material-symbols-outlined" aria-hidden="true">notifications</span>
            <?php if ($parent_message_count > 0): ?>
                <span class="parent-message-count" aria-hidden="true"><?php echo $parent_message_count > 99 ? '99+' : $parent_message_count; ?></span>
            <?php endif; ?>
        </a>
        <a class="parent-messages-action" href="help" aria-label="Support guide" title="Support guide">
            <span class="material-symbols-outlined" aria-hidden="true">help_outline</span>
        </a>
        <details class="parent-profile-menu">
            <summary aria-label="Open parent account menu" title="Account menu">
                <span class="user-avatar" aria-hidden="true">
                    <?php echo htmlspecialchars(strtoupper(substr($parent_name ?? 'P', 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </summary>
            <nav class="parent-profile-popover" aria-label="Parent account">
                <a href="profile"><span class="material-symbols-outlined" aria-hidden="true">person</span>Profile</a>
                <a class="parent-profile-logout" href="logout"><span class="material-symbols-outlined" aria-hidden="true">logout</span>Log out</a>
            </nav>
        </details>
    </div>
</header>

<style>
    :root {
        --sidebar-width: 256px;
        --header-height: 64px;
        --primary-color: #1a73e8;
        --primary-orange: #FF6B35;
        --primary-gold: #ffc107;
        --secondary-color: #5f6368;
        --bg-color: #F0F4F9;
        --card-bg: #F0F4F9;
        --text-color: #202124;
        --border-color: #e8eaed;
    }

    .header {
        position: fixed !important;
        top: 0;
        left: 0;
        right: 0;
        height: var(--header-height);
        background: var(--card-bg);
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        padding: 0 24px;
        z-index: 1000;
        transition: background 0.3s ease, border-color 0.3s ease;
    }

    .header-left {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .menu-btn {
        background: none;
        border: none;
        cursor: pointer;
        padding: 12px;
        border-radius: 50%;
        color: #5f6368;
        transition: background 0.2s;
        width: 48px;
        height: 48px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .menu-btn:hover {
        background: #f1f3f4;
    }

    .parent-menu-icon {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
        width: 22px;
    }

    .parent-menu-icon span {
        display: block;
        height: 2px;
        border-radius: 2px;
        background: currentColor;
    }

    .parent-menu-icon span:nth-child(1) { width: 22px; }
    .parent-menu-icon span:nth-child(2) { width: 16px; }
    .parent-menu-icon span:nth-child(3) { width: 10px; }

    .material-symbols-outlined {
        font-size: 24px;
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
    }

    .logo {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 18px;
        font-weight: 400;
        color: var(--text-color);
    }

    .header-right {
        margin-left: auto;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .parent-messages-action {
        position: relative;
        width: 40px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        color: #5f6368;
        text-decoration: none;
    }

    .parent-messages-action:hover,
    .parent-messages-action:focus-visible {
        background: #e8eaed;
        color: #202124;
        outline: none;
    }

    .parent-message-count {
        position: absolute;
        top: 1px;
        right: 0;
        min-width: 17px;
        height: 17px;
        padding: 0 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid var(--card-bg);
        border-radius: 10px;
        background: #d93025;
        color: #fff;
        font: 500 10px/1 Roboto, Arial, sans-serif;
    }

    .user-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #FF6B35;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 500;
        font-size: 14px;
    }

    .parent-profile-menu {
        position: relative;
    }

    .parent-profile-menu > summary {
        display: flex;
        align-items: center;
        justify-content: center;
        list-style: none;
        cursor: pointer;
        border-radius: 50%;
        outline-offset: 3px;
    }

    .parent-profile-menu > summary::-webkit-details-marker {
        display: none;
    }

    .parent-profile-menu > summary:hover .user-avatar {
        box-shadow: 0 0 0 4px rgba(26, 115, 232, 0.12);
    }

    .parent-profile-popover {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        width: 176px;
        padding: 8px;
        background: #fff;
        border: 1px solid #dadce0;
        border-radius: 12px;
        box-shadow: 0 4px 16px rgba(60, 64, 67, 0.2);
        z-index: 1100;
    }

    .parent-profile-popover a {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 40px;
        padding: 0 12px;
        border-radius: 8px;
        color: #3c4043;
        font-size: 14px;
        text-decoration: none;
    }

    .parent-profile-popover a:hover,
    .parent-profile-popover a:focus-visible {
        background: #f1f3f4;
        outline: none;
    }

    .parent-profile-popover .material-symbols-outlined {
        font-size: 20px;
        color: #5f6368;
    }

    .parent-profile-popover .parent-profile-logout {
        margin-top: 4px;
        padding-top: 4px;
        border-top: 1px solid #e8eaed;
        border-radius: 0 0 8px 8px;
    }

    @media (max-width: 768px) {
        .header {
            padding: 0 16px;
        }
    }
</style>

<style id="parent-desktop-button-sizing">
    @media (min-width: 769px) {
        .main-content .btn,
        .main-content button[type="submit"],
        .main-content button[type="button"],
        .main-content a.btn,
        .modal .btn,
        .modal button[type="submit"],
        .modal button[type="button"] {
            display: inline-flex !important;
            width: auto !important;
            max-width: 100%;
            flex: 0 0 auto !important;
            align-self: center;
            justify-self: start;
            white-space: nowrap;
        }

        .main-content .action-buttons .btn,
        .main-content .d-grid > .btn,
        .main-content .d-grid > button,
        .main-content .card-header .btn,
        .main-content .card-title .btn {
            width: auto !important;
            flex: 0 0 auto !important;
        }
    }
</style>

<style id="parent-shared-mobile-layout">
    @media (max-width: 768px) {
        .main-content,
        .support-guide-main {
            width: 100%;
            max-width: 100%;
            margin-left: 0 !important;
            padding: 18px 14px 28px !important;
            overflow-x: clip;
        }

        .main-content h1,
        .support-guide-main h1 {
            font-size: clamp(22px, 6vw, 28px);
            line-height: 1.2;
        }

        .main-content > .card,
        .main-content .content-card,
        .main-content .panel,
        .main-content .section-card {
            max-width: 100%;
            margin-bottom: 16px;
            border-radius: 14px;
        }

        .main-content input:not([type="checkbox"]):not([type="radio"]),
        .main-content select,
        .main-content textarea {
            max-width: 100%;
            min-height: 42px;
            font-size: 16px;
        }

        .main-content textarea { min-height: 96px; }

        .main-content .table-responsive,
        .main-content .table-wrap,
        .main-content .table-container {
            width: 100%;
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .main-content .table-responsive > table,
        .main-content .table-wrap > table,
        .main-content .table-container > table {
            min-width: 620px;
        }

        .main-content .action-buttons,
        .main-content .form-actions,
        .main-content .quick-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .main-content .action-buttons .btn,
        .main-content .form-actions .btn,
        .main-content .quick-actions .btn {
            max-width: 100%;
            white-space: normal;
        }
    }

    @media (max-width: 480px) {
        .main-content,
        .support-guide-main { padding-right: 12px !important; padding-left: 12px !important; }
        .main-content > .card { padding: 14px; }
        .main-content .card-title { font-size: 16px; }
    }
</style>
