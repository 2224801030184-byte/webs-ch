<?php
// Website Health Check - Kiểm tra sức khỏe website
@include 'config/config.php';

echo "<h1>🔍 Website Health Check</h1>";
echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; }
.status-ok { color: #28a745; }
.status-warning { color: #ffc107; }
.status-error { color: #dc3545; }
.check-item { margin: 10px 0; padding: 10px; border-left: 4px solid #ddd; }
.check-item.ok { border-left-color: #28a745; background: #f8fff9; }
.check-item.warning { border-left-color: #ffc107; background: #fffdf5; }
.check-item.error { border-left-color: #dc3545; background: #fff8f8; }
table { border-collapse: collapse; width: 100%; margin: 20px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>";

$checks = [];
$overall_status = 'ok';

// 1. Kiểm tra kết nối database
echo "<h2>🗄️ Database Connection</h2>";
if ($conn) {
    echo "<div class='check-item ok'>";
    echo "✅ <strong>Kết nối database thành công</strong><br>";
    echo "Database: shop_db<br>";
    echo "Charset: " . $conn->character_set_name() . "<br>";
    echo "</div>";
    $checks['database'] = 'ok';
} else {
    echo "<div class='check-item error'>";
    echo "❌ <strong>Lỗi kết nối database</strong><br>";
    echo "Error: " . mysqli_connect_error() . "<br>";
    echo "</div>";
    $checks['database'] = 'error';
    $overall_status = 'error';
}

// 2. Kiểm tra cấu trúc bảng users
echo "<h2>👥 Users Table Structure</h2>";
if ($conn) {
    $result = mysqli_query($conn, "DESCRIBE `users`");
    if ($result) {
        echo "<div class='check-item ok'>";
        echo "✅ <strong>Bảng users tồn tại</strong><br>";
        
        $has_google_id = false;
        $has_image = false;
        $has_password_null = false;
        
        echo "<table>";
        echo "<tr><th>Cột</th><th>Kiểu</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
            $style = '';
            if ($row['Field'] == 'google_id' || $row['Field'] == 'image') {
                $style = 'background: #e8f5e8;';
                if ($row['Field'] == 'google_id') $has_google_id = true;
                if ($row['Field'] == 'image') $has_image = true;
            }
            if ($row['Field'] == 'password' && $row['Null'] == 'YES') {
                $has_password_null = true;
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
        
        // Kiểm tra các cột cần thiết cho Google Login
        if ($has_google_id && $has_image && $has_password_null) {
            echo "✅ <strong>Tất cả cột cần thiết cho Google Login đã có</strong><br>";
            $checks['users_table'] = 'ok';
        } else {
            echo "⚠️ <strong>Thiếu cột cần thiết cho Google Login:</strong><br>";
            if (!$has_google_id) echo "- google_id<br>";
            if (!$has_image) echo "- image<br>";
            if (!$has_password_null) echo "- password cần cho phép NULL<br>";
            echo "<a href='config/update_db.php' style='color: #007cba;'>🔧 Cập nhật Database</a><br>";
            $checks['users_table'] = 'warning';
            if ($overall_status == 'ok') $overall_status = 'warning';
        }
        
        echo "</div>";
    } else {
        echo "<div class='check-item error'>";
        echo "❌ <strong>Lỗi khi kiểm tra bảng users</strong><br>";
        echo "Error: " . mysqli_error($conn) . "<br>";
        echo "</div>";
        $checks['users_table'] = 'error';
        $overall_status = 'error';
    }
}

// 3. Kiểm tra các file quan trọng
echo "<h2>📁 File System Check</h2>";
$important_files = [
    'pages/login.php' => 'Trang đăng nhập',
    'pages/register.php' => 'Trang đăng ký',
    'pages/google_login.php' => 'Xử lý Google Login',
    'pages/cart.php' => 'Giỏ hàng',
    'pages/checkout.php' => 'Thanh toán',
    'pages/shop.php' => 'Cửa hàng',
    'pages/about.php' => 'Giới thiệu',
    'pages/contact.php' => 'Liên hệ',
    'components/header.php' => 'Header component',
    'components/footer.php' => 'Footer component',
    'config/config.php' => 'Cấu hình database',
    'css/style.css' => 'CSS chính',
    'js/script.js' => 'JavaScript chính'
];

$missing_files = [];
foreach ($important_files as $file => $description) {
    if (file_exists($file)) {
        echo "<div class='check-item ok'>";
        echo "✅ <strong>$description:</strong> $file<br>";
        echo "</div>";
    } else {
        echo "<div class='check-item error'>";
        echo "❌ <strong>$description:</strong> $file (không tồn tại)<br>";
        echo "</div>";
        $missing_files[] = $file;
    }
}

if (empty($missing_files)) {
    $checks['files'] = 'ok';
} else {
    $checks['files'] = 'error';
    $overall_status = 'error';
}

// 4. Kiểm tra Google OAuth Configuration
echo "<h2>🔑 Google OAuth Configuration</h2>";

// Kiểm tra Client ID trong login.php
$login_content = file_get_contents('pages/login.php');
$register_content = file_get_contents('pages/register.php');

if (preg_match('/data-client_id="([^"]+)"/', $login_content, $matches)) {
    $client_id = $matches[1];
    
    if (preg_match('/^[0-9]+-[a-zA-Z0-9]+\.apps\.googleusercontent\.com$/', $client_id)) {
        echo "<div class='check-item ok'>";
        echo "✅ <strong>Client ID hợp lệ trong login.php</strong><br>";
        echo "Client ID: <code>$client_id</code><br>";
        echo "</div>";
        
        // Kiểm tra register.php có cùng Client ID không
        if (strpos($register_content, $client_id) !== false) {
            echo "<div class='check-item ok'>";
            echo "✅ <strong>Client ID đồng bộ giữa login.php và register.php</strong><br>";
            echo "</div>";
            $checks['google_oauth'] = 'ok';
        } else {
            echo "<div class='check-item warning'>";
            echo "⚠️ <strong>Client ID không đồng bộ giữa login.php và register.php</strong><br>";
            echo "</div>";
            $checks['google_oauth'] = 'warning';
            if ($overall_status == 'ok') $overall_status = 'warning';
        }
    } else {
        echo "<div class='check-item error'>";
        echo "❌ <strong>Client ID không hợp lệ</strong><br>";
        echo "Client ID: <code>$client_id</code><br>";
        echo "</div>";
        $checks['google_oauth'] = 'error';
        $overall_status = 'error';
    }
} else {
    echo "<div class='check-item error'>";
    echo "❌ <strong>Không tìm thấy Client ID trong login.php</strong><br>";
    echo "</div>";
    $checks['google_oauth'] = 'error';
    $overall_status = 'error';
}

// 5. Kiểm tra CSS và JavaScript
echo "<h2>🎨 Assets Check</h2>";
$css_files = glob('css/*.css');
$js_files = glob('js/*.js');

echo "<div class='check-item ok'>";
echo "✅ <strong>CSS Files:</strong> " . count($css_files) . " files<br>";
foreach ($css_files as $file) {
    echo "- $file<br>";
}
echo "</div>";

echo "<div class='check-item ok'>";
echo "✅ <strong>JavaScript Files:</strong> " . count($js_files) . " files<br>";
foreach ($js_files as $file) {
    echo "- $file<br>";
}
echo "</div>";

// 6. Kiểm tra images
echo "<h2>🖼️ Images Check</h2>";
$image_files = glob('images/*.{jpg,jpeg,png,gif}', GLOB_BRACE);
echo "<div class='check-item ok'>";
echo "✅ <strong>Images:</strong> " . count($image_files) . " files<br>";
echo "</div>";

// 7. Tổng kết
echo "<h2>📊 Tổng Kết</h2>";
echo "<div class='check-item " . $overall_status . "'>";

switch ($overall_status) {
    case 'ok':
        echo "🎉 <strong>Website hoạt động tốt!</strong><br>";
        echo "Tất cả các thành phần chính đều hoạt động bình thường.<br>";
        break;
    case 'warning':
        echo "⚠️ <strong>Website có một số cảnh báo</strong><br>";
        echo "Cần kiểm tra và sửa một số vấn đề nhỏ.<br>";
        break;
    case 'error':
        echo "❌ <strong>Website có lỗi nghiêm trọng</strong><br>";
        echo "Cần sửa lỗi trước khi sử dụng.<br>";
        break;
}

echo "</div>";

// 8. Links hữu ích
echo "<h2>🔗 Links Hữu Ích</h2>";
echo "<div style='margin: 20px 0;'>";
echo "<a href='pages/login.php' style='background: #007cba; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔐 Test Đăng Nhập</a>";
echo "<a href='pages/register.php' style='background: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>📝 Test Đăng Ký</a>";
echo "<a href='pages/shop.php' style='background: #17a2b8; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🛍️ Cửa Hàng</a>";
echo "<a href='index.php' style='background: #6c757d; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>🏠 Trang Chủ</a>";
echo "</div>";

// 9. Debug tools
echo "<h2>🛠️ Debug Tools</h2>";
echo "<div style='margin: 20px 0;'>";
echo "<a href='config/update_db.php' style='background: #ffc107; color: black; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔧 Cập Nhật Database</a>";
echo "<a href='debug_google_oauth.php' style='background: #dc3545; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔍 Debug Google OAuth</a>";
echo "<a href='test_google_login.php' style='background: #6f42c1; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>🧪 Test Google Login</a>";
echo "</div>";

mysqli_close($conn);
?>
