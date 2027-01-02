-- Admin-managed credentials for both supported live video providers.
-- Apply this migration to users_db. It does not copy credentials from config files.

CREATE TABLE IF NOT EXISTS `admin_live_video_settings` (
    `id` tinyint unsigned NOT NULL,
    `livekit_url` varchar(512) NOT NULL DEFAULT '',
    `livekit_api_key` varchar(255) NOT NULL DEFAULT '',
    `livekit_api_secret` varchar(255) NOT NULL DEFAULT '',
    `zego_app_id` varchar(32) NOT NULL DEFAULT '',
    `zego_server_url` varchar(512) NOT NULL DEFAULT '',
    `zego_server_secret` varchar(255) NOT NULL DEFAULT '',
    `updated_by_user_id` int(11) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
