ALTER TABLE notifications
    ADD COLUMN resource_id INT(10) UNSIGNED DEFAULT NULL AFTER type,
    ADD KEY idx_notifications_resource (resource_id);
