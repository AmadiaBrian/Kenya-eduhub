-- Adds a separate employment category while preserving employment arrangement.
SET @employee_category_sql = IF(
  EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'employees'
      AND COLUMN_NAME = 'employment_category'
  ),
  'SELECT 1',
  'ALTER TABLE `employees` ADD COLUMN `employment_category` ENUM(''government'',''school_board'') NOT NULL DEFAULT ''school_board'' AFTER `department`'
);
PREPARE employee_category_stmt FROM @employee_category_sql;
EXECUTE employee_category_stmt;
DEALLOCATE PREPARE employee_category_stmt;
