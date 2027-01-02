<?php
/** ZEGO Video Conference Kit configuration and Token04 generation. */

$zegoConfig = [
    'app_id' => (int) (getenv('ZEGO_APP_ID') ?: 0),
    'server_url' => trim((string) (getenv('ZEGO_SERVER_URL') ?: '')),
    'server_secret' => trim((string) (getenv('ZEGO_SERVER_SECRET') ?: ''))
];
$zegoPrivateConfigFile = __DIR__ . '/zego_config.php';
if (is_file($zegoPrivateConfigFile)) {
    if (!defined('KENYAEDUHUB_ZEGO_CONFIG_BOOTSTRAP')) {
        define('KENYAEDUHUB_ZEGO_CONFIG_BOOTSTRAP', true);
    }
    $zegoFileConfig = require $zegoPrivateConfigFile;
    if (is_array($zegoFileConfig)) {
        foreach (['app_id', 'server_url', 'server_secret'] as $zegoKey) {
            if (($zegoKey === 'app_id' && $zegoConfig[$zegoKey] <= 0) || ($zegoKey !== 'app_id' && $zegoConfig[$zegoKey] === '')) {
                if (isset($zegoFileConfig[$zegoKey])) {
                    $zegoConfig[$zegoKey] = $zegoKey === 'app_id'
                        ? (int) $zegoFileConfig[$zegoKey]
                        : trim((string) $zegoFileConfig[$zegoKey]);
                }
            }
        }
    }
}

// Admin-managed settings take precedence after the migration and first save.
// The old environment/private-file values remain a fallback until then.
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $zegoDatabaseSettings = $pdo->query('SELECT zego_app_id, zego_server_url, zego_server_secret FROM admin_live_video_settings WHERE id = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if (is_array($zegoDatabaseSettings)) {
            $zegoConfig['app_id'] = (int) ($zegoDatabaseSettings['zego_app_id'] ?? 0);
            $zegoConfig['server_url'] = trim((string) ($zegoDatabaseSettings['zego_server_url'] ?? ''));
            $zegoConfig['server_secret'] = trim((string) ($zegoDatabaseSettings['zego_server_secret'] ?? ''));
        }
    } catch (Throwable $e) {
        // The migration is applied manually; keep legacy settings usable until then.
    }
}
function zegoMeetingIsConfigured(): bool
{
    return isset($GLOBALS['zegoConfig'])
        && (int) ($GLOBALS['zegoConfig']['app_id'] ?? 0) > 0
        && strlen((string) ($GLOBALS['zegoConfig']['server_secret'] ?? '')) === 32;
}

/**
 * Generate ZEGO Token04 on the server. The format and AES-CBC payload follow
 * ZEGO's published Token04 specification. The secret never leaves PHP.
 */
function createZegoToken04(int $appId, string $userId, string $serverSecret, int $validSeconds = 3600): string
{
    if ($appId <= 0 || $userId === '' || strlen($serverSecret) !== 32) {
        throw new InvalidArgumentException('ZEGO AppID, user ID, and 32-character ServerSecret are required.');
    }
    if (!function_exists('openssl_encrypt')) {
        throw new RuntimeException('PHP OpenSSL is required to create ZEGO meeting tokens.');
    }

    $now = time();
    $expiresAt = $now + max(60, min($validSeconds, 86400));
    $iv = bin2hex(random_bytes(8)); // ZEGO Token04 uses a 16-byte UTF-8 IV.
    $body = json_encode([
        'app_id' => $appId,
        'user_id' => $userId,
        'nonce' => random_int(0, 2147483647),
        'ctime' => $now,
        'expire' => $expiresAt
    ], JSON_UNESCAPED_SLASHES);
    if ($body === false) {
        throw new RuntimeException('Could not encode ZEGO token data.');
    }
    $ciphertext = openssl_encrypt($body, 'AES-256-CBC', $serverSecret, OPENSSL_RAW_DATA, $iv);
    if ($ciphertext === false || strlen($ciphertext) > 65535) {
        throw new RuntimeException('Could not encrypt ZEGO token data.');
    }

    $tokenBytes = pack('N2', 0, $expiresAt)
        . pack('n', strlen($iv)) . $iv
        . pack('n', strlen($ciphertext)) . $ciphertext;
    return '04' . base64_encode($tokenBytes);
}
