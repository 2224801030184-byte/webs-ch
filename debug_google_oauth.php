<?php
// File debug Google OAuth
echo "<h2>🔍 Debug Google OAuth Setup</h2>";

// Lấy thông tin server
echo "<h3>📊 Thông tin Server:</h3>";
echo "<ul>";
echo "<li><strong>HTTP Host:</strong> " . $_SERVER['HTTP_HOST'] . "</li>";
echo "<li><strong>Server Name:</strong> " . $_SERVER['SERVER_NAME'] . "</li>";
echo "<li><strong>Request URI:</strong> " . $_SERVER['REQUEST_URI'] . "</li>";
echo "<li><strong>HTTPS:</strong> " . (isset($_SERVER['HTTPS']) ? 'Yes' : 'No') . "</li>";
echo "<li><strong>Port:</strong> " . $_SERVER['SERVER_PORT'] . "</li>";
echo "</ul>";

// Tạo URL hiện tại
$current_url = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
echo "<p><strong>Current URL:</strong> <code>$current_url</code></p>";

// Kiểm tra Client ID
echo "<h3>🔑 Kiểm tra Client ID:</h3>";
$login_file = 'pages/login.php';
if (file_exists($login_file)) {
    $content = file_get_contents($login_file);
    if (preg_match('/data-client_id="([^"]+)"/', $content, $matches)) {
        $client_id = $matches[1];
        echo "<p>✅ Client ID tìm thấy: <code>$client_id</code></p>";
        
        // Kiểm tra format Client ID
        if (preg_match('/^[0-9]+-[a-zA-Z0-9]+\.apps\.googleusercontent\.com$/', $client_id)) {
            echo "<p>✅ Format Client ID hợp lệ</p>";
        } else {
            echo "<p>❌ Format Client ID không hợp lệ</p>";
        }
    } else {
        echo "<p>❌ Không tìm thấy Client ID trong login.php</p>";
    }
} else {
    echo "<p>❌ File login.php không tồn tại</p>";
}

echo "<h3>⚙️ Cấu hình Google Console cần thiết:</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
echo "<h4>Authorized JavaScript origins:</h4>";
echo "<ul>";
echo "<li><code>$current_url</code></li>";
echo "<li><code>http://localhost:8080</code></li>";
echo "</ul>";

echo "<h4>Authorized redirect URIs:</h4>";
echo "<ul>";
echo "<li><code>$current_url/web1/Website-BookStore/pages/login.php</code></li>";
echo "<li><code>http://localhost:8080/web1/Website-BookStore/pages/login.php</code></li>";
echo "</ul>";
echo "</div>";

echo "<h3>🔧 Hướng dẫn sửa lỗi:</h3>";
echo "<ol>";
echo "<li><strong>Truy cập Google Cloud Console:</strong> <a href='https://console.cloud.google.com/' target='_blank'>https://console.cloud.google.com/</a></li>";
echo "<li><strong>Vào APIs & Services > Credentials</strong></li>";
echo "<li><strong>Click vào OAuth 2.0 Client ID của bạn</strong></li>";
echo "<li><strong>Cập nhật Authorized JavaScript origins với:</strong>";
echo "<ul><li><code>$current_url</code></li></ul></li>";
echo "<li><strong>Cập nhật Authorized redirect URIs với:</strong>";
echo "<ul><li><code>$current_url/web1/Website-BookStore/pages/login.php</code></li></ul></li>";
echo "<li><strong>Lưu thay đổi và chờ 5-10 phút</strong></li>";
echo "</ol>";

echo "<h3>🧪 Test Google Login:</h3>";
echo "<p><a href='../pages/login.php' style='background: #4285f4; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔐 Test Đăng Nhập</a></p>";

echo "<h3>📝 Lưu ý quan trọng:</h3>";
echo "<ul>";
echo "<li>✅ Đảm bảo domain trong Google Console khớp chính xác với URL hiện tại</li>";
echo "<li>✅ Không có dấu / ở cuối URL trong Google Console</li>";
echo "<li>✅ Chờ 5-10 phút sau khi cập nhật Google Console</li>";
echo "<li>✅ Xóa cache trình duyệt nếu cần</li>";
echo "</ul>";

// Hiển thị thông tin chi tiết về lỗi
if (isset($_GET['error'])) {
    echo "<h3>❌ Thông tin lỗi từ URL:</h3>";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($_GET['error']) . "</p>";
    if (isset($_GET['error_description'])) {
        echo "<p><strong>Description:</strong> " . htmlspecialchars($_GET['error_description']) . "</p>";
    }
}
?>
