<?php
// Script tạo các bảng bảo mật
@include 'config.php';

echo "<h2>🔧 Tạo bảng bảo mật</h2>";
echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; }
.success { color: #28a745; background: #f8fff9; padding: 10px; border-left: 4px solid #28a745; margin: 10px 0; }
.error { color: #dc3545; background: #fff8f8; padding: 10px; border-left: 4px solid #dc3545; margin: 10px 0; }
.warning { color: #ffc107; background: #fffdf5; padding: 10px; border-left: 4px solid #ffc107; margin: 10px 0; }
.info { color: #17a2b8; background: #f0f9ff; padding: 10px; border-left: 4px solid #17a2b8; margin: 10px 0; }
</style>";

if (!$conn) {
    echo "<div class='error'>❌ Không thể kết nối database!</div>";
    exit;
}

echo "<div class='info'>✅ Đã kết nối database thành công</div>";

// Tạo từng bảng một cách an toàn
$tables = [
    'security_events' => "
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'security_logs' => "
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'ip_blacklist' => "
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'login_logs' => "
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'user_sessions' => "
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'file_upload_logs' => "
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'api_rate_limits' => "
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "
];

$created_count = 0;
$error_count = 0;

echo "<h3>📊 Tạo các bảng bảo mật:</h3>";

foreach ($tables as $table_name => $sql) {
    if (mysqli_query($conn, $sql)) {
        echo "<div class='success'>✅ Đã tạo bảng: $table_name</div>";
        $created_count++;
    } else {
        echo "<div class='error'>❌ Lỗi tạo bảng $table_name: " . mysqli_error($conn) . "</div>";
        $error_count++;
    }
}

// Cập nhật bảng users
echo "<h3>👥 Cập nhật bảng users:</h3>";

$user_columns = [
    'password_reset_token' => "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `password_reset_token` VARCHAR(255) NULL AFTER `image`",
    'password_reset_expires' => "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `password_reset_expires` DATETIME NULL AFTER `password_reset_token`",
    'email_verification_token' => "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `email_verification_token` VARCHAR(255) NULL AFTER `password_reset_expires`",
    'email_verified' => "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `email_verified` TINYINT(1) DEFAULT 0 AFTER `email_verification_token`",
    'two_factor_secret' => "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `two_factor_secret` VARCHAR(255) NULL AFTER `email_verified`",
    'two_factor_enabled' => "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `two_factor_enabled` TINYINT(1) DEFAULT 0 AFTER `two_factor_secret`",
    'last_login' => "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `last_login` DATETIME NULL AFTER `two_factor_enabled`",
    'login_count' => "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `login_count` INT(11) DEFAULT 0 AFTER `last_login`",
    'failed_login_attempts' => "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `failed_login_attempts` INT(11) DEFAULT 0 AFTER `login_count`",
    'locked_until' => "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `locked_until` DATETIME NULL AFTER `failed_login_attempts`"
];

foreach ($user_columns as $column => $sql) {
    if (mysqli_query($conn, $sql)) {
        echo "<div class='success'>✅ Đã thêm cột: $column</div>";
    } else {
        echo "<div class='warning'>⚠️ Cột $column có thể đã tồn tại: " . mysqli_error($conn) . "</div>";
    }
}

// Tạo indexes
echo "<h3>🔗 Tạo indexes:</h3>";
$indexes = [
    "ALTER TABLE `users` ADD INDEX IF NOT EXISTS `idx_password_reset_token` (`password_reset_token`)",
    "ALTER TABLE `users` ADD INDEX IF NOT EXISTS `idx_email_verification_token` (`email_verification_token`)",
    "ALTER TABLE `users` ADD INDEX IF NOT EXISTS `idx_last_login` (`last_login`)",
    "ALTER TABLE `users` ADD INDEX IF NOT EXISTS `idx_locked_until` (`locked_until`)"
];

foreach ($indexes as $sql) {
    if (mysqli_query($conn, $sql)) {
        echo "<div class='success'>✅ Đã tạo index</div>";
    } else {
        echo "<div class='warning'>⚠️ Index có thể đã tồn tại: " . mysqli_error($conn) . "</div>";
    }
}

echo "<h3>📈 Kết quả:</h3>";
echo "<div class='info'>";
echo "✅ Đã tạo: $created_count bảng<br>";
echo "❌ Lỗi: $error_count bảng<br>";
echo "</div>";

// Kiểm tra các bảng đã được tạo
echo "<h3>🔍 Kiểm tra bảng đã tạo:</h3>";
$check_tables = [
    'security_events',
    'security_logs', 
    'ip_blacklist',
    'login_logs',
    'user_sessions',
    'file_upload_logs',
    'api_rate_limits'
];

foreach ($check_tables as $table) {
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($result) > 0) {
        echo "<div class='success'>✅ Bảng $table đã tồn tại</div>";
    } else {
        echo "<div class='error'>❌ Bảng $table chưa được tạo</div>";
    }
}

echo "<h3>🎯 Bước tiếp theo:</h3>";
echo "<div class='info'>";
echo "1. ✅ Các bảng bảo mật đã được tạo<br>";
echo "2. 🔧 Hệ thống bảo mật sẵn sàng hoạt động<br>";
echo "3. 🧪 Test lại trang đăng nhập<br>";
echo "</div>";

echo "<div style='margin: 20px 0;'>";
echo "<a href='../pages/login.php' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔐 Test Đăng Nhập</a>";
echo "<a href='../security_test.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🧪 Security Test</a>";
echo "<a href='../website_health_check.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔍 Health Check</a>";
echo "</div>";

mysqli_close($conn);
?>
