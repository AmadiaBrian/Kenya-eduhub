<?php
/** LiveKit configuration and short-lived participant token helpers. */

$liveKitConfig = [
    'url' => trim((string) (getenv('LIVEKIT_URL') ?: '')),
    'api_key' => trim((string) (getenv('LIVEKIT_API_KEY') ?: '')),
    'api_secret' => trim((string) (getenv('LIVEKIT_API_SECRET') ?: ''))
];

$liveKitPrivateConfigFile = __DIR__ . '/livekit_config.php';
if (is_file($liveKitPrivateConfigFile)) {
    define('KENYAEDUHUB_LIVEKIT_CONFIG_BOOTSTRAP', true);
    $liveKitFileConfig = require $liveKitPrivateConfigFile;
    if (is_array($liveKitFileConfig)) {
        foreach (['url', 'api_key', 'api_secret'] as $liveKitConfigKey) {
            if ($liveKitConfig[$liveKitConfigKey] === '' && isset($liveKitFileConfig[$liveKitConfigKey])) {
                $liveKitConfig[$liveKitConfigKey] = trim((string) $liveKitFileConfig[$liveKitConfigKey]);
            }
        }
    }
}

if (!defined('LIVEKIT_URL')) {
    define('LIVEKIT_URL', $liveKitConfig['url']);
}
if (!defined('LIVEKIT_API_KEY')) {
    define('LIVEKIT_API_KEY', $liveKitConfig['api_key']);
}
if (!defined('LIVEKIT_API_SECRET')) {
    define('LIVEKIT_API_SECRET', $liveKitConfig['api_secret']);
}

function liveMeetingIsConfigured(): bool
{
    return LIVEKIT_URL !== '' && LIVEKIT_API_KEY !== '' && LIVEKIT_API_SECRET !== '';
}

function liveMeetingBase64UrlEncode(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

/**
 * Create a short-lived LiveKit room token. Names are display metadata; identity
 * and room values are opaque identifiers so personal details are not in logs.
 */
function createLiveMeetingToken(string $roomName, string $identity, string $displayName, bool $canPublish, bool $isHost = false): string
{
    if (!liveMeetingIsConfigured()) {
        throw new RuntimeException('Live meeting service is not configured.');
    }
    if ($roomName === '' || $identity === '' || $displayName === '') {
        throw new InvalidArgumentException('Meeting room and participant details are required.');
    }

    $now = time();
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $videoGrant = [
        'roomJoin' => true,
        'room' => $roomName,
        'canPublish' => $canPublish,
        'canSubscribe' => true,
        'canPublishData' => true
    ];
    if ($isHost) {
        $videoGrant['roomAdmin'] = true;
    }
    $claims = [
        'iss' => LIVEKIT_API_KEY,
        'sub' => $identity,
        'name' => $displayName,
        'iat' => $now,
        'nbf' => $now - 5,
        'exp' => $now + 600,
        'video' => $videoGrant
    ];

    $encodedHeader = liveMeetingBase64UrlEncode((string) json_encode($header, JSON_UNESCAPED_SLASHES));
    $encodedClaims = liveMeetingBase64UrlEncode((string) json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    $message = $encodedHeader . '.' . $encodedClaims;
    $signature = hash_hmac('sha256', $message, LIVEKIT_API_SECRET, true);
    return $message . '.' . liveMeetingBase64UrlEncode($signature);
}
