-- ============================================================
-- MAHACRED — Seed Data
-- Default super admin and system settings
-- ============================================================

-- Default Super Admin
-- Email: admin@mahacred.com | Password: Mahacred@2026
INSERT INTO `admins` (`society_id`, `role`, `full_name`, `email`, `mobile`, `password_hash`, `is_active`, `password_changed_at`)
VALUES (NULL, 'super_admin', 'Mahacred Admin', 'admin@mahacred.com', '9999999999',
        '$2y$12$ILCMkNCtR.lvIahkfLqgj..aMLkb9xk7HxaTNt6bcy/Rwc4PM5x7e', 1, NOW());

-- Default System Settings
INSERT INTO `settings` (`society_id`, `setting_key`, `setting_value`, `setting_type`, `description`) VALUES
(NULL, 'app_name', 'Mahacred', 'string', 'Application name'),
(NULL, 'emi_notify_days_before', '2', 'integer', 'Days before due date to send PhonePe notify'),
(NULL, 'emi_retry_max_attempts', '3', 'integer', 'Max retry attempts for failed EMI collection'),
(NULL, 'emi_retry_interval_hours', '4', 'integer', 'Hours between retry attempts'),
(NULL, 'mandate_expiry_days', '7', 'integer', 'Days after which pending mandate is marked expired'),
(NULL, 'max_login_attempts', '5', 'integer', 'Max failed login attempts before lockout'),
(NULL, 'lockout_duration_minutes', '15', 'integer', 'Account lockout duration in minutes'),
(NULL, 'due_day_safe_max', '28', 'integer', 'Maximum due day allowed (avoids month-end issues)'),
(NULL, 'currency', 'INR', 'string', 'Default currency'),
(NULL, 'timezone', 'Asia/Kolkata', 'string', 'Application timezone');
