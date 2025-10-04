-- Tạo các bảng bảo mật chống hack

-- Bảng log các sự kiện bảo mật
CREATE TABLE IF NOT EXISTS `security_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_type` varchar(100) NOT NULL,
  `details` text,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text,
  `url` varchar(500),
  `timestamp` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_event_type` (`event_type`),
  KEY `idx_ip_address` (`ip_address`),
  KEY `idx_timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bảng log rate limiting
CREATE TABLE IF NOT EXISTS `security_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `action` varchar(50) NOT NULL,
  `identifier` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text,
  `attempts` int(11) DEFAULT 1,
  `last_attempt` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_action_identifier` (`action`, `identifier`),
  KEY `idx_ip_address` (`ip_address`),
  KEY `idx_last_attempt` (`last_attempt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bảng blacklist IP
CREATE TABLE IF NOT EXISTS `ip_blacklist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `reason` varchar(255),
  `active` tinyint(1) DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_ip` (`ip_address`),
  KEY `idx_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bảng log đăng nhập
CREATE TABLE IF NOT EXISTS `login_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11),
  `email` varchar(255),
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text,
  `success` tinyint(1) NOT NULL,
  `failure_reason` varchar(255),
  `timestamp` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_email` (`email`),
  KEY `idx_ip_address` (`ip_address`),
  KEY `idx_timestamp` (`timestamp`),
  KEY `idx_success` (`success`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cập nhật bảng users để tăng cường bảo mật
ALTER TABLE `users` 
ADD COLUMN IF NOT EXISTS `password_reset_token` VARCHAR(255) NULL AFTER `image`,
ADD COLUMN IF NOT EXISTS `password_reset_expires` DATETIME NULL AFTER `password_reset_token`,
ADD COLUMN IF NOT EXISTS `email_verification_token` VARCHAR(255) NULL AFTER `password_reset_expires`,
ADD COLUMN IF NOT EXISTS `email_verified` TINYINT(1) DEFAULT 0 AFTER `email_verification_token`,
ADD COLUMN IF NOT EXISTS `two_factor_secret` VARCHAR(255) NULL AFTER `email_verified`,
ADD COLUMN IF NOT EXISTS `two_factor_enabled` TINYINT(1) DEFAULT 0 AFTER `two_factor_secret`,
ADD COLUMN IF NOT EXISTS `last_login` DATETIME NULL AFTER `two_factor_enabled`,
ADD COLUMN IF NOT EXISTS `login_count` INT(11) DEFAULT 0 AFTER `last_login`,
ADD COLUMN IF NOT EXISTS `failed_login_attempts` INT(11) DEFAULT 0 AFTER `login_count`,
ADD COLUMN IF NOT EXISTS `locked_until` DATETIME NULL AFTER `failed_login_attempts`;

-- Tạo index cho các cột mới
ALTER TABLE `users` 
ADD INDEX IF NOT EXISTS `idx_password_reset_token` (`password_reset_token`),
ADD INDEX IF NOT EXISTS `idx_email_verification_token` (`email_verification_token`),
ADD INDEX IF NOT EXISTS `idx_last_login` (`last_login`),
ADD INDEX IF NOT EXISTS `idx_locked_until` (`locked_until`);

-- Bảng session security
CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `session_id` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text,
  `created_at` datetime NOT NULL,
  `last_activity` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_session_id` (`session_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_ip_address` (`ip_address`),
  KEY `idx_expires_at` (`expires_at`),
  KEY `idx_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bảng file upload logs
CREATE TABLE IF NOT EXISTS `file_upload_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11),
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `file_size` int(11) NOT NULL,
  `file_type` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `upload_path` varchar(500) NOT NULL,
  `timestamp` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_ip_address` (`ip_address`),
  KEY `idx_timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bảng API rate limiting
CREATE TABLE IF NOT EXISTS `api_rate_limits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `endpoint` varchar(255) NOT NULL,
  `identifier` varchar(100) NOT NULL,
  `request_count` int(11) DEFAULT 1,
  `window_start` datetime NOT NULL,
  `last_request` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_endpoint_identifier` (`endpoint`, `identifier`),
  KEY `idx_window_start` (`window_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Thêm trigger để tự động xóa logs cũ
DELIMITER $$

CREATE EVENT IF NOT EXISTS `cleanup_security_logs`
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
BEGIN
  -- Xóa security events cũ hơn 30 ngày
  DELETE FROM security_events WHERE timestamp < DATE_SUB(NOW(), INTERVAL 30 DAY);
  
  -- Xóa security logs cũ hơn 7 ngày
  DELETE FROM security_logs WHERE last_attempt < DATE_SUB(NOW(), INTERVAL 7 DAY);
  
  -- Xóa login logs cũ hơn 90 ngày
  DELETE FROM login_logs WHERE timestamp < DATE_SUB(NOW(), INTERVAL 90 DAY);
  
  -- Xóa expired sessions
  DELETE FROM user_sessions WHERE expires_at < NOW();
  
  -- Xóa file upload logs cũ hơn 180 ngày
  DELETE FROM file_upload_logs WHERE timestamp < DATE_SUB(NOW(), INTERVAL 180 DAY);
  
  -- Xóa API rate limits cũ hơn 1 giờ
  DELETE FROM api_rate_limits WHERE window_start < DATE_SUB(NOW(), INTERVAL 1 HOUR);
END$$

DELIMITER ;

-- Kích hoạt event scheduler
SET GLOBAL event_scheduler = ON;
