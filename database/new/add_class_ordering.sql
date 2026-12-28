-- Add school-specific class ordering and class status fields.
-- Existing classes are initially ordered by ID within each school.
-- Review and adjust sort_order for each school after running this migration.

ALTER TABLE `classes`
    ADD COLUMN `sort_order` INT UNSIGNED NULL AFTER `class_level`,
    ADD COLUMN `is_final` TINYINT(1) NOT NULL DEFAULT 0 AFTER `sort_order`,
    ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_final`;

UPDATE `classes` AS c
JOIN (
    SELECT
        `id`,
        ROW_NUMBER() OVER (
            PARTITION BY `school_id`
            ORDER BY `id`
        ) AS `new_order`
    FROM `classes`
) AS ordered_classes ON ordered_classes.`id` = c.`id`
SET c.`sort_order` = ordered_classes.`new_order`;

ALTER TABLE `classes`
    MODIFY COLUMN `sort_order` INT UNSIGNED NOT NULL,
    ADD UNIQUE KEY `unique_school_sort_order` (`school_id`, `sort_order`);
