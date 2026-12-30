-- Per-examiner read watermark for education messages shown from sms_logs.
-- Apply this once to the application's database before using unread badges.
CREATE TABLE IF NOT EXISTS examiner_message_read_state (
    examiner_id INT NOT NULL,
    last_seen_sms_log_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (examiner_id),
    KEY idx_examiner_message_read_state_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Treat messages already in the log as previously seen when this feature is installed.
INSERT INTO examiner_message_read_state (examiner_id, last_seen_sms_log_id)
SELECT h.id, COALESCE(MAX(sl.id), 0)
FROM examination_department_heads h
LEFT JOIN sms_logs sl ON sl.school_id = h.school_id
GROUP BY h.id
ON DUPLICATE KEY UPDATE examiner_id = VALUES(examiner_id);
