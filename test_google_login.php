<?php
// File test Google Login
@include 'config/config.php';

echo "<h2>🔍 Test Google Login Setup</h2>";

// Kiểm tra kết nối database
if ($conn) {
    echo "<p>✅ Kết nối database thành công</p>";
} else {
    echo "<p>❌ Lỗi kết nối database</p>";
    exit;
}

// Kiểm tra cấu trúc bảng users
echo "<h3>📋 Cấu trúc bảng users:</h3>";
$result = mysqli_query($conn, "DESCRIBE `users`");
if ($result) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'><th>Cột</th><th>Kiểu</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
    $has_google_id = false;
    $has_image = false;
    
    while ($row = mysqli_fetch_assoc($result)) {
        $style = '';
        if ($row['Field'] == 'google_id' || $row['Field'] == 'image') {
            $style = 'background: #e8f5e8;';
            if ($row['Field'] == 'google_id') $has_google_id = true;
            if ($row['Field'] == 'image') $has_image = true;
        }
        
        echo "<tr style='$style'>";
        echo "<td><strong>" . $row['Field'] . "</strong></td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Kiểm tra các cột cần thiết
    echo "<h3>🔧 Kiểm tra cột cần thiết:</h3>";
    echo "<ul>";
    echo "<li>google_id: " . ($has_google_id ? "✅ Có" : "❌ Thiếu") . "</li>";
    echo "<li>image: " . ($has_image ? "✅ Có" : "❌ Thiếu") . "</li>";
    echo "</ul>";
    
    if (!$has_google_id || !$has_image) {
        echo "<p><strong>⚠️ Cần chạy script cập nhật database trước!</strong></p>";
        echo "<p><a href='config/update_db.php' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔧 Cập nhật Database</a></p>";
    } else {
        echo "<p><strong>✅ Database đã sẵn sàng cho Google Login!</strong></p>";
    }
    
} else {
    echo "<p>❌ Lỗi khi kiểm tra cấu trúc bảng: " . mysqli_error($conn) . "</p>";
}

// Kiểm tra file Google Login
echo "<h3>📁 Kiểm tra file Google Login:</h3>";
$files_to_check = [
    'pages/login.php' => 'Trang đăng nhập',
    'pages/register.php' => 'Trang đăng ký', 
    'pages/google_login.php' => 'Xử lý Google Login'
];

echo "<ul>";
foreach ($files_to_check as $file => $description) {
    if (file_exists($file)) {
        echo "<li>$description: ✅ <code>$file</code></li>";
    } else {
        echo "<li>$description: ❌ <code>$file</code> (không tồn tại)</li>";
    }
}
echo "</ul>";

// Kiểm tra Client ID
echo "<h3>🔑 Kiểm tra Google Client ID:</h3>";
$login_content = file_get_contents('pages/login.php');
if (strpos($login_content, '6300850513-rfp8u0sn5eqfdia1ql2cdijp6e9pu5op.apps.googleusercontent.com') !== false) {
    echo "<p>✅ Client ID đã được cấu hình trong login.php</p>";
} else {
    echo "<p>❌ Client ID chưa được cấu hình</p>";
}

$register_content = file_get_contents('pages/register.php');
if (strpos($register_content, '6300850513-rfp8u0sn5eqfdia1ql2cdijp6e9pu5op.apps.googleusercontent.com') !== false) {
    echo "<p>✅ Client ID đã được cấu hình trong register.php</p>";
} else {
    echo "<p>❌ Client ID chưa được cấu hình</p>";
}

echo "<hr>";
echo "<h3>🚀 Bước tiếp theo:</h3>";
echo "<ol>";
echo "<li>Nếu database chưa được cập nhật, hãy click nút 'Cập nhật Database' ở trên</li>";
echo "<li>Sau khi cập nhật xong, truy cập <a href='pages/login.php'>trang đăng nhập</a> để test Google Login</li>";
echo "<li>Kiểm tra Google Cloud Console để đảm bảo redirect URI đã được cấu hình đúng</li>";
echo "</ol>";

echo "<p><a href='pages/login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔐 Test Đăng Nhập</a>";
echo "<a href='pages/register.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📝 Test Đăng Ký</a></p>";

mysqli_close($conn);
?>
