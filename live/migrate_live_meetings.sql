-- Live meeting records, invitations, and attendance for Kenya EduHub.
-- Apply once to users_db. Video is provided by the selected configured server;
-- this database stores meeting metadata and application-level access records only.

CREATE TABLE IF NOT EXISTS `school_live_meetings` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `school_id` int(11) NOT NULL,
    `title` varchar(200) NOT NULL,
    `meeting_type` enum('student_tutoring','parent_meeting','organization_meeting','other') NOT NULL DEFAULT 'other',
    `audience_type` enum('class_students','class_parents','stream_students','school_students','selected_students','school_parents','school_staff','organization','invited_only') NOT NULL DEFAULT 'invited_only',
    `audience_label` varchar(180) DEFAULT NULL,
    `class_id` int(11) DEFAULT NULL,
    `stream_id` int(11) DEFAULT NULL,
    `description` text DEFAULT NULL,
    `starts_at` datetime NOT NULL,
    `ends_at` datetime NOT NULL,
    `provider` enum('livekit','zego','zoom','youtube','external') NOT NULL DEFAULT 'livekit',
    `provider_room_name` varchar(128) DEFAULT NULL,
    `provider_join_url` varchar(1000) DEFAULT NULL,
    `status` enum('scheduled','live','ended','cancelled') NOT NULL DEFAULT 'scheduled',
    `created_by_type` varchar(40) NOT NULL DEFAULT 'school',
    `created_by_id` int(11) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_school_live_meeting_room` (`provider_room_name`),
    KEY `idx_school_live_meetings_schedule` (`school_id`,`starts_at`,`status`),
    KEY `idx_school_live_meetings_audience` (`school_id`,`audience_type`,`class_id`,`stream_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `school_live_meeting_invites` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `meeting_id` bigint(20) unsigned NOT NULL,
    `invitee_type` enum('student','parent','teacher','employee','account','guest') NOT NULL,
    `invitee_id` int(11) DEFAULT NULL,
    `invitee_name` varchar(200) DEFAULT NULL,
    `invitee_email` varchar(255) DEFAULT NULL,
    `access_token_hash` char(64) DEFAULT NULL,
    `status` enum('invited','accepted','declined','revoked') NOT NULL DEFAULT 'invited',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_live_meeting_invite_lookup` (`meeting_id`,`invitee_type`,`invitee_id`,`status`),
    KEY `idx_live_meeting_guest_email` (`meeting_id`,`invitee_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `school_live_meeting_attendance` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `meeting_id` bigint(20) unsigned NOT NULL,
    `participant_type` enum('student','parent','teacher','employee','account','guest') NOT NULL,
    `participant_id` int(11) DEFAULT NULL,
    `participant_identity` varchar(128) NOT NULL,
    `participant_name` varchar(200) NOT NULL,
    `joined_at` datetime NOT NULL,
    `left_at` datetime DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_live_meeting_attendance` (`meeting_id`,`joined_at`),
    KEY `idx_live_meeting_participant` (`participant_type`,`participant_id`,`meeting_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Explicitly connect dashboard sign-ins to school student records so class
-- tutoring rooms can verify that a signed-in account belongs to that student.
CREATE TABLE IF NOT EXISTS `school_student_accounts` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `school_id` int(11) NOT NULL,
    `student_id` int(11) NOT NULL,
    `user_id` int(10) unsigned NOT NULL,
    `status` enum('active','revoked') NOT NULL DEFAULT 'active',
    `linked_by_school_id` int(11) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_school_student_account` (`school_id`,`student_id`),
    UNIQUE KEY `uq_dashboard_user_student_account` (`user_id`),
    KEY `idx_school_student_accounts_student` (`school_id`,`student_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
