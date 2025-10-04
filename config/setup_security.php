<?php
// Script thiết lập hệ thống bảo mật
@include 'config.php';

echo "<h2>🔒 Thiết lập hệ thống bảo mật chống hack</h2>";
echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; }
.success { color: #28a745; background: #f8fff9; padding: 10px; border-left: 4px solid #28a745; margin: 10px 0; }
.error { color: #dc3545; background: #fff8f8; padding: 10px; border-left: 4px solid #dc3545; margin: 10px 0; }
.warning { color: #ffc107; background: #fffdf5; padding: 10px; border-left: 4px solid #ffc107; margin: 10px 0; }
.info { color: #17a2b8; background: #f0f9ff; padding: 10px; border-left: 4px solid #17a2b8; margin: 10px 0; }
</style>";

// Kiểm tra kết nối database
if (!$conn) {
    echo "<div class='error'>❌ Lỗi kết nối database!</div>";
    exit;
}

echo "<div class='info'>✅ Kết nối database thành công</div>";

// Đọc và thực thi SQL script
$sql_file = 'security_tables.sql';
if (!file_exists($sql_file)) {
    echo "<div class='error'>❌ Không tìm thấy file $sql_file</div>";
    exit;
}

$sql_content = file_get_contents($sql_file);

// Chia SQL thành các câu lệnh riêng biệt
$statements = explode(';', $sql_content);
$success_count = 0;
$error_count = 0;

echo "<h3>📊 Tiến trình tạo bảng bảo mật:</h3>";

foreach ($statements as $statement) {
    $statement = trim($statement);
    if (empty($statement) || strpos($statement, '--') === 0) {
        continue;
    }
    
    // Xử lý các câu lệnh đặc biệt
    if (strpos($statement, 'DELIMITER') !== false || 
        strpos($statement, 'CREATE EVENT') !== false ||
        strpos($statement, 'SET GLOBAL') !== false) {
        continue; // Bỏ qua các câu lệnh đặc biệt
    }
    
    if (mysqli_query($conn, $statement)) {
        $success_count++;
        echo "<div class='success'>✅ Câu lệnh SQL thực thi thành công</div>";
    } else {
        $error_count++;
        echo "<div class='error'>❌ Lỗi SQL: " . mysqli_error($conn) . "</div>";
        echo "<div class='error'>Statement: " . htmlspecialchars(substr($statement, 0, 100)) . "...</div>";
    }
}

echo "<h3>📈 Kết quả:</h3>";
echo "<div class='info'>";
echo "✅ Thành công: $success_count câu lệnh<br>";
echo "❌ Lỗi: $error_count câu lệnh<br>";
echo "</div>";

// Kiểm tra các bảng đã được tạo
echo "<h3>🔍 Kiểm tra bảng bảo mật:</h3>";

$security_tables = [
    'security_events' => 'Sự kiện bảo mật',
    'security_logs' => 'Log rate limiting',
    'ip_blacklist' => 'Blacklist IP',
    'login_logs' => 'Log đăng nhập',
    'user_sessions' => 'Session security',
    'file_upload_logs' => 'Log upload file',
    'api_rate_limits' => 'API rate limiting'
];

foreach ($security_tables as $table => $description) {
    $check = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($check) > 0) {
        echo "<div class='success'>✅ $description ($table)</div>";
    } else {
        echo "<div class='error'>❌ $description ($table) - chưa được tạo</div>";
    }
}

// Kiểm tra cột bảo mật trong bảng users
echo "<h3>👥 Kiểm tra bảng users:</h3>";
$result = mysqli_query($conn, "SHOW COLUMNS FROM `users`");
$security_columns = [
    'password_reset_token' => 'Token reset password',
    'email_verification_token' => 'Token xác thực email',
    'email_verified' => 'Email đã xác thực',
    'two_factor_secret' => '2FA secret',
    'two_factor_enabled' => '2FA enabled',
    'last_login' => 'Lần đăng nhập cuối',
    'failed_login_attempts' => 'Số lần đăng nhập thất bại',
    'locked_until' => 'Khóa đến khi nào'
];

$existing_columns = [];
while ($row = mysqli_fetch_assoc($result)) {
    $existing_columns[] = $row['Field'];
}

foreach ($security_columns as $column => $description) {
    if (in_array($column, $existing_columns)) {
        echo "<div class='success'>✅ $description ($column)</div>";
    } else {
        echo "<div class='warning'>⚠️ $description ($column) - chưa có</div>";
    }
}

// Tạo một số dữ liệu mẫu cho test
echo "<h3>🧪 Tạo dữ liệu test:</h3>";

// Thêm một số IP vào blacklist để test (localhost)
$test_ip = '127.0.0.1';
$check_blacklist = mysqli_query($conn, "SELECT * FROM ip_blacklist WHERE ip_address = '$test_ip'");
if (mysqli_num_rows($check_blacklist) == 0) {
    mysqli_query($conn, "INSERT INTO ip_blacklist (ip_address, reason, active, created_at) VALUES ('$test_ip', 'Test IP - có thể xóa', 0, NOW())");
    echo "<div class='success'>✅ Đã thêm test IP vào blacklist (inactive)</div>";
} else {
    echo "<div class='info'>ℹ️ Test IP đã tồn tại trong blacklist</div>";
}

// Kiểm tra event scheduler
$event_check = mysqli_query($conn, "SHOW VARIABLES LIKE 'event_scheduler'");
if ($event_check && mysqli_num_rows($event_check) > 0) {
    $event_row = mysqli_fetch_assoc($event_check);
    if ($event_row['Value'] == 'ON') {
        echo "<div class='success'>✅ Event Scheduler đã được kích hoạt</div>";
    } else {
        echo "<div class='warning'>⚠️ Event Scheduler chưa được kích hoạt</div>";
    }
}

echo "<h3>🎯 Bước tiếp theo:</h3>";
echo "<div class='info'>";
echo "1. ✅ Hệ thống bảo mật đã được thiết lập<br>";
echo "2. 🔧 Cập nhật các trang sử dụng security system<br>";
echo "3. 🧪 Test các tính năng bảo mật<br>";
echo "4. 📊 Theo dõi security logs<br>";
echo "</div>";

echo "<h3>🔗 Links hữu ích:</h3>";
echo "<div style='margin: 20px 0;'>";
echo "<a href='../pages/login.php' style='background: #007cba; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔐 Test Đăng Nhập</a>";
echo "<a href='../website_health_check.php' style='background: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔍 Health Check</a>";
echo "<a href='../debug_google_oauth.php' style='background: #17a2b8; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>🔧 Debug OAuth</a>";
echo "</div>";

mysqli_close($conn);
?>
