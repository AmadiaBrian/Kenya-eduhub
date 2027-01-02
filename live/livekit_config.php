<?php
// Private local configuration for LiveKit meeting credentials.
// This file is intentionally excluded from version control.
if (!defined('KENYAEDUHUB_LIVEKIT_CONFIG_BOOTSTRAP')) {
    http_response_code(404);
    exit;
}

return [
    'url' => 'wss://kenya-eduhub-gbnobfnx.livekit.cloud', // Example: wss://your-project.livekit.cloud
    'api_key' => 'APILhC6VmrqdxwK',
    'api_secret' => 'c32pvWmOafujQ1cnKgkPT21ns0PllQa6bj2cGBx5Q1Z'
];
