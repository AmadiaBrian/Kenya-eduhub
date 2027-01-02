-- Teacher tutoring proposal and school approval support.
-- Select users_db and run this after live/migrate_live_meetings.sql.
-- Safe when some or all approval columns/index already exist.

SET @teacher_meeting_schema = DATABASE();

SET @teacher_meeting_ddl = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @teacher_meeting_schema AND TABLE_NAME = 'school_live_meetings' AND COLUMN_NAME = 'approval_status') = 0,
    'ALTER TABLE `school_live_meetings` ADD COLUMN `approval_status` enum(''pending'',''approved'',''rejected'') NOT NULL DEFAULT ''approved'' AFTER `status`',
    'SELECT 1'
);
PREPARE teacher_meeting_stmt FROM @teacher_meeting_ddl;
EXECUTE teacher_meeting_stmt;
DEALLOCATE PREPARE teacher_meeting_stmt;

SET @teacher_meeting_ddl = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @teacher_meeting_schema AND TABLE_NAME = 'school_live_meetings' AND COLUMN_NAME = 'approved_by_school_id') = 0,
    'ALTER TABLE `school_live_meetings` ADD COLUMN `approved_by_school_id` int(11) DEFAULT NULL AFTER `approval_status`',
    'SELECT 1'
);
PREPARE teacher_meeting_stmt FROM @teacher_meeting_ddl;
EXECUTE teacher_meeting_stmt;
DEALLOCATE PREPARE teacher_meeting_stmt;

SET @teacher_meeting_ddl = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @teacher_meeting_schema AND TABLE_NAME = 'school_live_meetings' AND COLUMN_NAME = 'approved_at') = 0,
    'ALTER TABLE `school_live_meetings` ADD COLUMN `approved_at` datetime DEFAULT NULL AFTER `approved_by_school_id`',
    'SELECT 1'
);
PREPARE teacher_meeting_stmt FROM @teacher_meeting_ddl;
EXECUTE teacher_meeting_stmt;
DEALLOCATE PREPARE teacher_meeting_stmt;

SET @teacher_meeting_ddl = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @teacher_meeting_schema AND TABLE_NAME = 'school_live_meetings' AND COLUMN_NAME = 'rejection_reason') = 0,
    'ALTER TABLE `school_live_meetings` ADD COLUMN `rejection_reason` varchar(500) DEFAULT NULL AFTER `approved_at`',
    'SELECT 1'
);
PREPARE teacher_meeting_stmt FROM @teacher_meeting_ddl;
EXECUTE teacher_meeting_stmt;
DEALLOCATE PREPARE teacher_meeting_stmt;

SET @teacher_meeting_ddl = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = @teacher_meeting_schema AND TABLE_NAME = 'school_live_meetings' AND INDEX_NAME = 'idx_school_live_meeting_approval') = 0,
    'ALTER TABLE `school_live_meetings` ADD KEY `idx_school_live_meeting_approval` (`school_id`,`approval_status`,`starts_at`)',
    'SELECT 1'
);
PREPARE teacher_meeting_stmt FROM @teacher_meeting_ddl;
EXECUTE teacher_meeting_stmt;
DEALLOCATE PREPARE teacher_meeting_stmt;

ALTER TABLE `school_live_meetings`
    MODIFY COLUMN `audience_type` enum('class_students','class_parents','stream_students','school_students','selected_students','school_parents','school_staff','organization','invited_only') NOT NULL DEFAULT 'invited_only';
