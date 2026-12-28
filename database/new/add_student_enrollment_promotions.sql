-- Run after add_class_ordering.sql.
-- Creates year-based student placements and an audit trail for promotion decisions.
-- Existing class assignments are recorded for the current year only; earlier class
-- placements are not inferred because the legacy schema did not store that history.

INSERT IGNORE INTO `academic_years` (`school_id`, `year`, `is_active`)
SELECT `school_id`, `year`, 0
FROM `terms`
GROUP BY `school_id`, `year`;

INSERT IGNORE INTO `academic_years` (`school_id`, `year`, `is_active`)
SELECT `id`, YEAR(CURDATE()), 1
FROM `schools`;

CREATE TABLE IF NOT EXISTS `student_enrollments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `stream_id` int(11) DEFAULT NULL,
  `status` enum('active','promoted','repeating','transferred','graduated','withdrawn','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_student_academic_year` (`student_id`,`academic_year_id`),
  KEY `idx_enrollment_school_year_class` (`school_id`,`academic_year_id`,`class_id`,`status`),
  KEY `idx_enrollment_stream` (`stream_id`),
  CONSTRAINT `fk_enrollment_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enrollment_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enrollment_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_enrollment_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_enrollment_stream` FOREIGN KEY (`stream_id`) REFERENCES `streams` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `promotion_batches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `school_id` int(11) NOT NULL,
  `source_year_id` int(11) NOT NULL,
  `target_year_id` int(11) NOT NULL,
  `source_class_id` int(11) NOT NULL,
  `status` enum('published') NOT NULL DEFAULT 'published',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_promotion_batch_school_year` (`school_id`,`source_year_id`,`source_class_id`),
  CONSTRAINT `fk_promotion_batch_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_promotion_batch_source_year` FOREIGN KEY (`source_year_id`) REFERENCES `academic_years` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_promotion_batch_target_year` FOREIGN KEY (`target_year_id`) REFERENCES `academic_years` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_promotion_batch_class` FOREIGN KEY (`source_class_id`) REFERENCES `classes` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `student_promotion_decisions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `batch_id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `source_enrollment_id` int(11) NOT NULL,
  `from_class_id` int(11) DEFAULT NULL,
  `to_class_id` int(11) DEFAULT NULL,
  `outcome` enum('promoted','repeating','graduated','transferred') NOT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `decided_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_promotion_student_batch` (`batch_id`,`student_id`),
  KEY `idx_promotion_decision_student` (`student_id`,`created_at`),
  CONSTRAINT `fk_promotion_decision_batch` FOREIGN KEY (`batch_id`) REFERENCES `promotion_batches` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_promotion_decision_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_promotion_decision_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_promotion_decision_enrollment` FOREIGN KEY (`source_enrollment_id`) REFERENCES `student_enrollments` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_promotion_decision_from_class` FOREIGN KEY (`from_class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_promotion_decision_to_class` FOREIGN KEY (`to_class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `student_enrollments`
    (`school_id`, `student_id`, `academic_year_id`, `class_id`, `stream_id`, `status`)
SELECT
    s.`school_id`,
    s.`id`,
    ay.`id`,
    s.`class_id`,
    s.`stream_id`,
    CASE s.`status`
        WHEN 'graduated' THEN 'graduated'
        WHEN 'transferred' THEN 'transferred'
        WHEN 'inactive' THEN 'inactive'
        ELSE 'active'
    END
FROM `students` s
JOIN `academic_years` ay
    ON ay.`school_id` = s.`school_id`
   AND ay.`year` = YEAR(CURDATE());
